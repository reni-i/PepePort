<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminVillageServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_unverified_admin_warga_and_unknown_roles_cannot_access_service_endpoints(): void
    {
        $admin = User::factory()->admin()->create();
        $unverifiedAdmin = User::factory()->admin()->unverified()->create();
        $warga = User::factory()->warga()->create();
        $unknownRole = User::factory()->warga()->create();
        DB::table('users')->where('id', $unknownRole->id)->update(['role' => 'non_admin']);
        $unknownRole = $unknownRole->fresh();
        $this->assertNotNull($unknownRole);

        $service = VillageService::factory()->create([
            'slug' => 'layanan-awal-uji',
            'title' => 'Layanan Awal Uji',
            'created_by' => $admin->id,
        ]);

        $trashed = VillageService::factory()->create([
            'slug' => 'layanan-arsip-uji',
            'title' => 'Layanan Arsip Uji',
        ]);
        $trashed->delete();

        // Guest -> login
        $this->get(route('admin.services.index'))->assertRedirect(route('login'));
        $this->get(route('admin.services.create'))->assertRedirect(route('login'));
        $this->post(route('admin.services.store'), [])->assertRedirect(route('login'));
        $this->get(route('admin.services.edit', $service))->assertRedirect(route('login'));
        $this->put(route('admin.services.update', $service), [])->assertRedirect(route('login'));
        $this->patch(route('admin.services.verify', $service))->assertRedirect(route('login'));
        $this->patch(route('admin.services.unverify', $service))->assertRedirect(route('login'));
        $this->patch(route('admin.services.toggle-status', $service))->assertRedirect(route('login'));
        $this->delete(route('admin.services.destroy', $service))->assertRedirect(route('login'));
        $this->post(route('admin.services.restore', $trashed))->assertRedirect(route('login'));

        // Unverified admin -> verification.notice
        $this->actingAs($unverifiedAdmin)->get(route('admin.services.index'))->assertRedirect(route('verification.notice'));
        $this->actingAs($unverifiedAdmin)->get(route('admin.services.create'))->assertRedirect(route('verification.notice'));

        // Warga & unknown role -> 403
        foreach ([$warga, $unknownRole] as $blockedUser) {
            $this->actingAs($blockedUser)->get(route('admin.services.index'))->assertForbidden();
            $this->actingAs($blockedUser)->get(route('admin.services.create'))->assertForbidden();
            $this->actingAs($blockedUser)->post(route('admin.services.store'), [
                'title' => 'Percobaan Warga',
                'slug' => 'percobaan-warga',
                'category' => VillageService::CATEGORY_GENERAL,
                'short_description' => 'Ringkasan tidak sah.',
                'description' => 'Deskripsi tidak sah.',
                'requirements' => ['KTP'],
                'procedures' => ['Datang ke balai'],
            ])->assertForbidden();
            $this->actingAs($blockedUser)->get(route('admin.services.edit', $service))->assertForbidden();
            $this->actingAs($blockedUser)->put(route('admin.services.update', $service), [])->assertForbidden();
            $this->actingAs($blockedUser)->patch(route('admin.services.verify', $service))->assertForbidden();
            $this->actingAs($blockedUser)->patch(route('admin.services.unverify', $service))->assertForbidden();
            $this->actingAs($blockedUser)->patch(route('admin.services.toggle-status', $service))->assertForbidden();
            $this->actingAs($blockedUser)->delete(route('admin.services.destroy', $service))->assertForbidden();
            $this->actingAs($blockedUser)->post(route('admin.services.restore', $trashed))->assertForbidden();
        }

        // Record soft-deleted tidak dapat dibuka di route non-restore.
        $this->actingAs($admin)->get(route('admin.services.edit', $trashed))->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.services.verify', $trashed))->assertNotFound();

        $this->assertFalse(Gate::forUser($warga)->allows('viewAny', VillageService::class));
        $this->assertDatabaseCount('village_services', 2);
        $this->assertDatabaseMissing('village_services', ['slug' => 'percobaan-warga']);
    }

    public function test_admin_can_create_and_edit_service_without_audit_or_verification_spoofing(): void
    {
        $creatorAdmin = User::factory()->admin()->create();
        $editorAdmin = User::factory()->admin()->create();
        $spoofUser = User::factory()->warga()->create();

        $this->actingAs($creatorAdmin)
            ->get(route('admin.services.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/services/create')
                ->where('categories', VillageService::CATEGORIES),
            );

        $this->actingAs($creatorAdmin)
            ->post(route('admin.services.store'), [
                'title' => '  Surat Keterangan Domisili Resmi  ',
                'slug' => 'SURAT-KETERANGAN-DOMISILI-RESMI',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'short_description' => '  Panduan pengajuan surat domisili resmi desa.  ',
                'description' => "Paragraf pertama.\n\nParagraf kedua.",
                'requirements' => ['  KTP Pemohon  ', '', '  Kartu Keluarga  '],
                'procedures' => ['  Serahkan berkas ke loket  ', '  Ambil surat terbit  '],
                'estimated_duration' => '  1 hari kerja  ',
                'fee_information' => '  Gratis  ',
                'additional_info' => '  Bawa dokumen asli saat verifikasi.  ',
                'is_featured' => true,
                'sort_order' => 2,
                'is_active' => true,
                // Percobaan spoofing field audit & verifikasi
                'is_verified' => true,
                'verified_by' => $spoofUser->id,
                'verified_at' => now()->subDay()->toISOString(),
                'created_by' => $spoofUser->id,
                'updated_by' => $spoofUser->id,
            ])
            ->assertRedirect(route('admin.services.index'));

        $created = VillageService::query()->where('slug', 'surat-keterangan-domisili-resmi')->first();
        $this->assertNotNull($created);
        $this->assertSame('Surat Keterangan Domisili Resmi', $created->title);
        $this->assertSame(['KTP Pemohon', 'Kartu Keluarga'], $created->requirements);
        $this->assertSame(['Serahkan berkas ke loket', 'Ambil surat terbit'], $created->procedures);
        $this->assertTrue($created->is_featured);
        $this->assertSame(2, $created->sort_order);
        $this->assertTrue($created->is_active);
        $this->assertFalse($created->is_verified);
        $this->assertNull($created->verified_by);
        $this->assertNull($created->verified_at);
        $this->assertSame($creatorAdmin->id, $created->created_by);
        $this->assertSame($creatorAdmin->id, $created->updated_by);

        $this->actingAs($editorAdmin)
            ->get(route('admin.services.edit', $created))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/services/edit')
                ->where('service.id', $created->id)
                ->where('service.creator.id', $creatorAdmin->id),
            );

        $this->actingAs($editorAdmin)
            ->put(route('admin.services.update', $created), [
                'title' => 'Surat Keterangan Domisili Diperbarui',
                'slug' => 'surat-keterangan-domisili-resmi',
                'category' => VillageService::CATEGORY_GENERAL,
                'short_description' => 'Ringkasan diperbarui.',
                'description' => 'Deskripsi lengkap diperbarui.',
                'requirements' => ['KTP Asli'],
                'procedures' => ['Datang ke balai desa'],
                'estimated_duration' => '',
                'fee_information' => '',
                'additional_info' => '',
                'is_featured' => false,
                'sort_order' => 5,
                'is_active' => false,
                'is_verified' => true,
                'verified_by' => $spoofUser->id,
                'verified_at' => now()->toISOString(),
                'created_by' => $spoofUser->id,
                'updated_by' => $spoofUser->id,
            ])
            ->assertRedirect(route('admin.services.index'));

        $updated = $created->fresh();
        $this->assertNotNull($updated);
        $this->assertSame('Surat Keterangan Domisili Diperbarui', $updated->title);
        $this->assertSame(VillageService::CATEGORY_GENERAL, $updated->category);
        $this->assertNull($updated->estimated_duration);
        $this->assertNull($updated->fee_information);
        $this->assertNull($updated->additional_info);
        $this->assertFalse($updated->is_featured);
        $this->assertSame(5, $updated->sort_order);
        $this->assertFalse($updated->is_active);
        $this->assertFalse($updated->is_verified);
        $this->assertNull($updated->verified_by);
        $this->assertNull($updated->verified_at);
        $this->assertSame($creatorAdmin->id, $updated->created_by);
        $this->assertSame($editorAdmin->id, $updated->updated_by);
    }

    public function test_validation_rejects_invalid_category_duplicate_and_trashed_slug_and_bad_inputs(): void
    {
        $admin = User::factory()->admin()->create();

        VillageService::factory()->create([
            'slug' => 'layanan-aktif-unik',
        ]);

        $trashed = VillageService::factory()->create([
            'slug' => 'layanan-trashed-unik',
        ]);
        $trashed->delete();

        // Input kosong & kategori tidak valid
        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'title' => '',
                'slug' => 'Slug Salah!',
                'category' => 'Kategori Asal',
                'short_description' => '',
                'description' => '',
                'requirements' => [''],
                'procedures' => [],
                'sort_order' => 70000,
                'is_active' => 'bukan-boolean',
                'is_featured' => 'bukan-boolean',
            ])
            ->assertSessionHasErrors([
                'title',
                'slug',
                'category',
                'short_description',
                'description',
                'requirements',
                'procedures',
                'sort_order',
                'is_active',
                'is_featured',
            ]);

        // Slug duplikat milik record aktif ditolak
        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'title' => 'Duplikat Aktif',
                'slug' => 'layanan-aktif-unik',
                'category' => VillageService::CATEGORY_GENERAL,
                'short_description' => 'Ringkasan.',
                'description' => 'Deskripsi.',
                'requirements' => ['KTP'],
                'procedures' => ['Langkah 1'],
            ])
            ->assertSessionHasErrors(['slug']);

        // Slug duplikat milik record soft-deleted juga ditolak agar restore selalu aman
        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'title' => 'Duplikat Trashed',
                'slug' => 'layanan-trashed-unik',
                'category' => VillageService::CATEGORY_GENERAL,
                'short_description' => 'Ringkasan.',
                'description' => 'Deskripsi.',
                'requirements' => ['KTP'],
                'procedures' => ['Langkah 1'],
            ])
            ->assertSessionHasErrors(['slug']);

        // Restore tidak mengizinkan duplikasi slug jika sudah ada konflik unik di DB
        $activeOther = VillageService::factory()->create([
            'slug' => 'layanan-konflik-restore',
        ]);
        $trashedCopy = VillageService::factory()->create([
            'slug' => 'layanan-sementara-lain',
        ]);
        $trashedCopy->delete();

        $this->actingAs($admin)
            ->put(route('admin.services.update', $activeOther), [
                'title' => 'Update Konflik Trashed',
                'slug' => 'layanan-sementara-lain',
                'category' => VillageService::CATEGORY_GENERAL,
                'short_description' => 'Ringkasan.',
                'description' => 'Deskripsi.',
                'requirements' => ['KTP'],
                'procedures' => ['Langkah 1'],
            ])
            ->assertSessionHasErrors(['slug']);
    }

    public function test_admin_can_verify_unverify_toggle_status_soft_delete_and_restore(): void
    {
        $admin = User::factory()->admin()->create();
        $service = VillageService::factory()->create([
            'slug' => 'layanan-siklus-hidup',
            'is_active' => true,
            'is_verified' => false,
        ]);

        // Verify
        $this->actingAs($admin)
            ->patch(route('admin.services.verify', $service))
            ->assertRedirect();

        $fresh = $service->fresh();
        $this->assertNotNull($fresh);
        $this->assertTrue($fresh->is_verified);
        $this->assertSame($admin->id, $fresh->verified_by);
        $this->assertNotNull($fresh->verified_at);

        // Unverify mengosongkan verified_by dan verified_at
        $this->actingAs($admin)
            ->patch(route('admin.services.unverify', $service))
            ->assertRedirect();

        $fresh = $service->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);

        // Toggle status aktif/nonaktif
        $this->actingAs($admin)
            ->patch(route('admin.services.toggle-status', $service))
            ->assertRedirect();
        $this->assertFalse((bool) $service->fresh()?->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.services.toggle-status', $service))
            ->assertRedirect();
        $this->assertTrue((bool) $service->fresh()?->is_active);

        // Soft delete -> hilang dari daftar normal, muncul di trashed
        $this->actingAs($admin)
            ->delete(route('admin.services.destroy', $service))
            ->assertRedirect();

        $this->assertSoftDeleted('village_services', ['id' => $service->id]);

        $this->actingAs($admin)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('services.data', 0));

        $this->actingAs($admin)
            ->get(route('admin.services.index', ['status' => 'trashed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('services.data', 1)
                ->where('services.data.0.id', $service->id),
            );

        // Restore -> kembali tampil di daftar normal
        $this->actingAs($admin)
            ->post(route('admin.services.restore', $service))
            ->assertRedirect();

        $this->assertNotSoftDeleted('village_services', ['id' => $service->id]);

        $this->actingAs($admin)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('services.data', 1)
                ->where('services.data.0.id', $service->id),
            );
    }

    public function test_index_search_filters_and_pagination_behave_accurately(): void
    {
        $admin = User::factory()->admin()->create();

        VillageService::factory()->verified($admin)->featured()->create([
            'title' => 'Pengantar KTP Diskon_50%',
            'slug' => 'pengantar-ktp-khusus',
            'short_description' => 'Layanan pencatatan KTP penting! bagi warga.',
            'category' => VillageService::CATEGORY_POPULATION,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 11; $i++) {
            VillageService::factory()->create([
                'title' => "Layanan Umum Nomor {$i}",
                'slug' => "layanan-umum-nomor-{$i}",
                'short_description' => 'Panduan umum administrasi desa.',
                'category' => VillageService::CATEGORY_GENERAL,
                'sort_order' => $i + 1,
                'is_active' => true,
                'is_verified' => false,
            ]);
        }

        // Pencarian wildcard literal pada title & short_description & slug
        $this->actingAs($admin)
            ->get(route('admin.services.index', ['search' => '50%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('services.data', 1)
                ->where('services.data.0.slug', 'pengantar-ktp-khusus'),
            );

        $this->actingAs($admin)
            ->get(route('admin.services.index', ['search' => 'penting!']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('services.data', 1)
                ->where('services.data.0.slug', 'pengantar-ktp-khusus'),
            );

        $this->actingAs($admin)
            ->get(route('admin.services.index', ['search' => 'ktp-khusus']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('services.data', 1)
                ->where('services.data.0.slug', 'pengantar-ktp-khusus'),
            );

        // Kombinasi filter kategori + verifikasi + status + pagination halaman 2
        $pageTwoUrl = route('admin.services.index', [
            'category' => VillageService::CATEGORY_GENERAL,
            'verification' => 'unverified',
            'status' => 'active',
            'page' => 2,
        ]);

        $this->actingAs($admin)
            ->get($pageTwoUrl)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('services.current_page', 2)
                ->where('services.last_page', 2)
                ->has('services.data', 1)
                ->where('services.data.0.slug', 'layanan-umum-nomor-11'),
            );

        // Out-of-bounds page diarahkan ke halaman terakhir sambil menjaga filter
        $this->actingAs($admin)
            ->get(route('admin.services.index', [
                'category' => VillageService::CATEGORY_GENERAL,
                'page' => 99,
            ]))
            ->assertRedirect(route('admin.services.index', [
                'category' => VillageService::CATEGORY_GENERAL,
                'page' => 2,
            ]));
    }

    public function test_admin_can_store_channel_structured_requirements_and_sub_services_with_validation(): void
    {
        $admin = User::factory()->admin()->create();

        // Tolak channel tidak sah, requirement_type tidak sah, dan slug sub-layanan duplikat.
        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'title' => 'Layanan Tidak Valid',
                'slug' => 'layanan-tidak-valid',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => 'portal_lain',
                'short_description' => 'Ringkasan tidak valid.',
                'description' => 'Deskripsi tidak valid.',
                'requirement_items' => [
                    ['label' => 'Foto KTP', 'requirement_type' => 'bebas'],
                ],
                'sub_services' => [
                    [
                        'title' => 'Sub 1',
                        'slug' => 'sub-duplikat',
                        'requirements' => [['label' => 'KK', 'requirement_type' => 'wajib']],
                    ],
                    [
                        'title' => 'Sub 2',
                        'slug' => 'sub-duplikat',
                        'requirements' => [['label' => 'KTP', 'requirement_type' => 'wajib']],
                    ],
                ],
                'procedures' => ['Langkah 1'],
            ])
            ->assertSessionHasErrors([
                'service_channel',
                'requirement_items.0.requirement_type',
                'sub_services.0.slug',
                'sub_services.1.slug',
            ]);

        // Simpan layanan PLAVON terstruktur yang sah beserta sub-layanan dan ketentuan bersyarat.
        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'title' => 'Kartu Keluarga Uji',
                'slug' => 'kartu-keluarga-uji',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => VillageService::CHANNEL_PLAVON,
                'short_description' => 'Panduan KK via PLAVON.',
                'description' => 'Penjelasan layanan KK via PLAVON.',
                'requirement_items' => [
                    [
                        'label' => 'Materai Rp10.000',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_OPTIONAL,
                        'condition_note' => 'Opsional sesuai keperluan tertentu.',
                    ],
                ],
                'special_notes' => ['Foto dokumen asli, bukan fotokopi.'],
                'sub_services' => [
                    [
                        'title' => 'Perubahan Biodata',
                        'slug' => 'perubahan-biodata',
                        'requirements' => [
                            ['label' => 'Foto KTP', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY],
                        ],
                    ],
                ],
                'procedures' => ['Buat akun PLAVON', 'Login', 'Unggah foto dokumen asli'],
            ])
            ->assertRedirect(route('admin.services.index'));

        $stored = VillageService::query()->with('subServices')->where('slug', 'kartu-keluarga-uji')->firstOrFail();
        $this->assertSame(VillageService::CHANNEL_PLAVON, $stored->service_channel);
        $this->assertSame(VillageService::PLAVON_URL, $stored->external_url);
        $this->assertCount(1, $stored->subServices);
        $this->assertSame('perubahan-biodata', $stored->subServices->first()?->slug);
        $this->assertSame(VillageService::REQUIREMENT_TYPE_OPTIONAL, $stored->requirement_items[0]['requirement_type'] ?? null);
        $this->assertFalse($stored->is_verified);
    }
}

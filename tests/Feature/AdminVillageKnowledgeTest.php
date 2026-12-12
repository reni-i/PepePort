<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageKnowledge;
use App\Services\PepeBot\VillageKnowledgeRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminVillageKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_warga_cannot_access_or_mutate_knowledge_endpoints(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();

        $knowledge = VillageKnowledge::factory()->create([
            'slug' => 'layanan-awal',
            'title' => 'Layanan Awal',
            'is_verified' => false,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $trashed = VillageKnowledge::factory()->create([
            'slug' => 'layanan-arsip',
            'title' => 'Layanan Arsip',
        ]);
        $trashed->delete();

        $this->get(route('admin.knowledge.index'))->assertRedirect(route('login'));
        $this->get(route('admin.knowledge.create'))->assertRedirect(route('login'));
        $this->post(route('admin.knowledge.store'), [])->assertRedirect(route('login'));
        $this->get(route('admin.knowledge.edit', $knowledge))->assertRedirect(route('login'));
        $this->put(route('admin.knowledge.update', $knowledge), [])->assertRedirect(route('login'));
        $this->patch(route('admin.knowledge.verify', $knowledge))->assertRedirect(route('login'));
        $this->patch(route('admin.knowledge.unverify', $knowledge))->assertRedirect(route('login'));
        $this->patch(route('admin.knowledge.toggle-active', $knowledge))->assertRedirect(route('login'));
        $this->delete(route('admin.knowledge.destroy', $knowledge))->assertRedirect(route('login'));
        $this->post(route('admin.knowledge.restore', $trashed))->assertRedirect(route('login'));

        $this->actingAs($warga)->get(route('admin.knowledge.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.knowledge.create'))->assertForbidden();
        $this->actingAs($warga)->post(route('admin.knowledge.store'), [
            'title' => 'Percobaan Ilegal',
            'slug' => 'percobaan-ilegal',
            'category' => 'Layanan Desa',
            'summary' => 'Tidak boleh tersimpan.',
        ])->assertForbidden();
        $this->actingAs($warga)->get(route('admin.knowledge.edit', $knowledge))->assertForbidden();
        $this->actingAs($warga)->put(route('admin.knowledge.update', $knowledge), [
            'title' => 'Diubah Warga',
            'slug' => 'layanan-awal',
            'category' => 'Layanan Desa',
            'summary' => 'Diubah warga.',
        ])->assertForbidden();
        $this->actingAs($warga)->patch(route('admin.knowledge.verify', $knowledge))->assertForbidden();
        $this->actingAs($warga)->patch(route('admin.knowledge.unverify', $knowledge))->assertForbidden();
        $this->actingAs($warga)->patch(route('admin.knowledge.toggle-active', $knowledge))->assertForbidden();
        $this->actingAs($warga)->delete(route('admin.knowledge.destroy', $knowledge))->assertForbidden();
        $this->actingAs($warga)->post(route('admin.knowledge.restore', $trashed))->assertForbidden();

        $this->assertFalse(Gate::forUser($warga)->allows('viewAny', VillageKnowledge::class));
        $this->assertFalse(Gate::forUser($admin)->allows('forceDelete', $knowledge));

        $this->assertDatabaseCount('village_knowledges', 2);
        $this->assertDatabaseMissing('village_knowledges', ['slug' => 'percobaan-ilegal']);
        $fresh = $knowledge->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame('Layanan Awal', $fresh->title);
        $this->assertFalse($fresh->is_verified);
        $this->assertTrue($fresh->is_active);
        $this->assertSoftDeleted('village_knowledges', ['id' => $trashed->id]);
    }

    public function test_admin_can_view_index_with_filters_and_without_leaking_summary_content_or_keywords(): void
    {
        $admin = User::factory()->admin()->create();

        VillageKnowledge::factory()->verified($admin)->create([
            'slug' => 'jam-pelayanan-resmi',
            'title' => 'Jam Pelayanan Balai Desa',
            'category' => 'Profil Desa',
            'summary' => 'RAHASIA_SUMMARY_INDEX',
            'content' => 'RAHASIA_CONTENT_INDEX',
            'keywords' => ['rahasia_keyword_index'],
            'is_active' => true,
        ]);

        VillageKnowledge::factory()->inactive()->create([
            'slug' => 'entri-nonaktif',
            'title' => 'Entri Nonaktif',
            'category' => 'Layanan Desa',
        ]);

        $trashed = VillageKnowledge::factory()->create([
            'slug' => 'entri-sampah',
            'title' => 'Entri Sampah',
            'category' => 'Layanan Desa',
        ]);
        $trashed->delete();

        $response = $this->actingAs($admin)
            ->get(route('admin.knowledge.index', [
                'search' => 'Balai',
                'verification' => 'verified',
                'status' => 'active',
            ]))
            ->assertOk();

        $response->assertDontSee('RAHASIA_SUMMARY_INDEX');
        $response->assertDontSee('RAHASIA_CONTENT_INDEX');
        $response->assertDontSee('rahasia_keyword_index');

        $response->assertInertia(function (Assert $page): void {
            $page->component('admin/knowledge/index')
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'jam-pelayanan-resmi')
                ->missing('knowledges.data.0.summary')
                ->missing('knowledges.data.0.content')
                ->missing('knowledges.data.0.keywords');
        });

        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', ['status' => 'trashed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'entri-sampah'),
            );

        $this->actingAs($admin)
            ->get(route('admin.knowledge.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/knowledge/create')
                ->missing('knowledge')
                ->missing('knowledges'),
            );
    }

    public function test_admin_can_create_and_edit_knowledge_with_server_audit_fields_and_keyword_normalization(): void
    {
        $creatorAdmin = User::factory()->admin()->create();
        $editorAdmin = User::factory()->admin()->create();
        $spoofedUser = User::factory()->warga()->create();
        $repository = app(VillageKnowledgeRepository::class);

        // Hangatkan cache sebelum store
        $this->assertSame([], $repository->all());
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $this->actingAs($creatorAdmin)
            ->post(route('admin.knowledge.store'), [
                'title' => '  Prosedur Pengantar SKCK  ',
                'slug' => '  prosedur-pengantar-skck ',
                'category' => '  Layanan Desa ',
                'reference_url' => ' /layanan/skck ',
                'keywords' => " pengantar skck , catatan kepolisian \n pengantar skck ,   , surat keterangan ",
                'summary' => '  Ringkasan pengurusan surat pengantar SKCK di Balai Desa Pepe. ',
                'content' => '  Bawa KTP, KK, dan pengantar RT/RW ke loket pelayanan. ',
                'is_verified' => true,
                'verified_by' => $spoofedUser->id,
                'verified_at' => '2026-01-01 00:00:00',
                'created_by' => $spoofedUser->id,
                'updated_by' => $spoofedUser->id,
                'source_type' => 'layanan',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.knowledge.index'));

        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $created = VillageKnowledge::query()->where('slug', 'prosedur-pengantar-skck')->first();
        $this->assertNotNull($created);
        $this->assertSame('Prosedur Pengantar SKCK', $created->title);
        $this->assertSame('Layanan Desa', $created->category);
        $this->assertSame('/layanan/skck', $created->reference_url);
        $this->assertSame(
            ['pengantar skck', 'catatan kepolisian', 'surat keterangan'],
            $created->keywords,
        );
        $this->assertFalse($created->is_verified);
        $this->assertNull($created->verified_by);
        $this->assertNull($created->verified_at);
        $this->assertSame('manual', $created->source_type);
        $this->assertSame($creatorAdmin->id, $created->created_by);
        $this->assertSame($creatorAdmin->id, $created->updated_by);

        $this->actingAs($editorAdmin)
            ->get(route('admin.knowledge.edit', $created))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/knowledge/edit')
                ->where('knowledge.slug', 'prosedur-pengantar-skck')
                ->where('knowledge.summary', 'Ringkasan pengurusan surat pengantar SKCK di Balai Desa Pepe.')
                ->where('knowledge.content', 'Bawa KTP, KK, dan pengantar RT/RW ke loket pelayanan.'),
            );

        // Hangatkan cache sebelum update
        $this->assertCount(1, $repository->all());
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $this->actingAs($editorAdmin)
            ->put(route('admin.knowledge.update', $created), [
                'title' => 'Prosedur Pengantar SKCK Diperbarui',
                'slug' => 'prosedur-pengantar-skck',
                'category' => 'Administrasi Umum',
                'reference_url' => 'https://pepe.desa.id/layanan/skck',
                'keywords' => [' skck ', '', '   ', 'polres', 'skck'],
                'summary' => 'Ringkasan terbaru pengantar SKCK.',
                'content' => null,
                'is_verified' => true,
                'verified_by' => $spoofedUser->id,
                'created_by' => $spoofedUser->id,
                'updated_by' => $spoofedUser->id,
                'source_type' => 'berita',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.knowledge.index'));

        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $updated = $created->fresh();
        $this->assertNotNull($updated);
        $this->assertSame('Prosedur Pengantar SKCK Diperbarui', $updated->title);
        $this->assertSame('Administrasi Umum', $updated->category);
        $this->assertSame('https://pepe.desa.id/layanan/skck', $updated->reference_url);
        $this->assertSame(['skck', 'polres'], $updated->keywords);
        $this->assertNull($updated->content);
        $this->assertFalse($updated->is_verified);
        $this->assertNull($updated->verified_by);
        $this->assertSame('manual', $updated->source_type);
        $this->assertSame($creatorAdmin->id, $updated->created_by);
        $this->assertSame($editorAdmin->id, $updated->updated_by);
    }

    public function test_validation_rejects_duplicate_slug_including_soft_deleted_invalid_urls_and_excess_keywords(): void
    {
        $admin = User::factory()->admin()->create();

        $active = VillageKnowledge::factory()->create(['slug' => 'slug-aktif']);
        $trashed = VillageKnowledge::factory()->create(['slug' => 'slug-di-sampah']);
        $trashed->delete();

        $this->actingAs($admin)
            ->post(route('admin.knowledge.store'), [
                'title' => 'Duplikat Aktif',
                'slug' => 'slug-aktif',
                'category' => 'Layanan Desa',
                'summary' => 'Ringkasan.',
            ])
            ->assertSessionHasErrors(['slug']);

        $this->actingAs($admin)
            ->post(route('admin.knowledge.store'), [
                'title' => 'Duplikat Soft Delete',
                'slug' => 'slug-di-sampah',
                'category' => 'Layanan Desa',
                'summary' => 'Ringkasan.',
            ])
            ->assertSessionHasErrors(['slug']);

        $this->actingAs($admin)
            ->put(route('admin.knowledge.update', $active), [
                'title' => 'Update Duplikat Sampah',
                'slug' => 'slug-di-sampah',
                'category' => 'Layanan Desa',
                'summary' => 'Ringkasan.',
            ])
            ->assertSessionHasErrors(['slug']);

        foreach (['//evil.example.com', 'javascript:alert(1)', 'profil-desa-tanpa-slash'] as $invalidUrl) {
            $this->actingAs($admin)
                ->post(route('admin.knowledge.store'), [
                    'title' => 'URL Tidak Valid',
                    'slug' => 'url-tidak-valid',
                    'category' => 'Profil Desa',
                    'reference_url' => $invalidUrl,
                    'summary' => 'Ringkasan.',
                ])
                ->assertSessionHasErrors(['reference_url']);
        }

        $tooManyKeywords = array_map(static fn (int $n): string => "kata-kunci-{$n}", range(1, 31));

        $this->actingAs($admin)
            ->post(route('admin.knowledge.store'), [
                'title' => 'Keyword Berlebih',
                'slug' => 'keyword-berlebih',
                'category' => 'Profil Desa',
                'keywords' => $tooManyKeywords,
                'summary' => 'Ringkasan.',
            ])
            ->assertSessionHasErrors(['keywords']);

        $this->actingAs($admin)
            ->post(route('admin.knowledge.store'), [
                'title' => 'Keyword Terlalu Panjang',
                'slug' => 'keyword-panjang',
                'category' => 'Profil Desa',
                'keywords' => [str_repeat('a', 81)],
                'summary' => 'Ringkasan.',
            ])
            ->assertSessionHasErrors(['keywords.0']);
    }

    public function test_verify_unverify_toggle_active_soft_delete_and_restore_update_status_and_invalidate_cache(): void
    {
        $admin = User::factory()->admin()->create();

        $knowledge = VillageKnowledge::factory()->create([
            'slug' => 'agenda-karang-taruna',
            'title' => 'Agenda Karang Taruna',
            'category' => 'Kegiatan Desa',
            'keywords' => ['karang taruna', 'rapat pemuda'],
            'summary' => 'Rapat koordinasi bulanan Karang Taruna Desa Pepe.',
            'is_verified' => false,
            'is_active' => true,
        ]);

        $repository = app(VillageKnowledgeRepository::class);
        $this->assertCount(1, $repository->all());
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $this->actingAs($admin)
            ->patch(route('admin.knowledge.verify', $knowledge))
            ->assertRedirect();

        $verified = $knowledge->fresh();
        $this->assertNotNull($verified);
        $this->assertTrue($verified->is_verified);
        $this->assertSame($admin->id, $verified->verified_by);
        $this->assertNotNull($verified->verified_at);
        $this->assertSame($admin->id, $verified->updated_by);
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $this->assertCount(1, $repository->all());
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $this->actingAs($admin)
            ->patch(route('admin.knowledge.unverify', $knowledge))
            ->assertRedirect();

        $unverified = $knowledge->fresh();
        $this->assertNotNull($unverified);
        $this->assertFalse($unverified->is_verified);
        $this->assertNull($unverified->verified_by);
        $this->assertNull($unverified->verified_at);
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $this->assertCount(1, $repository->all());

        $this->actingAs($admin)
            ->patch(route('admin.knowledge.toggle-active', $knowledge))
            ->assertRedirect();

        $inactive = $knowledge->fresh();
        $this->assertNotNull($inactive);
        $this->assertFalse($inactive->is_active);
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertSame([], $repository->all());

        $this->actingAs($admin)
            ->patch(route('admin.knowledge.toggle-active', $knowledge))
            ->assertRedirect();

        $reactivated = $knowledge->fresh();
        $this->assertNotNull($reactivated);
        $this->assertTrue($reactivated->is_active);
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertCount(1, $repository->all());

        $this->actingAs($admin)
            ->delete(route('admin.knowledge.destroy', $knowledge))
            ->assertRedirect(route('admin.knowledge.index'));

        $this->assertSoftDeleted('village_knowledges', ['id' => $knowledge->id]);
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertSame([], $repository->all());

        $this->actingAs($admin)
            ->post(route('admin.knowledge.restore', $knowledge))
            ->assertRedirect(route('admin.knowledge.index'));

        $this->assertNotSoftDeleted('village_knowledges', ['id' => $knowledge->id]);
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertCount(1, $repository->all());
    }

    public function test_crud_and_status_changes_accurately_affect_pepebot_retrieval_and_gemini_context(): void
    {
        $admin = User::factory()->admin()->create();

        $knowledge = VillageKnowledge::factory()->create([
            'slug' => 'layanan-surat-nikah-n1',
            'title' => 'Pengantar Nikah N1 Desa',
            'category' => 'Layanan Desa',
            'reference_url' => '/layanan/pengantar-nikah',
            'keywords' => ['pengantar nikah', 'surat n1'],
            'summary' => 'Panduan sementara pengurusan surat pengantar nikah N1.',
            'content' => 'Bawa fotokopi KTP dan KK kedua calon mempelai.',
            'is_verified' => false,
            'is_active' => true,
        ]);

        config([
            'pepebot.enabled' => true,
            'pepebot.provider' => 'gemini',
            'pepebot.providers.gemini.api_key' => 'fake-test-api-key',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Informasi pengantar nikah N1 tersedia di layanan desa.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Belum terverifikasi -> tetap masuk retrieval, is_sample = true, dan prompt bertanda BELUM TERVERIFIKASI
        $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana mengurus surat pengantar nikah n1?',
        ])->assertOk()
            ->assertJsonPath('mode', 'ai')
            ->assertJsonPath('sources.0.is_sample', true);

        Http::assertSent(function (HttpClientRequest $request): bool {
            $systemText = (string) ($request->data()['systemInstruction']['parts'][0]['text'] ?? '');

            return str_contains($systemText, 'BELUM TERVERIFIKASI')
                && ! str_contains($systemText, 'TERVERIFIKASI RESMI');
        });

        // Nonaktifkan -> tidak masuk retrieval, PepeBot fallback tanpa memanggil Gemini
        $this->actingAs($admin)
            ->patch(route('admin.knowledge.toggle-active', $knowledge))
            ->assertRedirect();

        Http::fake();
        $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana mengurus surat pengantar nikah n1?',
        ])->assertOk()
            ->assertJsonPath('mode', 'fallback');
        Http::assertNothingSent();

        // Aktifkan kembali + verifikasi -> kembali masuk retrieval sebagai TERVERIFIKASI RESMI (is_sample = false)
        $this->actingAs($admin)->patch(route('admin.knowledge.toggle-active', $knowledge));
        $this->actingAs($admin)->patch(route('admin.knowledge.verify', $knowledge));

        config(['pepebot.enabled' => false]);
        $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana mengurus surat pengantar nikah n1?',
        ])->assertOk()
            ->assertJsonPath('mode', 'retrieval')
            ->assertJsonPath('sources.0.is_sample', false);

        // Soft delete -> keluar dari retrieval (fallback)
        $this->actingAs($admin)->delete(route('admin.knowledge.destroy', $knowledge));

        $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana mengurus surat pengantar nikah n1?',
        ])->assertOk()
            ->assertJsonPath('mode', 'fallback');

        // Restore -> kembali aktif dalam retrieval dengan status terverifikasinya
        $this->actingAs($admin)->post(route('admin.knowledge.restore', $knowledge));

        $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana mengurus surat pengantar nikah n1?',
        ])->assertOk()
            ->assertJsonPath('mode', 'retrieval')
            ->assertJsonPath('sources.0.is_sample', false);
    }

    public function test_index_supports_keyword_search_escaped_wildcards_and_trashed_categories(): void
    {
        $admin = User::factory()->admin()->create();

        VillageKnowledge::factory()->create([
            'slug' => 'layanan-skck-polres',
            'title' => 'Pengurusan Pengantar Kepolisian',
            'category' => 'Layanan Desa',
            'keywords' => ['SKCK', 'Catatan Kepolisian'],
        ]);

        VillageKnowledge::factory()->create([
            'slug' => 'unik-slug-khusus-99',
            'title' => 'Perekaman KTP Elektronik',
            'category' => 'Administrasi Umum',
            'keywords' => ['e-ktp', 'diskon_50%', 'penting!'],
        ]);

        VillageKnowledge::factory()->create([
            'slug' => 'agenda-karang-taruna',
            'title' => 'Pertemuan Rutin Pemuda',
            'category' => 'Kategori Khusus Pencarian',
            'keywords' => ['diskonx500', 'biasa'],
        ]);

        $trashedUniqueCategory = VillageKnowledge::factory()->create([
            'slug' => 'arsip-agenda-khusus',
            'title' => 'Agenda Arsip Khusus',
            'category' => 'Kategori Arsip Khusus',
            'keywords' => ['arsip lama'],
        ]);
        $trashedUniqueCategory->delete();

        // Pencarian berdasarkan title
        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', ['search' => 'Pengantar Kepolisian']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'layanan-skck-polres'),
            );

        // Pencarian berdasarkan slug
        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', ['search' => 'unik-slug-khusus']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'unik-slug-khusus-99'),
            );

        // Pencarian berdasarkan category
        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', ['search' => 'Kategori Khusus Pencarian']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'agenda-karang-taruna'),
            );

        // Pencarian keywords case-insensitive dan partial match
        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', ['search' => 'catatan kepo']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'layanan-skck-polres'),
            );

        // Karakter wildcard SQL (%, _, dan !) harus ter-escape secara literal
        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', ['search' => '50%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'unik-slug-khusus-99'),
            );

        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', ['search' => 'diskon_50']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'unik-slug-khusus-99'),
            );

        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', ['search' => 'penting!']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'unik-slug-khusus-99'),
            );

        // Kategori milik entri soft-deleted tetap tersedia pada props categories
        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', [
                'status' => 'trashed',
                'category' => 'Kategori Arsip Khusus',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('knowledges.data', 1)
                ->where('knowledges.data.0.slug', 'arsip-agenda-khusus')
                ->where('categories', [
                    'Administrasi Umum',
                    'Kategori Arsip Khusus',
                    'Kategori Khusus Pencarian',
                    'Layanan Desa',
                ]),
            );
    }

    public function test_actions_preserve_filters_and_clamp_out_of_range_pagination_page(): void
    {
        $admin = User::factory()->admin()->create();

        $items = [];
        for ($i = 1; $i <= 11; $i++) {
            $items[] = VillageKnowledge::factory()->create([
                'slug' => "item-layanan-{$i}",
                'title' => "Item Layanan {$i}",
                'category' => 'Layanan Desa',
                'keywords' => ['layanan publik'],
                'is_active' => true,
                'is_verified' => false,
                'updated_at' => now()->addMinutes($i),
            ]);
        }

        $oldestItem = $items[0];
        $pageTwoUrl = route('admin.knowledge.index', [
            'search' => 'layanan publik',
            'category' => 'Layanan Desa',
            'verification' => 'unverified',
            'status' => 'active',
            'page' => 2,
        ]);

        // Halaman 2 memuat 1 item dengan kombinasi lengkap filter + tautan pagination menjaga filter aktif
        $this->actingAs($admin)
            ->get($pageTwoUrl)
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($oldestItem): void {
                $page->where('knowledges.current_page', 2)
                    ->where('knowledges.last_page', 2)
                    ->has('knowledges.data', 1)
                    ->where('knowledges.data.0.slug', $oldestItem->slug);

                $firstLinkUrl = (string) ($page->toArray()['props']['knowledges']['links'][0]['url'] ?? '');
                $this->assertStringContainsString('search=layanan', $firstLinkUrl);
                $this->assertStringContainsString('verification=unverified', $firstLinkUrl);
                $this->assertStringContainsString('status=active', $firstLinkUrl);
            });

        // Menghapus item terakhir di halaman 2 mengembalikan ke halaman 1 dengan filter tetap aktif dan flash toast tetap ada
        $deleteResponse = $this->actingAs($admin)
            ->from($pageTwoUrl)
            ->followingRedirects()
            ->delete(route('admin.knowledge.destroy', $oldestItem));

        $deleteResponse->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('knowledges.current_page', 1)
                ->where('knowledges.last_page', 1)
                ->where('knowledges.total', 10)
                ->where('filters.search', 'layanan publik')
                ->where('filters.category', 'Layanan Desa')
                ->where('filters.verification', 'unverified')
                ->where('filters.status', 'active')
                ->hasFlash('toast.type', 'success'),
            );

        // Restore dari halaman filter trashed tetap mempertahankan query filter aktif
        $trashedFilterUrl = route('admin.knowledge.index', [
            'status' => 'trashed',
            'category' => 'Layanan Desa',
        ]);

        $this->actingAs($admin)
            ->from($trashedFilterUrl)
            ->post(route('admin.knowledge.restore', $oldestItem))
            ->assertRedirect($trashedFilterUrl);

        // Akses manual page di luar batas langsung diarahkan ke halaman terakhir yang valid
        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', [
                'category' => 'Layanan Desa',
                'page' => 99,
            ]))
            ->assertRedirect(route('admin.knowledge.index', [
                'category' => 'Layanan Desa',
                'page' => 2,
            ]));

        // Akses page > 1 ketika hasil filter kosong (total = 0) diarahkan ke halaman 1 dengan filter tetap terjaga
        $this->actingAs($admin)
            ->get(route('admin.knowledge.index', [
                'search' => 'tidak-akan-pernah-ada-xyz',
                'page' => 2,
            ]))
            ->assertRedirect(route('admin.knowledge.index', [
                'search' => 'tidak-akan-pernah-ada-xyz',
            ]));
    }

    public function test_keywords_deduplicate_case_insensitively_and_indonesian_validation_messages_apply(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.knowledge.store'), [
                'title' => 'Pengujian Deduplikasi Keyword',
                'slug' => 'uji-dedup-keyword',
                'category' => 'Administrasi Umum',
                'keywords' => ['Administrasi', 'administrasi', ' ADMINISTRASI ', 'Layanan'],
                'summary' => 'Ringkasan layanan administrasi.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.knowledge.index'));

        $created = VillageKnowledge::query()->where('slug', 'uji-dedup-keyword')->first();
        $this->assertNotNull($created);
        $this->assertSame(['Administrasi', 'Layanan'], $created->keywords);

        $this->actingAs($admin)
            ->post(route('admin.knowledge.store'), [
                'title' => 'Validasi Pesan Indonesia',
                'slug' => 'validasi-pesan-indonesia',
                'category' => 'Layanan Desa',
                'reference_url' => '/'.str_repeat('a', 260),
                'summary' => 'Ringkasan.',
                'is_active' => 'bukan-boolean',
            ])
            ->assertSessionHasErrors([
                'reference_url' => 'URL rujukan maksimal 255 karakter.',
                'is_active' => 'Status aktif harus berupa nilai benar atau salah.',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.knowledge.store'), [
                'title' => '',
                'slug' => 'uji-dedup-keyword',
                'category' => 'Layanan Desa',
                'reference_url' => ['bukan-teks'],
                'summary' => '',
            ])
            ->assertSessionHasErrors([
                'title' => 'Judul pengetahuan wajib diisi.',
                'slug' => 'Slug sudah digunakan (termasuk oleh entri yang berada di arsip terhapus).',
                'reference_url' => 'URL rujukan harus berupa teks.',
                'summary' => 'Ringkasan pengetahuan wajib diisi.',
            ]);
    }

    public function test_unverified_admin_and_unknown_or_empty_roles_cannot_access_knowledge_endpoints(): void
    {
        $knowledge = VillageKnowledge::factory()->create([
            'slug' => 'layanan-terproteksi',
        ]);
        $trashed = VillageKnowledge::factory()->create([
            'slug' => 'arsip-terproteksi',
        ]);
        $trashed->delete();

        $unverifiedAdmin = User::factory()->admin()->unverified()->create();

        $this->actingAs($unverifiedAdmin)
            ->get(route('admin.knowledge.index'))
            ->assertRedirect(route('verification.notice'));
        $this->actingAs($unverifiedAdmin)
            ->post(route('admin.knowledge.store'), [])
            ->assertRedirect(route('verification.notice'));
        $this->actingAs($unverifiedAdmin)
            ->patch(route('admin.knowledge.verify', $knowledge))
            ->assertRedirect(route('verification.notice'));
        $this->actingAs($unverifiedAdmin)
            ->delete(route('admin.knowledge.destroy', $knowledge))
            ->assertRedirect(route('verification.notice'));
        $this->actingAs($unverifiedAdmin)
            ->post(route('admin.knowledge.restore', $trashed))
            ->assertRedirect(route('verification.notice'));

        foreach (['tamu_tidak_valid', '', '   '] as $invalidRole) {
            $user = User::factory()->warga()->create();
            DB::table('users')->where('id', $user->id)->update(['role' => $invalidRole]);
            $freshUser = $user->fresh();
            $this->assertNotNull($freshUser);

            $this->assertFalse(Gate::forUser($freshUser)->allows('viewAny', VillageKnowledge::class));

            $this->actingAs($freshUser)
                ->get(route('admin.knowledge.index'))
                ->assertForbidden();
            $this->actingAs($freshUser)
                ->post(route('admin.knowledge.store'), [])
                ->assertForbidden();
            $this->actingAs($freshUser)
                ->patch(route('admin.knowledge.verify', $knowledge))
                ->assertForbidden();
            $this->actingAs($freshUser)
                ->delete(route('admin.knowledge.destroy', $knowledge))
                ->assertForbidden();
            $this->actingAs($freshUser)
                ->post(route('admin.knowledge.restore', $trashed))
                ->assertForbidden();
        }
    }

    public function test_model_blocks_mass_assignment_for_audit_and_verification_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $created = VillageKnowledge::create([
            'slug' => 'proteksi-mass-assignment',
            'title' => 'Proteksi Mass Assignment',
            'category' => 'Profil Desa',
            'keywords' => ['profil'],
            'summary' => 'Ringkasan.',
            'is_verified' => true,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'source_type' => 'berita',
            'source_id' => 99,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $fresh = $created->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
        $this->assertSame('manual', $fresh->source_type);
        $this->assertNull($fresh->source_id);
        $this->assertNull($fresh->created_by);
        $this->assertNull($fresh->updated_by);

        $fresh->fill([
            'title' => 'Judul Terupdate Aman',
            'is_verified' => true,
            'verified_by' => $admin->id,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ])->save();

        $reloaded = $fresh->fresh();
        $this->assertNotNull($reloaded);
        $this->assertSame('Judul Terupdate Aman', $reloaded->title);
        $this->assertFalse($reloaded->is_verified);
        $this->assertNull($reloaded->verified_by);
        $this->assertNull($reloaded->created_by);
        $this->assertNull($reloaded->updated_by);
    }
}

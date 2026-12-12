<?php

namespace App\Services\Portal;

use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Services\Media\PublicImageStorage;
use App\Services\PepeBot\VillageKnowledgeRepository;
use Database\Seeders\VillageProfileSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Mengelola resolusi singleton VillageProfile serta operasi persistensi gambar
 * lintas tabel profil, perangkat, dan potensi desa secara transaksional.
 */
class VillageProfileService
{
    public const PROFILE_MEDIA_DIRECTORY = 'portal/profil';

    public const OFFICIAL_MEDIA_DIRECTORY = 'portal/profil/perangkat';

    public const POTENTIAL_MEDIA_DIRECTORY = 'portal/profil/potensi';

    public function __construct(
        public PublicImageStorage $imageStorage,
        public ?PublicVillageProfileService $publicProfileService = null,
        public ?VillageKnowledgeRepository $knowledgeRepository = null,
    ) {}

    /**
     * Ambil record singleton profil desa; hanya jalankan seeder awal jika tabel masih kosong.
     */
    public function resolveSingleton(): VillageProfile
    {
        $existing = VillageProfile::query()->orderBy('id')->first();

        if ($existing !== null) {
            return $existing;
        }

        app(VillageProfileSeeder::class)->run();

        return VillageProfile::query()->orderBy('id')->firstOrFail();
    }

    /**
     * Perbarui profil portal & desa beserta tiga slot media secara atomik.
     * File baru dibersihkan bila transaksi gagal; file lama hanya dihapus setelah commit dan tidak lagi dipakai record lain.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateProfile(
        VillageProfile $profile,
        array $attributes,
        ?UploadedFile $logoFile,
        bool $removeLogo,
        ?UploadedFile $heroImageFile,
        bool $removeHeroImage,
        ?UploadedFile $historyImageFile,
        bool $removeHistoryImage,
        ?int $actorId,
    ): VillageProfile {
        $oldPaths = [
            'logo_path' => $profile->logo_path,
            'hero_image_path' => $profile->hero_image_path,
            'history_image_path' => $profile->history_image_path,
        ];

        $uploadedPaths = [];
        $targetPaths = $oldPaths;

        try {
            $uploads = [
                'logo_path' => [$logoFile, $removeLogo],
                'hero_image_path' => [$heroImageFile, $removeHeroImage],
                'history_image_path' => [$historyImageFile, $removeHistoryImage],
            ];

            foreach ($uploads as $column => [$file, $shouldRemove]) {
                if ($file instanceof UploadedFile) {
                    $storedPath = $this->imageStorage->store($file, self::PROFILE_MEDIA_DIRECTORY);
                    $uploadedPaths[] = $storedPath;
                    $targetPaths[$column] = $storedPath;
                } elseif ($shouldRemove) {
                    $targetPaths[$column] = null;
                }
            }

            $updatedProfile = DB::transaction(static function () use ($profile, $attributes, $targetPaths, $actorId): VillageProfile {
                $profile->fill($attributes);
                $profile->logo_path = $targetPaths['logo_path'];
                $profile->hero_image_path = $targetPaths['hero_image_path'];
                $profile->history_image_path = $targetPaths['history_image_path'];
                $profile->updated_by = $actorId;

                if ($profile->created_by === null && $actorId !== null) {
                    $profile->created_by = $actorId;
                }

                $profile->save();

                return $profile;
            });
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $uploadedPath) {
                $this->imageStorage->delete($uploadedPath);
            }

            throw $exception;
        }

        foreach ($oldPaths as $column => $oldPath) {
            if ($oldPath !== null && $oldPath !== $targetPaths[$column]) {
                $this->deleteImageIfUnreferenced($oldPath);
            }
        }

        $this->invalidatePublicCache();

        return $updatedProfile;
    }

    /**
     * Simpan atau perbarui data perangkat desa beserta foto profil secara atomik.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function saveOfficial(
        VillageProfile $profile,
        ?VillageOfficial $official,
        array $attributes,
        ?UploadedFile $photoFile,
        bool $removePhoto,
        ?int $actorId,
    ): VillageOfficial {
        $isNew = $official === null;
        $targetModel = $official ?? new VillageOfficial;
        $oldPath = $isNew ? null : $targetModel->photo_path;
        $uploadedPath = $photoFile instanceof UploadedFile
            ? $this->imageStorage->store($photoFile, self::OFFICIAL_MEDIA_DIRECTORY)
            : null;

        $targetPath = match (true) {
            $uploadedPath !== null => $uploadedPath,
            $removePhoto => null,
            default => $oldPath,
        };

        try {
            $saved = DB::transaction(static function () use ($profile, $targetModel, $isNew, $attributes, $targetPath, $actorId): VillageOfficial {
                $targetModel->fill($attributes);
                $targetModel->photo_path = $targetPath;
                $targetModel->updated_by = $actorId;

                if ($isNew) {
                    $targetModel->village_profile_id = $profile->id;
                    $targetModel->is_verified = false;
                    $targetModel->verified_by = null;
                    $targetModel->verified_at = null;
                    $targetModel->created_by = $actorId;
                } elseif ($targetModel->is_verified && $targetModel->verificationErrors() !== []) {
                    $targetModel->is_verified = false;
                    $targetModel->verified_by = null;
                    $targetModel->verified_at = null;
                }

                $targetModel->save();

                return $targetModel;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                $this->imageStorage->delete($uploadedPath);
            }

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $targetPath) {
            $this->deleteImageIfUnreferenced($oldPath);
        }

        $this->invalidatePublicCache();

        return $saved;
    }

    /**
     * Simpan atau perbarui data potensi desa beserta gambar secara atomik.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function savePotential(
        VillageProfile $profile,
        ?VillagePotential $potential,
        array $attributes,
        ?UploadedFile $imageFile,
        bool $removeImage,
        ?int $actorId,
    ): VillagePotential {
        $isNew = $potential === null;
        $targetModel = $potential ?? new VillagePotential;
        $oldPath = $isNew ? null : $targetModel->image_path;
        $uploadedPath = $imageFile instanceof UploadedFile
            ? $this->imageStorage->store($imageFile, self::POTENTIAL_MEDIA_DIRECTORY)
            : null;

        $targetPath = match (true) {
            $uploadedPath !== null => $uploadedPath,
            $removeImage => null,
            default => $oldPath,
        };

        try {
            $saved = DB::transaction(static function () use ($profile, $targetModel, $isNew, $attributes, $targetPath, $actorId): VillagePotential {
                $targetModel->fill($attributes);
                $targetModel->image_path = $targetPath;
                $targetModel->updated_by = $actorId;

                if ($isNew) {
                    $targetModel->village_profile_id = $profile->id;
                    $targetModel->is_verified = false;
                    $targetModel->verified_by = null;
                    $targetModel->verified_at = null;
                    $targetModel->created_by = $actorId;
                } elseif ($targetModel->is_verified && $targetModel->verificationErrors() !== []) {
                    $targetModel->is_verified = false;
                    $targetModel->verified_by = null;
                    $targetModel->verified_at = null;
                }

                $targetModel->save();

                return $targetModel;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                $this->imageStorage->delete($uploadedPath);
            }

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $targetPath) {
            $this->deleteImageIfUnreferenced($oldPath);
        }

        $this->invalidatePublicCache();

        return $saved;
    }

    /**
     * Periksa apakah suatu path gambar relatif masih direferensikan oleh record atau kolom lain.
     */
    public function isImagePathReferenced(string $path): bool
    {
        $normalized = trim(str_replace('\\', '/', $path));

        if ($normalized === '') {
            return false;
        }

        $usedInProfiles = VillageProfile::query()
            ->where(static function ($query) use ($normalized): void {
                $query->where('logo_path', $normalized)
                    ->orWhere('hero_image_path', $normalized)
                    ->orWhere('history_image_path', $normalized);
            })
            ->exists();

        if ($usedInProfiles) {
            return true;
        }

        $usedInOfficials = VillageOfficial::withTrashed()
            ->where('photo_path', $normalized)
            ->exists();

        if ($usedInOfficials) {
            return true;
        }

        return VillagePotential::withTrashed()
            ->where('image_path', $normalized)
            ->exists();
    }

    /**
     * Hapus file gambar hanya bila sudah tidak direferensikan oleh entitas mana pun.
     */
    public function deleteImageIfUnreferenced(?string $path): bool
    {
        if (! is_string($path) || trim($path) === '') {
            return false;
        }

        if ($this->isImagePathReferenced($path)) {
            return false;
        }

        return $this->imageStorage->delete($path);
    }

    /**
     * Pastikan entitas anak milik singleton profil desa yang sedang aktif.
     */
    public function assertBelongsToProfile(VillageProfile $profile, VillageOfficial|VillagePotential $child): void
    {
        if ($child->village_profile_id !== $profile->id) {
            abort(404);
        }
    }

    /**
     * Tandai entitas sebagai terverifikasi resmi atau batalkan status verifikasinya.
     *
     * @throws ValidationException
     */
    public function setVerification(
        VillageProfile|VillageOfficial|VillagePotential $model,
        bool $verified,
        ?int $actorId,
    ): void {
        if ($verified && ($model instanceof VillageOfficial || $model instanceof VillagePotential)) {
            $errors = $model->verificationErrors();

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }

        DB::transaction(static function () use ($model, $verified, $actorId): void {
            $model->is_verified = $verified;
            $model->verified_by = $verified ? $actorId : null;
            $model->verified_at = $verified ? now() : null;
            $model->updated_by = $actorId;
            $model->save();
        });

        $this->invalidatePublicCache();
    }

    /**
     * Ubah status aktif entitas anak tanpa menyentuh file media.
     */
    public function toggleActive(VillageOfficial|VillagePotential $model, ?int $actorId): void
    {
        DB::transaction(static function () use ($model, $actorId): void {
            $model->is_active = ! $model->is_active;
            $model->updated_by = $actorId;
            $model->save();
        });

        $this->invalidatePublicCache();
    }

    /**
     * Soft delete entitas anak tanpa menghapus file media terkait.
     */
    public function softDelete(VillageOfficial|VillagePotential $model, ?int $actorId): void
    {
        DB::transaction(static function () use ($model, $actorId): void {
            $model->updated_by = $actorId;
            $model->save();
            $model->delete();
        });

        $this->invalidatePublicCache();
    }

    /**
     * Pulihkan entitas anak yang terhapus lunak dalam kondisi nonaktif dan belum terverifikasi.
     */
    public function restore(VillageOfficial|VillagePotential $model, ?int $actorId): void
    {
        DB::transaction(static function () use ($model, $actorId): void {
            $model->is_active = false;
            $model->is_verified = false;
            $model->verified_by = null;
            $model->verified_at = null;
            $model->updated_by = $actorId;

            if ($model->trashed()) {
                $model->restore();
            } else {
                $model->save();
            }
        });

        $this->invalidatePublicCache();
    }

    private function invalidatePublicCache(): void
    {
        ($this->publicProfileService ?? app(PublicVillageProfileService::class))->clearCache();
        ($this->knowledgeRepository ?? app(VillageKnowledgeRepository::class))->clearCache();
    }
}

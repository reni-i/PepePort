<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('umkms', function (Blueprint $table): void {
            $table->string('image_path', 255)->nullable()->after('google_maps_url');
            $table->string('image_attribution', 255)->nullable()->after('image_path');
            $table->string('image_source_url', 500)->nullable()->after('image_attribution');
            $table->boolean('is_image_illustration')->default(false)->after('image_source_url');
            $table->string('social_url', 500)->nullable()->after('public_contact');
            $table->boolean('is_featured')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('umkms', function (Blueprint $table): void {
            $table->dropColumn([
                'image_path',
                'image_attribution',
                'image_source_url',
                'is_image_illustration',
                'social_url',
                'is_featured',
            ]);
        });
    }
};

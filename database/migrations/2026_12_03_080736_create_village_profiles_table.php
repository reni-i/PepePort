<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('village_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('portal_name', 80)->default('PepePort');
            $table->string('portal_tagline', 140)->default('Smart Digital Village Portal');
            $table->string('logo_path', 255)->nullable();

            $table->string('hero_subtitle', 160);
            $table->string('hero_title', 200);
            $table->text('hero_description');
            $table->string('hero_image_path', 255)->nullable();
            $table->string('hero_image_caption', 255)->nullable();

            $table->string('village_name', 120)->default('Desa Pepe');
            $table->string('district_name', 120)->nullable();
            $table->string('regency_name', 120)->nullable();
            $table->string('province_name', 120)->nullable();
            $table->string('region_code', 50)->nullable();
            $table->string('postal_code', 15)->nullable();

            $table->string('area_size', 80)->nullable();
            $table->string('population_summary', 80)->nullable();
            $table->string('territory_divisions', 120)->nullable();

            $table->string('profile_hero_subtitle', 160)->nullable();
            $table->string('profile_hero_title', 200)->nullable();
            $table->text('profile_hero_description')->nullable();

            $table->string('history_title', 200)->nullable();
            $table->json('history_paragraphs')->nullable();
            $table->string('history_image_path', 255)->nullable();

            $table->text('vision_text')->nullable();
            $table->json('missions')->nullable();
            $table->json('public_facilities')->nullable();

            $table->text('office_address')->nullable();
            $table->string('service_hours', 200)->nullable();
            $table->string('official_phone', 50)->nullable();
            $table->string('official_email', 120)->nullable();
            $table->decimal('map_latitude', 10, 7)->nullable();
            $table->decimal('map_longitude', 10, 7)->nullable();

            $table->boolean('is_verified')->default(false)->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('village_profiles');
    }
};

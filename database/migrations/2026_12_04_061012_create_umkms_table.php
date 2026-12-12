<?php

use App\Enums\UmkmVerificationStatus;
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
        Schema::create('umkms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('category', 80)->index();
            $table->string('short_description', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('address', 255)->nullable();
            $table->string('google_maps_url', 500)->nullable();
            $table->string('source_contact', 100)->nullable();
            $table->string('public_contact', 100)->nullable();
            $table->boolean('is_contact_public')->default(false);
            $table->string('discovery_source', 60)->index();
            $table->string('source_url', 500)->nullable();
            $table->enum('verification_status', UmkmVerificationStatus::values())
                ->default(UmkmVerificationStatus::Candidate->value)
                ->index();
            $table->boolean('village_area_verified')->default(false)->index();
            $table->text('confirmation_note')->nullable();
            $table->timestamp('source_checked_at')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['verification_status', 'is_active', 'sort_order'], 'umkms_status_active_sort_idx');
            $table->index(['category', 'verification_status', 'is_active'], 'umkms_category_status_active_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('umkms');
    }
};

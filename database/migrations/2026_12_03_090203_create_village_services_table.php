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
        Schema::create('village_services', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 160)->unique();
            $table->string('category', 100)->index();
            $table->text('short_description');
            $table->longText('description');
            $table->json('requirements');
            $table->json('procedures');
            $table->string('estimated_duration', 150)->nullable();
            $table->string('fee_information', 150)->nullable();
            $table->text('additional_info')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_verified')->default(false)->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'is_verified', 'sort_order'], 'village_services_active_verified_sort_idx');
            $table->index(['category', 'is_active', 'is_verified', 'sort_order'], 'village_services_cat_active_verified_sort_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('village_services');
    }
};

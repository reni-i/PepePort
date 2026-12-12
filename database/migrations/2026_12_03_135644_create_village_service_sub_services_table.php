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
        Schema::create('village_service_sub_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_service_id')
                ->constrained('village_services')
                ->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 160);
            $table->text('summary')->nullable();
            $table->text('action_note')->nullable();
            $table->json('requirements');
            $table->json('procedures')->nullable();
            $table->json('special_notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['village_service_id', 'slug'], 'village_service_sub_services_parent_slug_unique');
            $table->index(['village_service_id', 'is_active', 'sort_order'], 'village_service_sub_services_parent_active_sort_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('village_service_sub_services');
    }
};

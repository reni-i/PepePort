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
        Schema::create('village_activities', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 180)->unique();
            $table->string('category', 60)->index();
            $table->text('summary');
            $table->longText('description');
            $table->date('activity_date')->index();
            $table->string('date_label', 100)->nullable();
            $table->string('start_time', 10)->nullable();
            $table->string('end_time', 10)->nullable();
            $table->string('time_label', 120)->nullable();
            $table->string('location', 255);
            $table->string('organizer', 200)->default('Pemerintah Desa Pepe');
            $table->string('source_name', 160)->nullable();
            $table->string('source_url', 500)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('image_attribution', 500)->nullable();
            $table->string('image_source_url', 500)->nullable();
            $table->string('publication_status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'activity_date', 'id'], 'activities_status_date_id_idx');
            $table->index(['category', 'publication_status', 'activity_date'], 'activities_cat_status_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('village_activities');
    }
};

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
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 180)->unique();
            $table->string('category', 60)->index();
            $table->text('excerpt');
            $table->longText('content');
            $table->string('image_path', 255)->nullable();
            $table->string('image_attribution', 500)->nullable();
            $table->string('image_source_url', 500)->nullable();
            $table->string('author', 160)->default('Admin Desa Pepe');
            $table->string('source_name', 160)->nullable();
            $table->string('source_url', 500)->nullable();
            $table->string('read_time', 60)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at', 'id'], 'news_status_published_id_idx');
            $table->index(['category', 'status', 'published_at'], 'news_category_status_published_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};

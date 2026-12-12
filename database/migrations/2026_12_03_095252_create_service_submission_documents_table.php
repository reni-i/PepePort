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
        Schema::create('service_submission_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_submission_id')->constrained('service_submissions')->cascadeOnDelete();
            $table->string('document_label', 200);
            $table->string('requirement_key', 100)->nullable();
            $table->string('disk', 30)->default('local');
            $table->string('file_path', 255);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('verification_status', 30)->default('pending')->index();
            $table->text('revision_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['service_submission_id', 'verification_status'], 'service_submission_docs_sub_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_submission_documents');
    }
};

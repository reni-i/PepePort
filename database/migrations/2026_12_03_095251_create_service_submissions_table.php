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
        Schema::create('service_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('submission_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('village_service_id')->nullable()->constrained('village_services')->nullOnDelete();
            $table->string('service_title_snapshot', 200);
            $table->string('service_slug_snapshot', 160);
            $table->string('service_category_snapshot', 100);
            $table->json('service_requirements_snapshot');
            $table->json('service_procedures_snapshot');
            $table->string('applicant_name', 150);
            $table->string('applicant_phone', 30);
            $table->text('applicant_address');
            $table->text('purpose_notes')->nullable();
            $table->json('form_payload');
            $table->string('status', 40)->default('submitted')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status', 'created_at'], 'service_submissions_user_status_created_idx');
            $table->index(['status', 'submitted_at'], 'service_submissions_status_submitted_idx');
            $table->index(['village_service_id', 'status'], 'service_submissions_service_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_submissions');
    }
};

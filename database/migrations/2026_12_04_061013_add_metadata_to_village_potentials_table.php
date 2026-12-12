<?php

use App\Enums\PotentialActivityStatus;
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
        Schema::table('village_potentials', function (Blueprint $table) {
            $table->unsignedSmallInteger('data_year')->nullable()->after('link_label')->index();
            $table->unsignedSmallInteger('publication_year')->nullable()->after('data_year');
            $table->string('source_name', 255)->nullable()->after('publication_year');
            $table->string('source_type', 50)->nullable()->after('source_name')->index();
            $table->string('source_url', 500)->nullable()->after('source_type');
            $table->string('activity_status', 40)
                ->default(PotentialActivityStatus::PendingConfirmation->value)
                ->after('source_url')
                ->index();
            $table->text('confirmation_note')->nullable()->after('activity_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('village_potentials', function (Blueprint $table) {
            $table->dropIndex(['data_year']);
            $table->dropIndex(['source_type']);
            $table->dropIndex(['activity_status']);
            $table->dropColumn([
                'data_year',
                'publication_year',
                'source_name',
                'source_type',
                'source_url',
                'activity_status',
                'confirmation_note',
            ]);
        });
    }
};

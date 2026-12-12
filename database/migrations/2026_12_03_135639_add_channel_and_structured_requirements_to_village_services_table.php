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
        Schema::table('village_services', function (Blueprint $table) {
            $table->string('service_channel', 30)->default('kantor_desa')->after('category')->index();
            $table->json('requirement_items')->nullable()->after('requirements');
            $table->json('special_notes')->nullable()->after('additional_info');
            $table->string('external_url', 255)->nullable()->after('special_notes');

            $table->index(
                ['service_channel', 'is_active', 'is_verified', 'sort_order'],
                'village_services_channel_active_verified_sort_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('village_services', function (Blueprint $table) {
            $table->dropIndex('village_services_channel_active_verified_sort_idx');
            $table->dropColumn([
                'service_channel',
                'requirement_items',
                'special_notes',
                'external_url',
            ]);
        });
    }
};

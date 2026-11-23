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
        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'is_active', 'name', 'id'], 'users_role_status_name_id_index');
            $table->index(['is_active', 'name', 'id'], 'users_status_name_id_index');
        });

        Schema::table('monitoring_sessions', function (Blueprint $table) {
            $table->index(['status', 'id'], 'monitoring_sessions_status_id_index');
            $table->index('deleted_at', 'monitoring_sessions_deleted_at_index');
        });

        Schema::table('processing_jobs', function (Blueprint $table) {
            $table->index(['status', 'processing_mode', 'id'], 'processing_jobs_status_mode_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('processing_jobs', function (Blueprint $table) {
            $table->dropIndex('processing_jobs_status_mode_id_index');
        });

        Schema::table('monitoring_sessions', function (Blueprint $table) {
            $table->dropIndex('monitoring_sessions_deleted_at_index');
            $table->dropIndex('monitoring_sessions_status_id_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_status_name_id_index');
            $table->dropIndex('users_role_status_name_id_index');
        });
    }
};

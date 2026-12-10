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
        Schema::table('processing_jobs', function (Blueprint $table) {
            $table->string('counting_method_version', 64)->nullable();
            $table->index(['status', 'updated_at'], 'processing_jobs_status_heartbeat_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('processing_jobs', function (Blueprint $table) {
            $table->dropIndex('processing_jobs_status_heartbeat_index');
            $table->dropColumn('counting_method_version');
        });
    }
};

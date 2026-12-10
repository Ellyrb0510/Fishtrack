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
        Schema::table('processing_jobs', function (Blueprint $table): void {
            $table->char('model_sha256', 64)->nullable();
            $table->unsignedBigInteger('frames_processed')->nullable();
            $table->unsignedBigInteger('source_frame_count')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('processing_jobs', function (Blueprint $table): void {
            $table->dropColumn(['model_sha256', 'frames_processed', 'source_frame_count']);
        });
    }
};

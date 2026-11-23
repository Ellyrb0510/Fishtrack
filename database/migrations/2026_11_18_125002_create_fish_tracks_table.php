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
        Schema::create('fish_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processing_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fish_species_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_track_id', 64);
            $table->string('class_label', 150);
            $table->unsignedBigInteger('first_frame');
            $table->unsignedBigInteger('last_frame');
            $table->unsignedBigInteger('detection_count')->default(0);
            $table->boolean('is_counted_as_unique')->default(true);
            $table->timestamps();

            $table->unique(['processing_job_id', 'external_track_id']);
            $table->index(['processing_job_id', 'fish_species_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fish_tracks');
    }
};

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
        Schema::create('fish_detections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processing_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fish_track_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fish_species_id')->nullable()->constrained()->nullOnDelete();
            $table->string('class_label', 150);
            $table->unsignedBigInteger('frame_number');
            $table->decimal('timestamp_seconds', 12, 3);
            $table->decimal('confidence', 6, 5);
            $table->json('bounding_box');
            $table->timestamps();

            $table->index(['processing_job_id', 'frame_number']);
            $table->index(['processing_job_id', 'fish_species_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fish_detections');
    }
};

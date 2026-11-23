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
        Schema::create('abundance_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processing_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fish_species_id')->nullable()->constrained()->nullOnDelete();
            $table->string('class_label', 150);
            $table->unsignedBigInteger('detection_count')->default(0);
            $table->unsignedBigInteger('estimated_unique_fish')->default(0);
            $table->boolean('is_unclassified')->default(false);
            $table->timestamps();

            $table->unique(['processing_job_id', 'class_label']);
            $table->index(['processing_job_id', 'fish_species_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('abundance_results');
    }
};

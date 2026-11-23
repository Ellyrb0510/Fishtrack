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
        Schema::create('biodiversity_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processing_job_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('observed_species_richness')->default(0);
            $table->unsignedBigInteger('classified_fish_count')->default(0);
            $table->decimal('shannon_index', 10, 6)->default(0);
            $table->decimal('species_evenness', 10, 6)->nullable();
            $table->boolean('excludes_unclassified')->default(true);
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biodiversity_results');
    }
};

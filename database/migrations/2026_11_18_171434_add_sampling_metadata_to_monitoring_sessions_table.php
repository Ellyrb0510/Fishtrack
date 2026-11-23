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
        Schema::table('monitoring_sessions', function (Blueprint $table) {
            $table->string('sampling_protocol', 80)->nullable();
            $table->unsignedInteger('sampling_effort_seconds')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitoring_sessions', function (Blueprint $table) {
            $table->dropColumn(['sampling_protocol', 'sampling_effort_seconds']);
        });
    }
};

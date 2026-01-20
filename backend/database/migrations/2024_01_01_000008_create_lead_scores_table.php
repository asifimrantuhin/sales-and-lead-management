<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->onDelete('cascade');
            $table->integer('total_score')->default(0);
            $table->integer('engagement_score')->default(0);
            $table->integer('behavioral_score')->default(0);
            $table->integer('demographic_score')->default(0);
            $table->enum('temperature', ['cold', 'warm', 'hot'])->default('cold');
            $table->text('scoring_details')->nullable(); // JSON with breakdown
            $table->timestamps();
            
            $table->index('lead_id');
            $table->index('temperature');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_scores');
    }
};

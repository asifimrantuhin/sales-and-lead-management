<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('type', ['email', 'call', 'meeting', 'note', 'message', 'other'])->default('note');
            $table->string('subject')->nullable();
            $table->text('description');
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->dateTime('communication_date');
            $table->integer('duration_minutes')->nullable(); // For calls/meetings
            $table->string('outcome')->nullable(); // For calls (interested, not_interested, callback_scheduled, etc.)
            $table->text('notes')->nullable();
            $table->boolean('follow_up_required')->default(false);
            $table->dateTime('follow_up_date')->nullable();
            $table->string('file_path')->nullable(); // For attachments
            $table->timestamps();
            
            $table->index('lead_id');
            $table->index('user_id');
            $table->index('type');
            $table->index('communication_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communications');
    }
};

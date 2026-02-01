<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('message');
            $table->enum('type', ['info', 'success', 'warning', 'error', 'reminder'])->default('info');
            $table->string('action_type')->nullable(); // lead, reminder, assignment, etc.
            $table->integer('action_id')->nullable(); // related record id
            $table->string('action_url')->nullable(); // redirect URL
            $table->boolean('read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->dateTime('scheduled_for')->nullable();
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('read');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

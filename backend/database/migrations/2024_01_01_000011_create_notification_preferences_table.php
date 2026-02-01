<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('email_reminders')->default(true);
            $table->boolean('in_app_notifications')->default(true);
            $table->boolean('lead_assigned')->default(true);
            $table->boolean('lead_activity')->default(true);
            $table->boolean('communication_logged')->default(true);
            $table->boolean('stage_changed')->default(true);
            $table->boolean('deal_closed')->default(true);
            $table->integer('quiet_hours_start')->nullable(); // 0-23
            $table->integer('quiet_hours_end')->nullable(); // 0-23
            $table->timestamps();
            
            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};

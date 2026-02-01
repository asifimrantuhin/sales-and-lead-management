<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('company')->constrained('companies')->onDelete('set null');
            $table->string('company_name')->nullable()->change(); // Make company optional since we now have company_id
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeignIdFor(\App\Models\Company::class);
            $table->dropColumn('company_id');
        });
    }
};

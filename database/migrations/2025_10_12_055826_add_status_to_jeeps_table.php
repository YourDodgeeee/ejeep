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
        Schema::table('jeeps', function (Blueprint $table) {
            $table->enum('status', ['active', 'stale', 'offline'])->default('active')->after('jeep_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jeeps', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};

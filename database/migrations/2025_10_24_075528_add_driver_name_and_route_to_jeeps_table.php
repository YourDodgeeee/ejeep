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
            if (!Schema::hasColumn('jeeps', 'driver_name')) {
                $table->string('driver_name')->nullable()->after('name');
            }
            
            if (!Schema::hasColumn('jeeps', 'route')) {
                $table->string('route')->nullable()->after('driver_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jeeps', function (Blueprint $table) {
            if (Schema::hasColumn('jeeps', 'route')) {
                $table->dropColumn('route');
            }
            
            if (Schema::hasColumn('jeeps', 'driver_name')) {
                $table->dropColumn('driver_name');
            }
        });
    }
};

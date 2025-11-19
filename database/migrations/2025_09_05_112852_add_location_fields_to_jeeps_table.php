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
            if (!Schema::hasColumn('jeeps', 'lat')) {
                $table->decimal('lat', 10, 7)->nullable()->after('build_number');
            }

            if (!Schema::hasColumn('jeeps', 'lng')) {
                $table->decimal('lng', 10, 7)->nullable()->after('lat');
            }

            if (!Schema::hasColumn('jeeps', 'headed')) {
                $table->decimal('headed', 6, 2)->nullable()->after('lng');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jeeps', function (Blueprint $table) {
            if (Schema::hasColumn('jeeps', 'headed')) {
                $table->dropColumn('headed');
            }

            if (Schema::hasColumn('jeeps', 'lng')) {
                $table->dropColumn('lng');
            }

            if (Schema::hasColumn('jeeps', 'lat')) {
                $table->dropColumn('lat');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('student_number')->nullable()->unique()->after('photo');
            $table->string('year_level')->nullable()->after('student_number');
            $table->string('course')->nullable()->after('year_level');
            $table->string('block')->nullable()->after('course');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['student_number', 'year_level', 'course', 'block']);
        });
    }
};

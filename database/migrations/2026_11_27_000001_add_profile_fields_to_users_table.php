<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ទំព័រចុះឈ្មោះ៖ ឈ្មោះអ្នកប្រើ (username), ថ្ងៃខែឆ្នាំកំណើត និងភេទ
 * បន្ថែមតែ column ថ្មី (nullable) — អ្នកប្រើចាស់មិនប៉ះពាល់
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
            $table->date('birth_date')->nullable()->after('phone');
            $table->string('gender', 10)->nullable()->after('birth_date');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'birth_date', 'gender']);
        });
    }
};

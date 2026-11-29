<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ការពន្យល់ចម្លើយ (ស្រេចចិត្ត) — បង្ហាញក្នុងទំព័រលទ្ធផល ដើម្បីឱ្យសិស្សយល់ថាហេតុអ្វីចម្លើយនោះត្រូវ
 * បន្ថែមតែ column ថ្មី (nullable) — សំណួរចាស់មិនប៉ះពាល់
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->text('explanation')->nullable()->after('correct_option');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropColumn('explanation');
        });
    }
};

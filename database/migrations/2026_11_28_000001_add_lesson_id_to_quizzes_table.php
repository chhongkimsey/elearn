<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quiz តាមមេរៀន៖ lesson_id = null → Quiz ចុងវគ្គ (ដូចមុន), lesson_id = X → Quiz របស់មេរៀន X
 * unique → មេរៀនមួយមាន Quiz តែមួយ; លុបមេរៀន → លុប Quiz របស់វាដែរ
 * បន្ថែមតែ column ថ្មី (nullable) — Quiz ចាស់មិនប៉ះពាល់
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreignId('lesson_id')->nullable()->after('course_id')
                ->unique()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropForeign(['lesson_id']);
            $table->dropUnique(['lesson_id']);
            $table->dropColumn('lesson_id');
        });
    }
};

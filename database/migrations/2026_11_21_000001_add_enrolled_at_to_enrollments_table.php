<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ជួសជុល migration ស្ទួន៖ 2026_11_07_152231_create_enrollments_table ត្រូវបានលុបចោល។
 * សម្រាប់ database ចាស់ដែលបាន run វារួចហើយ — បន្ថែម enrolled_at បើមិនទាន់មាន
 * ហើយលុប row របស់វាចេញពីតារាង migrations។
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('enrollments', 'enrolled_at')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->timestamp('enrolled_at')->useCurrent();
            });
        }

        DB::table('migrations')
            ->where('migration', '2026_11_07_152231_create_enrollments_table')
            ->delete();
    }

    public function down(): void
    {
        // មិនលុប enrolled_at វិញទេ — column នេះជាផ្នែកមួយនៃ create migration ឥឡូវ
    }
};

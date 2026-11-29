<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * កាលបរិច្ឆេទប្រឡង និងការការពារភាពស្មោះត្រង់ (មិនលុបទិន្នន័យចាស់)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->timestamp('available_from')->nullable()->after('passing_score');   // ថ្ងៃបើក
            $table->timestamp('available_until')->nullable()->after('available_from'); // ថ្ងៃផុតកំណត់
            $table->unsignedSmallInteger('time_limit_minutes')->nullable()->after('available_until');
            $table->unsignedTinyInteger('max_attempts')->nullable()->after('time_limit_minutes'); // null = មិនកំណត់
            $table->boolean('shuffle_questions')->default(false)->after('max_attempts');
            $table->boolean('shuffle_options')->default(false)->after('shuffle_questions');
            $table->string('show_answers', 20)->default('always')->after('shuffle_options'); // always | after_pass | never
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('passed');
            $table->timestamp('submitted_at')->nullable()->after('started_at'); // null = កំពុងធ្វើ
            $table->unsignedInteger('tab_switches')->default(0)->after('submitted_at'); // ចំនួនដងចាកចេញពី tab
        });

        // ការធ្វើតេស្តចាស់ៗ ត្រូវបានបញ្ជូនរួចហើយ
        DB::table('quiz_attempts')->whereNull('submitted_at')->update([
            'started_at' => DB::raw('created_at'),
            'submitted_at' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['started_at', 'submitted_at', 'tab_switches']);
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['available_from', 'available_until', 'time_limit_minutes', 'max_attempts', 'shuffle_questions', 'shuffle_options', 'show_answers']);
        });
    }
};

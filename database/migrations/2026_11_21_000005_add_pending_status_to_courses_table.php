<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * បន្ថែមស្ថានភាព "pending" (គ្រូស្នើសុំឱ្យ Admin ពិនិត្យ) — ទិន្នន័យចាស់មិនផ្លាស់ប្តូរ
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->enum('status', ['draft', 'pending', 'published'])->default('draft')->change();
        });
    }

    public function down(): void
    {
        // ប្តូរ pending ទៅ draft វិញ មុនដក value ចេញពី enum
        DB::table('courses')->where('status', 'pending')->update(['status' => 'draft']);

        Schema::table('courses', function (Blueprint $table) {
            $table->enum('status', ['draft', 'published'])->default('draft')->change();
        });
    }
};

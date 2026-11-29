<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('name');          // ឈ្មោះឯកសារដើម (e.g. cheatsheet.pdf)
            $table->string('file_path');     // ទីតាំង file ក្នុង storage
            $table->string('file_type')->nullable(); // Extension / MIME (e.g. pdf, zip)
            $table->unsignedBigInteger('file_size')->default(0); // ទំហំគិតជា Bytes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_attachments');
    }
};
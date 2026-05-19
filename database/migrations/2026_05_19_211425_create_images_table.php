<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->constrained('folders')->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('stored_filename', 64);
            $table->string('mime_type', 64);
            $table->unsignedBigInteger('byte_size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('thumbnail_status', 16)->default('pending');
            $table->timestamp('thumbnail_stored_at')->nullable();
            $table->timestamp('uploaded_at');
            $table->timestamps();

            $table->index(['folder_id', 'uploaded_at']);
            $table->index('thumbnail_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};

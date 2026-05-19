<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('image_list_id')->constrained('image_lists')->cascadeOnDelete();
            $table->foreignId('image_id')->constrained('images')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->unique(['image_list_id', 'image_id']);
            $table->index(['image_list_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_list_items');
    }
};

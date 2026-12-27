<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title')->unique();
            $table->string('type'); // anime, drama, manga, light_novel
            $table->string('genre');
            $table->string('aura')->default('High Energy'); // High Energy, Melancholy, Binge Mode
            $table->unsignedSmallInteger('release_year');
            $table->unsignedInteger('episodes_or_chapters')->default(1);
            $table->decimal('rating', 3, 1)->default(8.0);
            $table->text('synopsis')->nullable();
            $table->string('cover_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};

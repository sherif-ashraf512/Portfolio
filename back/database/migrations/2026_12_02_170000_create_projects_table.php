<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');

            // Translatable fields (summary, challenge, solution) are JSON objects shaped {"ar": "...", "en": "..."}
            // restrict: a kind that still has projects can't be deleted
            $table->foreignId('kind_id')->constrained('kinds')->restrictOnDelete();
            $table->json('summary');
            $table->json('challenge')->nullable();
            $table->json('solution')->nullable();

            $table->json('stack');
            $table->string('client')->nullable();
            $table->string('role')->nullable();
            $table->string('timeline')->nullable();
            $table->string('url')->nullable();
            $table->string('image')->nullable();

            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            // the public list: published, in order
            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};

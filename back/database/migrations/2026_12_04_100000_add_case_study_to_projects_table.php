<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // [{actor: {ar, en}, items: {ar: [], en: []}}]
            $table->json('use_cases')->nullable()->after('solution');
            // [{title: {ar, en}, code: ?string (Mermaid), image: ?path, width, height}]
            $table->json('diagrams')->nullable()->after('use_cases');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['use_cases', 'diagrams']);
        });
    }
};

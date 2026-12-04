<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** role and timeline become {"ar": "...", "en": "..."}; what was typed before is kept in both languages. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->text('role')->nullable()->change();
            $table->text('timeline')->nullable()->change();
        });

        $this->rewrite(fn (string $old) => json_encode(['ar' => $old, 'en' => $old], JSON_UNESCAPED_UNICODE));
    }

    public function down(): void
    {
        $this->rewrite(function (string $old) {
            $value = json_decode($old, true);

            return mb_substr((string) ($value['en'] ?? $value['ar'] ?? ''), 0, 255) ?: null;
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('role')->nullable()->change();
            $table->string('timeline')->nullable()->change();
        });
    }

    private function rewrite(Closure $convert): void
    {
        foreach (DB::table('projects')->get(['id', 'role', 'timeline']) as $row) {
            $changes = [];
            foreach (['role', 'timeline'] as $column) {
                if ($row->$column !== null && $row->$column !== '') {
                    $changes[$column] = $convert($row->$column);
                }
            }
            if ($changes) {
                DB::table('projects')->where('id', $row->id)->update($changes);
            }
        }
    }
};

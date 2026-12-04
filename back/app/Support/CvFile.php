<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The owner's CV: one PDF on the private disk, handed out only through GET /api/v1/cv.
 * Its details live in the "cv" settings row.
 */
class CvFile
{
    private const KEY = 'cv';

    private const DISK = 'local';

    /** @return array{path: string, name: string, size: int, updated_at: string}|null */
    public function current(): ?array
    {
        $cv = Setting::query()->find(self::KEY)?->value;

        return $cv && Storage::disk(self::DISK)->exists($cv['path']) ? $cv : null;
    }

    /** What any visitor may know. @return array{size: int, updated_at: string}|null */
    public function publicInfo(): ?array
    {
        $cv = $this->current();

        return $cv ? ['size' => $cv['size'], 'updated_at' => $cv['updated_at']] : null;
    }

    /** @return array{name: string, size: int, updated_at: string}|null */
    public function ownerInfo(): ?array
    {
        $cv = $this->current();

        return $cv ? ['name' => $cv['name'], 'size' => $cv['size'], 'updated_at' => $cv['updated_at']] : null;
    }

    /** Saves the new file first, then drops the old one, so a failed upload never leaves the site without a CV. */
    public function replace(UploadedFile $file): void
    {
        $old = Setting::query()->find(self::KEY)?->value;
        $path = $file->storeAs('cv', 'cv-'.Str::uuid().'.pdf', self::DISK);
        abort_if($path === false, 500, 'Could not save the file.');

        Setting::query()->updateOrCreate(['key' => self::KEY], ['value' => [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'size' => (int) $file->getSize(),
            'updated_at' => now()->toIso8601String(),
        ]]);

        if ($old) {
            Storage::disk(self::DISK)->delete($old['path']);
        }
    }

    public function delete(): void
    {
        $old = Setting::query()->find(self::KEY);
        if ($old) {
            Storage::disk(self::DISK)->delete($old->value['path']);
            $old->delete();
        }
    }

    public function absolutePath(string $path): string
    {
        return Storage::disk(self::DISK)->path($path);
    }

    public function downloadName(): string
    {
        return Str::of((string) config('portfolio.brand'))->ascii()->replaceMatches('/[^A-Za-z0-9]+/', '-')->trim('-').'-CV.pdf';
    }
}

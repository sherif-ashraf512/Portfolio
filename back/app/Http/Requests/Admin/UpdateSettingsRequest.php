<?php

namespace App\Http\Requests\Admin;

use App\Enums\SocialPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // access is enforced by the auth:sanctum route group
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'email:rfc', 'max:190'],
            // "+20 10 1234 5678" is fine; the frontend strips it to digits for wa.me
            'whatsapp' => ['nullable', 'string', 'max:32', 'regex:/^\+?[\d\s().-]{7,32}$/'],
            'socials' => ['sometimes', 'array', 'max:12'],
            'socials.*.platform' => ['required', Rule::enum(SocialPlatform::class), 'distinct'],
            'socials.*.url' => ['required', 'url:http,https', 'max:255'],
        ];
    }

    /** Keep only the two known keys of every link. */
    protected function passedValidation(): void
    {
        if (is_array($this->input('socials'))) {
            $this->merge(['socials' => collect($this->input('socials'))
                ->map(fn ($s) => ['platform' => $s['platform'], 'url' => $s['url']])
                ->values()->all()]);
        }
    }
}

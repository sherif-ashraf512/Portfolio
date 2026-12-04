<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared rules for creating and updating a project.
 * Create: the core fields are required. Update: every field is optional ("sometimes").
 *
 * Translatable fields are objects: summary[ar], summary[en] ...
 * Use 1/0 for booleans when sending multipart/form-data (file upload).
 */
abstract class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // access is enforced by the auth:sanctum route group
    }

    /** "required" when creating, "sometimes" when updating. */
    abstract protected function presence(): string;

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        $p = $this->presence();

        return [
            'title' => [$p, 'string', 'max:150'],

            // picked from the owner's list of kinds (managed in the dashboard)
            'kind_id' => [$p, 'integer', Rule::exists('kinds', 'id')],

            'summary' => [$p, 'array'],
            'summary.ar' => ['required_with:summary', 'string', 'max:600'],
            'summary.en' => ['required_with:summary', 'string', 'max:600'],

            'challenge' => ['nullable', 'array'],
            'challenge.ar' => ['nullable', 'string', 'max:3000'],
            'challenge.en' => ['nullable', 'string', 'max:3000'],
            'solution' => ['nullable', 'array'],
            'solution.ar' => ['nullable', 'string', 'max:3000'],
            'solution.en' => ['nullable', 'string', 'max:3000'],

            // case study; the two lists arrive as JSON strings inside multipart (see prepareForValidation)
            'use_cases' => ['sometimes', 'array', 'max:12'],
            'use_cases.*.actor.ar' => ['required', 'string', 'max:80'],
            'use_cases.*.actor.en' => ['required', 'string', 'max:80'],
            'use_cases.*.items.ar' => ['required', 'array', 'max:20'],
            'use_cases.*.items.en' => ['required', 'array', 'max:20'],
            'use_cases.*.items.ar.*' => ['required', 'string', 'max:300'],
            'use_cases.*.items.en.*' => ['required', 'string', 'max:300'],

            'diagrams' => ['sometimes', 'array', 'max:8'],
            'diagrams.*.title.ar' => ['required', 'string', 'max:120'],
            'diagrams.*.title.en' => ['required', 'string', 'max:120'],
            'diagrams.*.code' => ['nullable', 'string', 'max:6000', 'required_without_all:diagrams.*.image,diagrams.*.upload'],
            'diagrams.*.image' => ['nullable', 'string', 'max:200'], // an existing picture to keep
            'diagrams.*.upload' => ['nullable', 'string', 'max:20'], // its key in diagram_images
            'diagram_images' => ['sometimes', 'array', 'max:8'],
            'diagram_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],

            'stack' => [$p, 'array', 'min:1', 'max:20'],
            'stack.*' => ['string', 'max:40'],

            'client' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', 'array'],
            'role.ar' => ['nullable', 'string', 'max:120'],
            'role.en' => ['nullable', 'string', 'max:120'],
            'timeline' => ['nullable', 'array'],
            'timeline.ar' => ['nullable', 'string', 'max:120'],
            'timeline.en' => ['nullable', 'string', 'max:120'],
            'url' => ['nullable', 'url:http,https', 'max:255'],

            // converted to WebP on save; the dimension cap protects memory while decoding
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=6000,max_height=6000'],
            'remove_image' => ['sometimes', 'boolean'],

            'is_featured' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /** Accept "Laravel, Vue" as well as ["Laravel", "Vue"] for the stack. */
    protected function prepareForValidation(): void
    {
        foreach (['use_cases', 'diagrams'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => json_decode($this->input($field), true) ?? $this->input($field)]);
            }
        }

        // both languages left empty means "no such section"
        foreach (['challenge', 'solution', 'role', 'timeline'] as $field) {
            $value = $this->input($field);
            if (is_array($value) && ! array_filter($value, fn ($v) => trim((string) $v) !== '')) {
                $this->merge([$field => null]);
            }
        }

        if (is_string($this->input('stack'))) {
            $this->merge([
                'stack' => array_values(array_filter(array_map('trim', explode(',', $this->input('stack'))))),
            ]);
        }
    }
}

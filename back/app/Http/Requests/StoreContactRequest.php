<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public endpoint, protected by the "contact" rate limiter
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            // loose on purpose: "+20 10 1234 5678", "(010) 1234-5678" ...
            'whatsapp' => ['required', 'string', 'max:32', 'regex:/^(?=(?:\D*\d){8})\+?[\d\s().-]{7,32}$/'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            // honeypot: real visitors never see or fill this field
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'email', 'whatsapp', 'message'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => trim($this->input($key))]);
            }
        }
    }
}

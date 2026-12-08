<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $color = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'primary_color' => $color,
            'secondary_color' => $color,
            'typography' => ['nullable', 'string', 'max:2000'],
            'guidelines' => ['nullable', 'string', 'max:10000'],
            'default_hashtags' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            // SVG is excluded on purpose: it can carry scripts.
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}

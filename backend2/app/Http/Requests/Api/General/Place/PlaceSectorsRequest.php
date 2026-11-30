<?php

namespace App\Http\Requests\Api\General\Place;

use Illuminate\Foundation\Http\FormRequest;

class PlaceSectorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            /** slug التصنيف الفرعي */
            'subcategory' => ['nullable', 'string'],
            /** slug التصنيف الرئيسي */
            'category' => ['nullable', 'string'],
        ];
    }

    public function subcategory(): string
    {
        return trim((string) $this->query('subcategory', ''));
    }

    public function category(): string
    {
        return trim((string) $this->query('category', ''));
    }
}

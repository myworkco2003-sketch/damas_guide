<?php

namespace App\Http\Requests\Api\Admin\Place;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class IndexPlaceRequest extends FormRequest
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
            /** فلترة حسب التصنيف الرئيسي */
            'category_id' => ['nullable', 'integer', 'min:1'],
            /** فلترة حسب التصنيف الفرعي */
            'subcategory_id' => ['nullable', 'integer', 'min:1'],
            /** فلترة حسب الحي */
            'admin_area_id' => ['nullable', 'integer', 'min:1'],
            /** true أو false */
            'is_visible' => ['nullable', 'in:true,false'],
            /** true أو false */
            'is_verified' => ['nullable', 'in:true,false'],
            /** بحث بالاسم العربي أو الإنجليزي */
            'search' => ['nullable', 'string', 'max:255'],
            /**
             * حدود الخريطة: west,south,east,north
             *
             * @example 36.25,33.48,36.35,33.54
             */
            'bbox' => ['nullable', 'string'],
            /** حجم الصفحة (الافتراضي 25، الأقصى 100) */
            'page_size' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->filled('bbox') && $this->bbox() === null) {
                $validator->errors()->add('bbox', 'حدود غير صالحة');
            }
        });
    }

    /**
     * الفلاتر جاهزة لـ Place::filteredBy()
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $data = $this->validated();

        foreach (['is_visible', 'is_verified'] as $flag) {
            if (isset($data[$flag])) {
                $data[$flag] = $data[$flag] === 'true';
            }
        }

        if (! empty($data['bbox'])) {
            $data['bbox'] = $this->bbox();
        } else {
            unset($data['bbox']);
        }

        unset($data['page_size']);

        return $data;
    }

    public function perPage(): int
    {
        return min((int) ($this->validated('page_size') ?? 25), 100);
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}|null [west, south, east, north]
     */
    protected function bbox(): ?array
    {
        $parts = explode(',', (string) $this->input('bbox'));

        if (count($parts) !== 4) {
            return null;
        }

        foreach ($parts as $part) {
            if (! is_numeric($part) || ! is_finite((float) $part)) {
                return null;
            }
        }

        [$west, $south, $east, $north] = array_map('floatval', $parts);

        if (! ($west >= -180 && $west <= $east && $east <= 180 && $south >= -90 && $south <= $north && $north <= 90)) {
            return null;
        }

        return [$west, $south, $east, $north];
    }
}

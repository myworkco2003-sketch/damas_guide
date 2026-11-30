<?php

namespace App\Http\Requests\Api\General\Place;

use App\Http\Requests\Api\Admin\Place\IndexPlaceRequest;

/** views.list_places_geojson: يرث فلاتر الإدارة بدون is_visible */
class ListPlaceGeojsonRequest extends IndexPlaceRequest
{
    /** limit غير صالح بينتجاهل ويرجع للافتراضي 1500 */
    protected function prepareForValidation(): void
    {
        $limit = filter_var($this->query('limit'), FILTER_VALIDATE_INT);

        $this->merge(['limit' => $limit === false ? 1500 : max(1, min($limit, 5000))]);
    }

    public function rules(): array
    {
        $rules = parent::rules();

        // Django بيتجاهل is_visible و page_size بالـ endpoint العام
        unset($rules['is_visible'], $rules['page_size']);

        return $rules + [
            /** slugs التصنيفات الرئيسية مفصولة بفواصل */
            'categories' => ['nullable', 'string'],
            /** slugs التصنيفات الفرعية مفصولة بفواصل */
            'subcategories' => ['nullable', 'string'],
            /** 1 لتضمين المعالم الثابتة (الافتراضي 0) */
            'include_permanent' => ['nullable', 'string'],
            /** الحد الأقصى للنقاط (1 - 5000) */
            'limit' => ['integer'],
        ];
    }

    public function filters(): array
    {
        $filters = parent::filters();
        unset($filters['is_visible'], $filters['categories'], $filters['subcategories'], $filters['include_permanent'], $filters['limit']);

        return $filters;
    }

    /** @return list<string> */
    public function categorySlugs(): array
    {
        return $this->slugs('categories');
    }

    /** @return list<string> */
    public function subcategorySlugs(): array
    {
        return $this->slugs('subcategories');
    }

    public function includePermanent(): bool
    {
        return $this->query('include_permanent', '0') === '1';
    }

    public function limit(): int
    {
        return (int) $this->validated('limit');
    }

    /** @return list<string> */
    private function slugs(string $key): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', (string) $this->query($key))),
            fn (string $slug) => $slug !== ''
        ));
    }
}
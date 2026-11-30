<?php

namespace App\Services\General;

use App\Models\Place;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PlaceService
{
    /** معرفات معالم الاستدلال الثابتة المعروضة مسبقاً بطبقة خاصة على الخريطة */
    public const PERMANENT_LANDMARK_IDS = [
        14729, 14730, 13059, 10340, 13080, 14731, 14732, 13175, 14733, 14734,
        14735, 13023, 14736, 14512, 14737, 14738, 14739, 14740, 14741, 10809,
        11208, 14742, 14743, 13014, 13100, 13085, 14744, 13083, 14745, 13069,
        13096, 13239, 13060, 14746, 13178, 13193, 14747, 13077, 13082, 13234,
        13214, 14748,
    ];

    /** تصنيفات ما إلها قطاع (عام/خاص) */
    private const CATEGORIES_WITHOUT_SECTORS = [
        'public-facilities', 'communications', 'economy', 'religious',
        'culture', 'tourism', 'damascus-governorate', 'government',
    ];

    /**
     * نقاط الأماكن الظاهرة للخريطة (views.list_places_geojson).
     *
     * @param  array<string, mixed>  $filters  من ListPlaceGeojsonRequest::filters()
     * @param  list<string>  $categorySlugs
     * @param  list<string>  $subcategorySlugs
     * @return Collection<int, Place>
     */
    public function geojson(
        array $filters,
        array $categorySlugs,
        array $subcategorySlugs,
        bool $includePermanent,
        int $limit,
    ): Collection {
        return Place::query()
            ->visible()
            ->with(['subCategory.category', 'adminArea', 'communicationInfo'])
            ->when(! $includePermanent, fn (Builder $q) => $q->whereNotIn('id', self::PERMANENT_LANDMARK_IDS))
            ->when($categorySlugs !== [], fn (Builder $q) => $q->whereHas(
                'subCategory.category',
                fn (Builder $c) => $c->whereIn('slug', $categorySlugs)
            ))
            ->when($subcategorySlugs !== [], fn (Builder $q) => $q->whereHas(
                'subCategory',
                fn (Builder $s) => $s->whereIn('slug', $subcategorySlugs)
            ))
            ->filteredBy($filters)
            ->orderBy('title_ar')
            ->limit($limit)
            ->get();
    }

    /**
     * بطاقة المنشأة (views.get_place_detail). المكان غير الظاهر = 404.
     */
    public function visibleDetail(int $id): Place
    {
        return Place::query()
            ->visible()
            ->with(['subCategory.category', 'adminArea.parent', 'communicationInfo', 'media'])
            ->findOrFail($id);
    }

    /**
     * القطاعات الموجودة فعلياً ضمن تصنيف فرعي (views.list_place_sectors).
     *
     * TODO: Django كان يرجّع [] إذا التصنيف الفرعي إله أبناء (SubCategory.parent).
     *       جدول subcategories بالـ Laravel ما فيه parent_id، فتم حذف هالشرط.
     *
     * @return list<string>
     */
    public function sectors(string $category, string $subcategory): array
    {
        if ($subcategory === '') {
            return [];
        }

        $hasNoSectors = (in_array($category, self::CATEGORIES_WITHOUT_SECTORS, true)
                && ! ($category === 'economy' && $subcategory === 'banks'))
            || ($category === 'healthcare' && in_array($subcategory, ['blood-banks', 'pharmacies'], true));

        if ($hasNoSectors) {
            return [];
        }

        return Place::query()
            ->visible()
            ->whereHas('subCategory', fn (Builder $s) => $s
                ->where('slug', $subcategory)
                ->when($category !== '', fn (Builder $q) => $q->whereHas(
                    'category',
                    fn (Builder $c) => $c->where('slug', $category)
                )))
            ->distinct()
            ->pluck('sector')
            ->filter()
            ->values()
            ->all();
    }
}

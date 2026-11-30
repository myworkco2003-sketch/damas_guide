<?php

namespace App\Models;

use App\Support\SearchIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Place extends Model
{
    use HasFactory;

    protected $table = 'places';

    protected $fillable = [
        'title_ar',
        'title_en',
        'description',
        'sub_category_id',
        'admin_area_id',
        'sector',
        'latitude',
        'longitude',
        'location_text',
        'opening_hours',
        'is_verified',
        'is_visible',
        'search_text',
    ];

    protected $attributes = [
        'title_en' => '',
        'description' => '',
        'sector' => 'Public',
        'location_text' => '',
        'opening_hours' => '{}',
        'is_verified' => true,
        'is_visible' => true,
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'opening_hours' => 'array',
        'is_verified' => 'boolean',
        'is_visible' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Place $place) {
            $adminName = $place->admin_area_id
                ? AdminArea::whereKey($place->admin_area_id)->value('name_ar')
                : '';

            $subcategoryName = $place->sub_category_id
                ? SubCategory::whereKey($place->sub_category_id)->value('name_ar')
                : '';

            $place->search_text = SearchIndex::build(
                $place->title_ar,
                $place->title_en,
                $adminName,
                $subcategoryName,
                $place->location_text
            );
        });
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class, 'sub_category_id');
    }

    public function adminArea(): BelongsTo
    {
        return $this->belongsTo(AdminArea::class, 'admin_area_id');
    }

    public function communicationInfo(): HasMany
    {
        return $this->hasMany(CommunicationInfo::class, 'place_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(PlaceMedia::class, 'place_id');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }

    /**
     * نفس فلاتر Django (management_api.filtered_places).
     *
     * المفاتيح المدعومة: category_id, subcategory_id, admin_area_id,
     * is_visible (bool), is_verified (bool), search, bbox [west, south, east, north]
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilteredBy(Builder $query, array $filters): void
    {
        $query
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->whereHas(
                'subCategory',
                fn (Builder $sub) => $sub->where('category_id', $id)
            ))
            ->when($filters['subcategory_id'] ?? null, fn (Builder $q, $id) => $q->where('sub_category_id', $id))
            ->when($filters['admin_area_id'] ?? null, fn (Builder $q, $id) => $q->where('admin_area_id', $id));

        foreach (['is_visible', 'is_verified'] as $flag) {
            if (isset($filters[$flag])) {
                $query->where($flag, (bool) $filters[$flag]);
            }
        }

        if (! empty($filters['search'])) {
            // icontains: LOWER(..) LIKE يشتغل على pgsql و sqlite
            $term = '%'.addcslashes(mb_strtolower(trim($filters['search'])), '%_\\').'%';

            $query->where(fn (Builder $q) => $q
                ->whereRaw("LOWER(title_ar) LIKE ? ESCAPE '\\'", [$term])
                ->orWhereRaw("LOWER(title_en) LIKE ? ESCAPE '\\'", [$term]));
        }

        if (! empty($filters['bbox'])) {
            [$west, $south, $east, $north] = $filters['bbox'];

            $query->whereBetween('longitude', [$west, $east])
                ->whereBetween('latitude', [$south, $north]);
        }
    }

    public function getCategoryAttribute(): ?Category
    {
        return $this->subCategory?->category;
    }
}

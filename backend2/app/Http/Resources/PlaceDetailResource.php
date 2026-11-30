<?php

namespace App\Http\Resources;

use App\Models\Place;
use App\Support\Contacts;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * بطاقة المنشأة (Market Card) للواجهة العامة.
 *
 * @mixin Place
 */
class PlaceDetailResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sub = $this->subCategory;
        $category = $sub?->category;
        $neighborhood = $this->adminArea?->name_ar ?? '';
        $municipality = $this->adminArea?->parent?->name_ar ?? '';

        return [
            'id' => $this->id,
            'title' => $this->title_ar,
            'title_en' => $this->title_en,
            'description' => $this->description,
            'sector' => mb_strtolower($this->sector),
            'sector_label' => Contacts::sectorLabel($this->sector),
            'category' => [
                'id' => $category?->id,
                'name_ar' => $category?->name_ar ?? '',
                'slug' => $category?->slug ?? '',
                'icon' => $category?->icon ?? 'map-pin',
                'color' => '#064239',
            ],
            'sub_category' => [
                'name_ar' => $sub?->name_ar ?? '',
                'icon' => $sub?->effective_icon ?? 'map-pin',
                'color' => $sub?->effective_color ?? '#064239',
            ],
            'location' => [
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'address_text' => $this->location_text ?: "دمشق - {$neighborhood}",
                'neighborhood' => $neighborhood,
                'municipality' => $municipality,
            ],
            'contact' => Contacts::serialize($this->resource),
            'communication_info' => $this->communicationInfo
                ->map(fn ($c) => ['type' => $c->type, 'value' => $c->value])
                ->values(),
            'is_verified' => $this->is_verified,
            'media' => $this->media
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'url' => $m->file_url,
                    'type' => $m->media_type,
                    'caption' => $m->caption,
                    'is_cover' => $m->is_cover,
                ])
                ->values(),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\Place;
use App\Support\Contacts;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Feature واحدة (نقطة) لطبقات الخريطة العامة.
 *
 * @mixin Place
 */
class PlaceFeatureResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sub = $this->subCategory;
        $category = $sub?->category;
        $contact = Contacts::serialize($this->resource);

        return [
            'type' => 'Feature',
            'id' => $this->id,
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [$this->longitude, $this->latitude],
            ],
            'properties' => [
                'id' => $this->id,
                'title' => $this->title_ar,
                'title_en' => $this->title_en,
                'category_slug' => $category?->slug ?? '',
                'category_name' => $category?->name_ar ?? '',
                'category_icon' => $category?->icon ?? 'map-pin',
                'category_color' => '#064239',
                'sub_category_slug' => $sub?->slug ?? '',
                'sub_category_name' => $sub?->name_ar ?? '',
                'sub_category_icon' => $sub?->effective_icon ?? 'map-pin',
                'sub_category_color' => $sub?->effective_color ?? '#064239',
                'sector' => mb_strtolower($this->sector),
                'sector_label' => Contacts::sectorLabel($this->sector),
                'admin_area_name' => $this->adminArea?->name_ar ?? '',
                'phone' => $contact['phone'],
                'mobile' => $contact['mobile'],
                'short_number' => $contact['short_number'],
                'whatsapp' => $contact['whatsapp'],
                'is_verified' => $this->is_verified,
            ],
        ];
    }
}

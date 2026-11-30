<?php

namespace App\Http\Resources;

use App\Models\Place;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Place */
class PlaceResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title_ar' => $this->title_ar,
            'title_en' => $this->title_en,
            'description' => $this->description,
            'sector' => $this->sector,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'location_text' => $this->location_text,
            'opening_hours' => empty($this->opening_hours) ? (object) [] : $this->opening_hours,
            'is_visible' => $this->is_visible,
            'is_verified' => $this->is_verified,
            'sub_category_id' => $this->sub_category_id,
            'admin_area_id' => $this->admin_area_id,
            'category_id' => $this->subCategory?->category_id,
            'category_name' => $this->subCategory?->category?->name_ar,
            'sub_category_name' => $this->subCategory?->name_ar,
            'admin_area_name' => $this->adminArea?->name_ar,
            'communication_info' => $this->communicationInfo
                ->map(fn ($c) => ['type' => $c->type, 'value' => $c->value])
                ->values(),
            'media' => $this->media
                ->map(fn ($m) => [
                    'file_url' => $m->file_url,
                    'media_type' => $m->media_type,
                    'caption' => $m->caption,
                    'is_cover' => $m->is_cover,
                ])
                ->values(),
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }
}
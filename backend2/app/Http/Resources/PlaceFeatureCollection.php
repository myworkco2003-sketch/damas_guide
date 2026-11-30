<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * FeatureCollection بصيغة GeoJSON لنقاط الأماكن.
 */
class PlaceFeatureCollection extends ResourceCollection
{
    public static $wrap = null;

    public $collects = PlaceFeatureResource::class;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'type' => 'FeatureCollection',
            'count' => $this->collection->count(),
            'features' => $this->collection,
        ];
    }
}

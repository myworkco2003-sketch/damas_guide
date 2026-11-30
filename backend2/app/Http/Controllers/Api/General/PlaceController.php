<?php

namespace App\Http\Controllers\Api\General;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\General\Place\ListPlaceGeojsonRequest;
use App\Http\Requests\Api\General\Place\PlaceSectorsRequest;
use App\Http\Resources\PlaceDetailResource;
use App\Http\Resources\PlaceFeatureCollection;
use App\Services\General\PlaceService;
use App\Support\Contacts;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

#[Group('Places', description: 'الأماكن ونقاط الاهتمام (الواجهة العامة)')]
class PlaceController extends Controller
{
    public function __construct(private readonly PlaceService $service) {}

    /**
     * نقاط الأماكن للخريطة
     *
     * FeatureCollection بصيغة GeoJSON للأماكن الظاهرة فقط. (views.list_places_geojson)
     */
    public function index(ListPlaceGeojsonRequest $request): PlaceFeatureCollection
    {
        return new PlaceFeatureCollection($this->service->geojson(
            $request->filters(),
            $request->categorySlugs(),
            $request->subcategorySlugs(),
            $request->includePermanent(),
            $request->limit(),
        ));
    }

    /**
     * بطاقة المنشأة
     *
     * التفاصيل الكاملة لمكان ظاهر. (views.get_place_detail)
     */
    #[Response(404, 'المكان غير موجود أو غير ظاهر', type: 'array{message: string}')]
    public function show(int $place): PlaceDetailResource
    {
        try {
            return new PlaceDetailResource($this->service->visibleDetail($place));
        } catch (ModelNotFoundException) {
            abort(404, 'المكان غير موجود');
        }
    }

    /**
     * قطاعات تصنيف فرعي
     *
     * القطاعات (عام/خاص/مشترك) الموجودة فعلياً. (views.list_place_sectors)
     */
    public function sectors(PlaceSectorsRequest $request): JsonResponse
    {
        $results = array_map(
            fn (string $sector) => [
                'slug' => mb_strtolower($sector),
                'label' => Contacts::sectorLabel($sector),
            ],
            $this->service->sectors($request->category(), $request->subcategory())
        );

        return response()->json(['results' => $results]);
    }
}

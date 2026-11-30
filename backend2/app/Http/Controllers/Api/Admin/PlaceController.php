<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\Place\IndexPlaceRequest;
use App\Http\Requests\Api\Admin\Place\StorePlaceRequest;
use App\Http\Requests\Api\Admin\Place\UpdatePlaceRequest;
use App\Http\Resources\PlaceResource;
use App\Models\Place;
use App\Services\Admin\PlaceService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

#[Group('Admin Places', description: 'إدارة الأماكن ونقاط الاهتمام (لوحة التحكم)')]
class PlaceController extends Controller
{
    public function __construct(private readonly PlaceService $service) {}

    /**
     * قائمة الأماكن
     *
     * نفس ترقيم DRF: count / next / previous / results. (management_api.PlaceList)
     */
    public function index(IndexPlaceRequest $request): JsonResponse
    {
        $page = $this->service->paginate($request->filters(), $request->perPage());

        return response()->json([
            'count' => $page->total(),
            'next' => $page->nextPageUrl(),
            'previous' => $page->previousPageUrl(),
            'results' => PlaceResource::collection($page->items())->resolve(),
        ]);
    }

    /** إضافة مكان مع معلومات التواصل والوسائط */
    public function store(StorePlaceRequest $request): JsonResponse
    {
        $place = $this->service->create($request->validated());

        return (new PlaceResource($place))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /** تفاصيل مكان */
    public function show(Place $place): PlaceResource
    {
        return new PlaceResource($this->service->find($place));
    }

    /**
     * تعديل مكان
     *
     * إذا انبعتت communication_info أو media بتستبدل القديمة بالكامل.
     */
    public function update(UpdatePlaceRequest $request, Place $place): PlaceResource
    {
        return new PlaceResource($this->service->update($place, $request->validated()));
    }

    /** حذف مكان */
    public function destroy(Place $place): Response
    {
        $this->service->delete($place);

        return response()->noContent();
    }

    /** قوائم الفورم + csrf_token (management_api.metadata) */
    public function metadata(): JsonResponse
    {
        return response()->json([
            'csrf_token' => csrf_token(),
            ...$this->service->metadata(),
        ]);
    }

    /** نقاط الخريطة: bbox مطلوب، أقصى 5000 و truncated إذا في أكثر (management_api.map_places) */
    public function map(IndexPlaceRequest $request): JsonResponse
    {
        if (! $request->filled('bbox')) {
            return response()->json(['bbox' => ['حدود الخريطة مطلوبة']], 400);
        }

        [$places, $truncated] = $this->service->forMap($request->filters());

        return response()->json([
            'type' => 'FeatureCollection',
            'truncated' => $truncated,
            'features' => $places->map(fn (Place $p) => [
                'type' => 'Feature',
                'id' => $p->id,
                'geometry' => ['type' => 'Point', 'coordinates' => [$p->longitude, $p->latitude]],
                'properties' => [
                    'id' => $p->id,
                    'title' => $p->title_ar,
                    'color' => $p->subCategory?->effective_color ?? '#064239',
                ],
            ])->values(),
        ]);
    }
}
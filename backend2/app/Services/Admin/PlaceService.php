<?php

namespace App\Services\Admin;

use App\Models\AdminArea;
use App\Models\Category;
use App\Models\Place;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PlaceService
{
    /** حقول إلها قيمة افتراضية وما بتقبل null بالجدول */
    private const DEFAULTS = [
        'title_en' => '',
        'description' => '',
        'location_text' => '',
        'sector' => 'Public',
        'opening_hours' => [],
    ];

    private const WITH = ['subCategory.category', 'adminArea', 'communicationInfo', 'media'];

    /** مرتبة بالـ id مثل PlaceList بـ Django */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Place::query()
            ->with(self::WITH)
            ->filteredBy($filters)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array{0: Collection<int, Place>, 1: bool} [places, truncated] */
    public function forMap(array $filters, int $limit = 5000): array
    {
        $rows = Place::query()
            ->with('subCategory.category')
            ->filteredBy($filters)
            ->orderBy('id')
            ->limit($limit + 1)
            ->get();

        return [$rows->take($limit), $rows->count() > $limit];
    }

    public function find(Place $place): Place
    {
        return $place->load(self::WITH);
    }

    public function create(array $data): Place
    {
        return DB::transaction(function () use ($data) {
            [$attributes, $contacts, $media] = $this->split($data);

            // Django: is_verified الافتراضي false من لوحة التحكم
            $attributes['is_verified'] ??= false;

            $place = Place::create($this->withDefaults($attributes));

            $this->syncChildren($place, $contacts, $media);

            return $this->find($place);
        });
    }

    public function update(Place $place, array $data): Place
    {
        return DB::transaction(function () use ($place, $data) {
            [$attributes, $contacts, $media] = $this->split($data);

            $place->update($this->withDefaults($attributes));

            $this->syncChildren($place, $contacts, $media);

            return $this->find($place->refresh());
        });
    }

    public function delete(Place $place): void
    {
        // communication_info و place_media عليهم cascadeOnDelete
        $place->delete();
    }

    /** @return array<string, mixed> */
    public function metadata(): array
    {
        return [
            'categories' => Category::query()
                ->with('subcategories:id,category_id,name_ar')
                ->orderBy('sort_order')->orderBy('id')
                ->get()
                ->map(fn (Category $c) => [
                    'id' => $c->id,
                    'name_ar' => $c->name_ar,
                    'subcategories' => $c->subcategories
                        ->map(fn ($s) => ['id' => $s->id, 'name_ar' => $s->name_ar])
                        ->values(),
                ])
                ->values(),

            'admin_areas' => AdminArea::query()->orderBy('level')->orderBy('id')->get(['id', 'name_ar']),

            'sectors' => collect(['Public', 'private', 'joint'])
                ->merge(Place::query()->distinct()->pluck('sector'))
                ->unique()
                ->sort()
                ->values(),

            'contact_types' => [
                ['phone', 'هاتف'],
                ['mobile', 'موبايل'],
                ['whatsapp', 'واتساب'],
                ['email', 'بريد إلكتروني'],
                ['website', 'موقع إلكتروني'],
                ['facebook', 'فيسبوك'],
                ['instagram', 'إنستغرام'],
                ['telegram', 'تيليغرام'],
            ],
        ];
    }

    /** @return array{0: array<string, mixed>, 1: ?array, 2: ?array} */
    private function split(array $data): array
    {
        $contacts = array_key_exists('communication_info', $data)
            ? array_map(fn (array $row) => [
                'type' => $row['type'],
                'value' => trim($row['value']),
            ], $data['communication_info'])
            : null;

        $media = array_key_exists('media', $data)
            ? array_map(fn (array $row) => [
                'file_url' => $row['file_url'],
                'media_type' => $row['media_type'],
                'caption' => $row['caption'] ?? '',
                'is_cover' => (bool) ($row['is_cover'] ?? false),
            ], $data['media'])
            : null;

        unset($data['communication_info'], $data['media']);

        return [$data, $contacts, $media];
    }

    /** Laravel بيحوّل "" لـ null، فنرجّعها للقيمة الافتراضية */
    private function withDefaults(array $attributes): array
    {
        foreach (self::DEFAULTS as $key => $default) {
            if (array_key_exists($key, $attributes) && $attributes[$key] === null) {
                $attributes[$key] = $default;
            }
        }

        return $attributes;
    }

    /** مثل Django: بيمسح القديم ويدخل الجديد، فقط إذا المفتاح انبعت */
    private function syncChildren(Place $place, ?array $contacts, ?array $media): void
    {
        if ($contacts !== null) {
            $place->communicationInfo()->delete();
            $place->communicationInfo()->createMany($contacts);
        }

        if ($media !== null) {
            $place->media()->delete();
            $place->media()->createMany($media);
        }
    }
}
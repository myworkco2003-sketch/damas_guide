<?php

use App\Models\AdminArea;
use App\Models\Category;
use App\Models\CommunicationInfo;
use App\Models\Place;
use App\Models\PlaceMedia;
use App\Models\SubCategory;
use App\Models\User;

describe('GET /api/places/geojson', function () {
    it('returns only visible places as a GeoJSON FeatureCollection', function () {
        $category = Category::factory()->create(['slug' => 'healthcare', 'name_ar' => 'الرعاية الصحية', 'icon' => 'heart']);
        $sub = SubCategory::factory()->for($category)->create(['slug' => 'hospitals', 'name_ar' => 'مشافي']);
        $area = AdminArea::factory()->neighborhood()->create(['name_ar' => 'المزة']);

        $place = Place::factory()->for($sub, 'subCategory')->for($area, 'adminArea')->create([
            'title_ar' => 'مشفى المواساة',
            'title_en' => 'Mowasat Hospital',
            'sector' => 'Public',
            'latitude' => 33.5,
            'longitude' => 36.3,
        ]);
        CommunicationInfo::create(['place_id' => $place->id, 'type' => 'phone', 'value' => '1234567']);
        CommunicationInfo::create(['place_id' => $place->id, 'type' => 'phone', 'value' => '1555']);

        Place::factory()->hidden()->create();

        $this->getJson('/api/places/geojson')
            ->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonPath('count', 1)
            ->assertJsonPath('features.0.id', $place->id)
            ->assertJsonPath('features.0.geometry.type', 'Point')
            ->assertJsonPath('features.0.geometry.coordinates', [36.3, 33.5])
            ->assertJsonPath('features.0.properties.title', 'مشفى المواساة')
            ->assertJsonPath('features.0.properties.category_slug', 'healthcare')
            ->assertJsonPath('features.0.properties.category_icon', 'heart')
            ->assertJsonPath('features.0.properties.sub_category_slug', 'hospitals')
            ->assertJsonPath('features.0.properties.sector', 'public')
            ->assertJsonPath('features.0.properties.sector_label', 'قطاع عام / حكومي')
            ->assertJsonPath('features.0.properties.admin_area_name', 'المزة')
            ->assertJsonPath('features.0.properties.phone', '1234567')
            ->assertJsonPath('features.0.properties.short_number', '1555');
    });

    it('excludes permanent landmarks unless include_permanent=1', function () {
        Place::factory()->create(['id' => 14729]);
        $normal = Place::factory()->create();

        $this->getJson('/api/places/geojson')
            ->assertJsonPath('count', 1)
            ->assertJsonPath('features.0.id', $normal->id);

        $this->getJson('/api/places/geojson?include_permanent=1')
            ->assertJsonPath('count', 2);
    });

    it('filters by category and subcategory slugs', function () {
        $health = Category::factory()->create(['slug' => 'healthcare']);
        $edu = Category::factory()->create(['slug' => 'education']);
        $hospital = Place::factory()->for(SubCategory::factory()->for($health)->create(['slug' => 'hospitals']), 'subCategory')->create();
        $school = Place::factory()->for(SubCategory::factory()->for($edu)->create(['slug' => 'schools']), 'subCategory')->create();

        $this->getJson('/api/places/geojson?categories=healthcare')
            ->assertJsonPath('count', 1)
            ->assertJsonPath('features.0.id', $hospital->id);

        $this->getJson('/api/places/geojson?subcategories=schools')
            ->assertJsonPath('count', 1)
            ->assertJsonPath('features.0.id', $school->id);
    });

    it('ignores is_visible from public callers', function () {
        Place::factory()->hidden()->create();

        $this->getJson('/api/places/geojson?is_visible=false')
            ->assertOk()
            ->assertJsonPath('count', 0);
    });

    it('clamps limit and falls back to the default on garbage', function () {
        Place::factory()->count(3)->create();

        $this->getJson('/api/places/geojson?limit=0')->assertJsonPath('count', 1);
        $this->getJson('/api/places/geojson?limit=abc')->assertJsonPath('count', 3);
    });

    it('filters by bbox', function () {
        $inside = Place::factory()->at(36.30, 33.51)->create();
        Place::factory()->at(36.40, 33.60)->create();

        $this->getJson('/api/places/geojson?bbox=36.29,33.50,36.31,33.52')
            ->assertJsonPath('count', 1)
            ->assertJsonPath('features.0.id', $inside->id);
    });
});

describe('GET /api/places/{id}', function () {
    it('returns the full place card', function () {
        $category = Category::factory()->create(['slug' => 'healthcare', 'name_ar' => 'الرعاية الصحية']);
        $sub = SubCategory::factory()->for($category)->create(['name_ar' => 'مشافي']);
        $municipality = AdminArea::factory()->municipality()->create(['name_ar' => 'بلدية المزة']);
        $area = AdminArea::factory()->neighborhood()->create(['name_ar' => 'المزة', 'parent_id' => $municipality->id]);

        $place = Place::factory()->for($sub, 'subCategory')->for($area, 'adminArea')->create([
            'title_ar' => 'مشفى المواساة',
            'location_text' => '',
        ]);
        CommunicationInfo::create(['place_id' => $place->id, 'type' => 'mobile', 'value' => '0933123456']);
        CommunicationInfo::create(['place_id' => $place->id, 'type' => 'facebook', 'value' => 'https://facebook.com/x']);
        PlaceMedia::create(['place_id' => $place->id, 'file_url' => 'https://example.com/a.jpg', 'is_cover' => true]);

        $this->getJson("/api/places/{$place->id}")
            ->assertOk()
            ->assertJsonPath('id', $place->id)
            ->assertJsonPath('title', 'مشفى المواساة')
            ->assertJsonPath('category.slug', 'healthcare')
            ->assertJsonPath('sub_category.name_ar', 'مشافي')
            ->assertJsonPath('location.neighborhood', 'المزة')
            ->assertJsonPath('location.municipality', 'بلدية المزة')
            ->assertJsonPath('location.address_text', 'دمشق - المزة')
            ->assertJsonPath('contact.mobile', '0933123456')
            ->assertJsonPath('contact.social_media.facebook', 'https://facebook.com/x')
            ->assertJsonCount(2, 'communication_info')
            ->assertJsonPath('media.0.url', 'https://example.com/a.jpg')
            ->assertJsonPath('media.0.is_cover', true);
    });

    it('returns 404 for hidden or missing places', function () {
        $hidden = Place::factory()->hidden()->create();

        $this->getJson("/api/places/{$hidden->id}")->assertNotFound();
        $this->getJson('/api/places/999999')->assertNotFound();
    });
});

describe('GET /api/places/sectors', function () {
    it('returns the sectors present in a subcategory', function () {
        $category = Category::factory()->create(['slug' => 'healthcare']);
        $sub = SubCategory::factory()->for($category)->create(['slug' => 'hospitals']);

        Place::factory()->for($sub, 'subCategory')->sector('Public')->create();
        Place::factory()->for($sub, 'subCategory')->sector('private')->create();
        Place::factory()->for($sub, 'subCategory')->sector('private')->create();

        $this->getJson('/api/places/sectors?category=healthcare&subcategory=hospitals')
            ->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonFragment(['slug' => 'public', 'label' => 'قطاع عام / حكومي'])
            ->assertJsonFragment(['slug' => 'private', 'label' => 'قطاع خاص']);
    });

    it('returns nothing without a subcategory or for categories without sectors', function () {
        $category = Category::factory()->create(['slug' => 'government']);
        $sub = SubCategory::factory()->for($category)->create(['slug' => 'ministries']);
        Place::factory()->for($sub, 'subCategory')->create();

        $this->getJson('/api/places/sectors')->assertJsonPath('results', []);
        $this->getJson('/api/places/sectors?category=government&subcategory=ministries')->assertJsonPath('results', []);
    });

    it('keeps sectors for bank places even though economy has none', function () {
        $category = Category::factory()->create(['slug' => 'economy']);
        $sub = SubCategory::factory()->for($category)->create(['slug' => 'banks']);
        Place::factory()->for($sub, 'subCategory')->sector('private')->create();

        $this->getJson('/api/places/sectors?category=economy&subcategory=banks')
            ->assertJsonCount(1, 'results');
    });
});

describe('Place model', function () {
    it('builds search_text from the names, area, subcategory and address on save', function () {
        $sub = SubCategory::factory()->create(['name_ar' => 'مشافي']);
        $area = AdminArea::factory()->neighborhood()->create(['name_ar' => 'المزة']);

        $place = Place::factory()->for($sub, 'subCategory')->for($area, 'adminArea')->create([
            'title_ar' => 'مشفى المواساة',
            'title_en' => 'Mowasat',
            'location_text' => 'قرب الجسر',
        ]);

        expect($place->search_text)
            ->toContain('مشفي')
            ->toContain('mowasat')
            ->toContain('مزه')
            ->toContain('قرب');
    });

    it('derives the category from the subcategory', function () {
        $category = Category::factory()->create();
        $place = Place::factory()->for(SubCategory::factory()->for($category), 'subCategory')->create();

        expect($place->category->is($category))->toBeTrue();
    });
});

describe('admin /api/admin/places', function () {
    function validPlacePayload(array $overrides = []): array
    {
        return array_replace([
            'title_ar' => 'صيدلية الشام',
            'title_en' => 'Sham Pharmacy',
            'sub_category_id' => SubCategory::factory()->create()->id,
            'sector' => 'private',
            'latitude' => 33.51,
            'longitude' => 36.29,
            'communication_info' => [
                ['type' => 'phone', 'value' => '1234567'],
                ['type' => 'mobile', 'value' => '0933123456'],
            ],
            'media' => [
                ['file_url' => 'https://example.com/a.jpg', 'media_type' => 'image', 'is_cover' => true],
            ],
        ], $overrides);
    }

    it('requires authentication', function () {
        $this->getJson('/api/admin/places')->assertUnauthorized();
        $this->postJson('/api/admin/places', [])->assertUnauthorized();
    });

    it('lists places with DRF-style pagination and filters', function () {
        $this->actingAs(User::factory()->create());

        $sub = SubCategory::factory()->create();
        Place::factory()->count(3)->for($sub, 'subCategory')->create();
        Place::factory()->create(['title_ar' => 'صيدلية']);

        $this->getJson('/api/admin/places?page_size=2')
            ->assertOk()
            ->assertJsonPath('count', 4)
            ->assertJsonCount(2, 'results')
            ->assertJsonStructure(['count', 'next', 'previous', 'results' => [['id', 'title_ar', 'communication_info', 'media']]]);

        $this->getJson("/api/admin/places?subcategory_id={$sub->id}")->assertJsonPath('count', 3);
        $this->getJson('/api/admin/places?search='.urlencode('صيدل'))->assertJsonPath('count', 1);
    });

    it('rejects invalid filters', function () {
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/admin/places?bbox=abc')->assertJsonValidationErrors('bbox');
        $this->getJson('/api/admin/places?is_visible=maybe')->assertJsonValidationErrors('is_visible');
        $this->getJson('/api/admin/places?page_size=0')->assertJsonValidationErrors('page_size');
    });

    it('creates a place with contacts and media', function () {
        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/admin/places', validPlacePayload())
            ->assertCreated()
            ->assertJsonPath('title_ar', 'صيدلية الشام')
            ->assertJsonPath('is_verified', false)
            ->assertJsonCount(2, 'communication_info')
            ->assertJsonPath('media.0.is_cover', true);

        $place = Place::findOrFail($response->json('id'));

        expect($place->search_text)->not->toBe('')
            ->and($place->communicationInfo)->toHaveCount(2)
            ->and($place->media)->toHaveCount(1);
    });

    it('validates the payload', function () {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/admin/places', validPlacePayload([
            'sub_category_id' => 999999,
            'latitude' => 40,
            'communication_info' => [['type' => 'mobile', 'value' => '123']],
            'media' => [
                ['file_url' => 'https://example.com/a.jpg', 'media_type' => 'image', 'is_cover' => true],
                ['file_url' => 'https://example.com/b.jpg', 'media_type' => 'image', 'is_cover' => true],
            ],
        ]))->assertJsonValidationErrors([
            'sub_category_id',
            'latitude',
            'communication_info.0.value',
            'media',
        ]);
    });

    it('updates with PATCH and replaces contacts only when they are sent', function () {
        $this->actingAs(User::factory()->create());

        $place = Place::factory()->create(['title_ar' => 'قديم']);
        CommunicationInfo::create(['place_id' => $place->id, 'type' => 'phone', 'value' => '1111111']);

        $this->patchJson("/api/admin/places/{$place->id}", ['title_ar' => 'جديد'])
            ->assertOk()
            ->assertJsonPath('title_ar', 'جديد')
            ->assertJsonCount(1, 'communication_info');

        $this->patchJson("/api/admin/places/{$place->id}", [
            'communication_info' => [['type' => 'phone', 'value' => '2222222']],
        ])->assertJsonPath('communication_info.0.value', '2222222');

        $this->patchJson("/api/admin/places/{$place->id}", ['communication_info' => []])
            ->assertJsonCount(0, 'communication_info');

        expect($place->refresh()->search_text)->toContain('جديد');
    });

    it('deletes a place and cascades its children', function () {
        $this->actingAs(User::factory()->create());

        $place = Place::factory()->create();
        CommunicationInfo::create(['place_id' => $place->id, 'type' => 'phone', 'value' => '1111111']);
        PlaceMedia::create(['place_id' => $place->id, 'file_url' => 'https://example.com/a.jpg']);

        $this->deleteJson("/api/admin/places/{$place->id}")->assertNoContent();

        expect(Place::count())->toBe(0)
            ->and(CommunicationInfo::count())->toBe(0)
            ->and(PlaceMedia::count())->toBe(0);
    });

    it('serves form metadata and map points', function () {
        $this->actingAs(User::factory()->create());

        $category = Category::factory()->create();
        SubCategory::factory()->for($category)->create();
        $inside = Place::factory()->at(36.30, 33.51)->create();

        $this->getJson('/api/admin/places/metadata')
            ->assertOk()
            ->assertJsonStructure(['categories' => [['id', 'name_ar', 'subcategories']], 'admin_areas', 'sectors', 'contact_types']);

        $this->getJson('/api/admin/places/geojson')->assertStatus(422);

        $this->getJson('/api/admin/places/geojson?bbox=36.29,33.50,36.31,33.52')
            ->assertOk()
            ->assertJsonPath('truncated', false)
            ->assertJsonPath('features.0.id', $inside->id);
    });
});

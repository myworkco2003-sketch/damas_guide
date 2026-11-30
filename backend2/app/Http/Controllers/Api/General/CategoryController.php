<?php

namespace App\Http\Controllers\Api\General;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryCollection;
use App\Services\General\CategoryService;
use Dedoc\Scramble\Attributes\Group;

#[Group('Categories', description: 'تصنيفات الطبقات والتصنيفات الفرعية')]
class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $service) {}

    /**
     * قائمة التصنيفات
     *
     * التصنيفات الفعّالة مع تصنيفاتها الفرعية وعدد الأماكن الظاهرة لكل تصنيف. (views.list_categories)
     */
    public function index(): CategoryCollection
    {
        return new CategoryCollection($this->service->activeWithSubcategories());
    }
}

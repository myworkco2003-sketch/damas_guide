<?php

namespace App\Services\General;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryService
{
    /**
     * التصنيفات الفعّالة (sort_order ثم id مثل Meta.ordering بـ Django) مع تصنيفاتها الفرعية
     * وعدد الأماكن الظاهرة (places_count)، بدون استعلام لكل تصنيف.
     *
     * @return Collection<int, Category>
     */
    public function activeWithSubcategories(): Collection
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['places' => fn ($query) => $query->where('places.is_visible', true)])
            ->with([
                'subcategories' => fn ($query) => $query->orderBy('id'),
                'subcategories.parent:id,slug',
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // نفس Django: التصنيف الأب معروف للفرعي، فـ effective_icon ما بتعمل استعلام لكل تصنيف فرعي
        foreach ($categories as $category) {
            foreach ($category->subcategories as $subcategory) {
                $subcategory->setRelation('category', $category);
            }
        }

        return $categories;
    }
}

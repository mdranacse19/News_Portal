<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\CategoryResource;
use App\Models\Category;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $locale = Locales::resolve($request->string('locale')->value());

        $categories = Category::query()
            ->active()
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (Category $category): bool => $category->translation($locale, false) !== null)
            ->values();

        return CategoryResource::collection($categories)->additional(['meta' => ['locale' => $locale]]);
    }
}

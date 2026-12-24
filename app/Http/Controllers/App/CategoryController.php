<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Library;

class CategoryController extends Controller
{
    public function index(ListingRequest $request, int $library)
    {
        $libraryModel = Library::query()->active()->findOrFail($library);

        $categories = Category::query()
            ->where('library_id', $libraryModel->id)
            ->active()
            ->with('translations')
            ->orderByDesc('id')
            ->get();

        return CategoryResource::collection($categories);
    }
}

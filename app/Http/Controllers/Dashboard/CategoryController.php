<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Catalog\CreateCategoryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\StoreCategoryRequest;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request, CreateCategoryAction $createCategory): JsonResponse
    {
        $category = $createCategory->execute(
            $request->managedBranch(),
            $request->validated('translations')
        );

        return response()->json([
            'message' => __('messages.category_created'),
            'category_id' => $category->id,
        ], 201);
    }
}

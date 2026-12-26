<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Catalog\CreateCategoryAction;
use App\Actions\Catalog\DeleteCategoryAction;
use App\Actions\Catalog\UpdateCategoryAction;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Http\Requests\Dashboard\StoreCategoryRequest;
use App\Http\Requests\Dashboard\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function update(UpdateCategoryRequest $request, UpdateCategoryAction $updateCategory, int $category): JsonResponse
    {
        $branch = $request->managedBranch();

        $categoryModel = Category::query()
            ->where('library_id', $branch->library_id)
            ->findOrFail($category);

        $categoryModel = $updateCategory->execute($categoryModel, $request->validated());

        return response()->json([
            'message' => __('messages.category_updated'),
            'category' => new CategoryResource($categoryModel),
        ]);
    }

    public function destroy(Request $request, DeleteCategoryAction $deleteCategory, int $category): JsonResponse
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        $categoryModel = Category::query()
            ->where('library_id', $branch->library_id)
            ->findOrFail($category);

        $deleteCategory->execute($categoryModel);

        return response()->json([
            'message' => __('messages.category_deleted'),
            'category_id' => $categoryModel->id,
        ]);
    }
}

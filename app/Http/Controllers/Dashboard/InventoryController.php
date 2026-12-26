<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\BookCopyStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Http\Middleware\EnsureLibraryManager;
use App\Http\Requests\Dashboard\ListInventoryRequest;
use App\Http\Resources\BranchInventoryResource;
use App\Models\Book;
use App\Models\Branch;

class InventoryController extends Controller
{
    public function index(ListInventoryRequest $request)
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        return $this->inventory($request, $branch);
    }

    public function forLibrary(ListInventoryRequest $request, int $branch)
    {
        $library = $request->attributes->get(EnsureLibraryManager::ATTRIBUTE);

        $branchModel = Branch::query()
            ->where('library_id', $library->id)
            ->findOrFail($branch);

        return $this->inventory($request, $branchModel);
    }

    public function forAdmin(ListInventoryRequest $request, int $branch)
    {
        $branchModel = Branch::query()->findOrFail($branch);

        return $this->inventory($request, $branchModel);
    }

    private function inventory(ListInventoryRequest $request, Branch $branch)
    {
        $search = $request->search();
        $categoryId = $request->validated('category_id');

        $books = Book::query()
            ->where('library_id', $branch->library_id)
            ->whereHas('copies', fn ($query) => $query->where('branch_id', $branch->id))
            ->with(['translations', 'authors.translations', 'categories.translations'])
            ->withCount([
                'copies as total_copies' => fn ($query) => $query->where('branch_id', $branch->id),
                'copies as available_copies' => fn ($query) => $query
                    ->where('branch_id', $branch->id)
                    ->where('status', BookCopyStatus::Available),
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('translations', fn ($translationQuery) => $translationQuery
                        ->where('title', 'like', "%{$search}%")
                    )->orWhereHas('categories.translations', fn ($categoryQuery) => $categoryQuery
                        ->where('name', 'like', "%{$search}%")
                    );
                });
            })
            ->when($categoryId, fn ($query) => $query->whereHas(
                'categories',
                fn ($categoryQuery) => $categoryQuery
                    ->where('categories.id', $categoryId)
                    ->where('categories.library_id', $branch->library_id)
            ))
            ->orderByDesc('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return BranchInventoryResource::collection($books)->additional([
            'branch_id' => $branch->id,
            'library_id' => $branch->library_id,
        ]);
    }
}

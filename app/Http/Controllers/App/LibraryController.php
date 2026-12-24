<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\LibraryResource;
use App\Models\BookCopy;
use App\Models\Library;
use Illuminate\Database\Eloquent\Builder;

class LibraryController extends Controller
{
    public function index(ListingRequest $request)
    {
        $search = $request->search();

        $libraries = $this->query()
            ->when($search, fn ($query) => $query->whereHas('translations', fn ($translationQuery) => $translationQuery
                ->where('locale', app()->getLocale())
                ->where('name', 'like', "%{$search}%")
            ))
            ->orderByDesc('created_at')
            ->paginate($request->perPage())
            ->withQueryString();

        return LibraryResource::collection($libraries);
    }

    public function show(ListingRequest $request, int $library)
    {
        return new LibraryResource($this->query()->findOrFail($library));
    }

    private function query(): Builder
    {
        return Library::query()
            ->active()
            ->with('translations')
            ->withCount([
                'branches as active_branches_count' => fn ($query) => $query->active(),
                'books as active_books_count' => fn ($query) => $query->active(),
            ])
            ->addSelect([
                'available_copies_count' => BookCopy::query()
                    ->available()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('book_copies.library_id', 'libraries.id'),
            ]);
    }
}

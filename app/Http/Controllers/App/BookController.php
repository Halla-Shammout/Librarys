<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\ListBooksRequest;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\BookResource;
use App\Http\Resources\BranchResource;
use App\Models\Book;
use App\Models\Branch;
use App\Models\Library;
use Illuminate\Database\Eloquent\Builder;

class BookController extends Controller
{
    public function index(ListBooksRequest $request, int $library)
    {
        $search = $request->search();
        $categoryId = $request->validated('category_id');

        $books = $this->query($library)
            ->whereHas('copies', fn ($query) => $query->available())
            ->when($search, function ($query) use ($search) {
                $searchLocales = array_unique([app()->getLocale(), 'ar', 'en']);

                $query->where(fn ($query) => $query
                    ->whereHas('translations', fn ($translationQuery) => $translationQuery
                        ->whereIn('locale', $searchLocales)
                        ->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('authors.translations', fn ($authorQuery) => $authorQuery
                        ->whereIn('locale', $searchLocales)
                        ->where('name', 'like', "%{$search}%"))
                );
            })
            ->when($categoryId, fn ($query) => $query->whereHas(
                'categories',
                fn ($categoryQuery) => $categoryQuery->where('categories.id', $categoryId)
            ))
            ->orderByDesc('created_at')
            ->paginate($request->perPage())
            ->withQueryString();

        return BookResource::collection($books);
    }

    public function show(ListingRequest $request, int $library, int $book)
    {
        $bookModel = $this->query($library)->findOrFail($book);

        $availableBranches = Branch::query()
            ->active()
            ->whereHas('bookCopies', fn ($query) => $query->available()->where('book_id', $bookModel->id))
            ->with('translations')
            ->withCount([
                'bookCopies as available_copies_count' => fn ($query) => $query->available()->where('book_id', $bookModel->id),
            ])
            ->get();

        return BookResource::make($bookModel)->additional([
            'available_branches' => BranchResource::collection($availableBranches),
        ]);
    }

    private function query(int $library): Builder
    {
        $libraryModel = Library::query()->active()->findOrFail($library);

        return Book::query()
            ->where('library_id', $libraryModel->id)
            ->active()
            ->with([
                'translations',
                'authors.translations',
                'categories.translations',
            ])
            ->withCount([
                'copies as available_copies_count' => fn ($query) => $query->available(),
            ]);
    }
}

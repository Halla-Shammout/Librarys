<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Catalog\AddBookCopiesAction;
use App\Actions\Catalog\CreateBookAction;
use App\Actions\Catalog\DeleteBookAction;
use App\Actions\Catalog\UpdateBookAction;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Http\Requests\Dashboard\AddBookCopiesRequest;
use App\Http\Requests\Dashboard\StoreBookRequest;
use App\Http\Requests\Dashboard\UpdateBookRequest;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    public function index(ListingRequest $request)
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);
        $search = $request->search();

        $books = Book::query()
            ->where('library_id', $branch->library_id)
            ->with(['translations', 'authors.translations', 'categories.translations'])
            ->withCount([
                'copies as available_copies_count' => fn ($query) => $query->available(),
            ])
            ->when($search, fn ($query) => $query->whereHas('translations', fn ($translationQuery) => $translationQuery
                ->where('title', 'like', "%{$search}%")
            ))
            ->orderByDesc('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return BookResource::collection($books);
    }

    public function show(ListingRequest $request, int $book)
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        $bookModel = Book::query()
            ->where('library_id', $branch->library_id)
            ->with(['translations', 'authors.translations', 'categories.translations'])
            ->withCount([
                'copies as available_copies_count' => fn ($query) => $query->available(),
            ])
            ->findOrFail($book);

        return new BookResource($bookModel);
    }

    public function store(StoreBookRequest $request, CreateBookAction $createBook): JsonResponse
    {
        $branch = $request->managedBranch();
        $validated = $request->validated();
        $book = $createBook->execute($branch, $validated);

        return response()->json([
            'message' => __('messages.book_created'),
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'library_id' => $branch->library_id,
            'copies_added' => $validated['copies_count'],
        ], 201);
    }

    public function update(UpdateBookRequest $request, UpdateBookAction $updateBook, int $book): JsonResponse
    {
        $branch = $request->managedBranch();

        $bookModel = Book::query()
            ->where('library_id', $branch->library_id)
            ->findOrFail($book);

        $bookModel = $updateBook->execute($bookModel, $branch, $request->validated());

        return response()->json([
            'message' => __('messages.book_updated'),
            'book' => new BookResource($bookModel->loadCount([
                'copies as available_copies_count' => fn ($query) => $query->available(),
            ])),
        ]);
    }

    public function destroy(Request $request, DeleteBookAction $deleteBook, int $book): JsonResponse
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        $bookModel = Book::query()
            ->where('library_id', $branch->library_id)
            ->findOrFail($book);

        $deleteBook->execute($bookModel);

        return response()->json([
            'message' => __('messages.book_deleted'),
            'book_id' => $bookModel->id,
        ]);
    }

    public function addCopies(AddBookCopiesRequest $request, AddBookCopiesAction $addBookCopies, int $book): JsonResponse
    {
        $branch = $request->managedBranch();

        $bookModel = Book::query()
            ->where('library_id', $branch->library_id)
            ->active()
            ->findOrFail($book);

        $copiesAdded = DB::transaction(fn () => $addBookCopies->execute(
            $bookModel,
            $branch,
            $request->validated('copies_count'),
            $request->validated('acquired_at')
        ));

        return response()->json([
            'message' => __('messages.copies_added'),
            'book_id' => $bookModel->id,
            'branch_id' => $branch->id,
            'copies_added' => $copiesAdded,
        ]);
    }
}

<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    public function index(ListingRequest $request)
    {
        $books = $request->user()
            ->favoriteBooks()
            ->active()
            ->whereHas('library', fn ($query) => $query->active())
            ->with([
                'translations',
                'authors.translations',
                'categories.translations',
            ])
            ->withCount([
                'copies as available_copies_count' => fn ($query) => $query->available(),
            ])
            ->orderByDesc('favorites.created_at')
            ->paginate($request->perPage())
            ->withQueryString();

        return BookResource::collection($books);
    }

    public function store(Request $request, int $book)
    {
        $bookModel = Book::query()
            ->active()
            ->whereHas('library', fn ($query) => $query->active())
            ->findOrFail($book);

        $inserted = DB::table('favorites')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'book_id' => $bookModel->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => $inserted
                ? __('messages.favorite_added')
                : __('messages.favorite_exists'),
            'book_id' => $bookModel->id,
            'is_favorite' => true,
        ], $inserted ? 201 : 200);
    }

    public function destroy(Request $request, int $book)
    {
        $deleted = DB::table('favorites')
            ->where('user_id', $request->user()->id)
            ->where('book_id', $book)
            ->delete();

        if (! $deleted) {
            return response()->json([
                'message' => __('messages.favorite_missing'),
                'is_favorite' => false,
            ], 404);
        }

        return response()->json([
            'message' => __('messages.favorite_removed'),
            'book_id' => $book,
            'is_favorite' => false,
        ]);
    }
}

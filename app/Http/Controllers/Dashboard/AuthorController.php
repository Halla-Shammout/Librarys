<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Catalog\CreateAuthorAction;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Http\Requests\Dashboard\StoreAuthorRequest;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\AuthorResource;
use App\Models\Author;
use Illuminate\Http\JsonResponse;

class AuthorController extends Controller
{
    public function index(ListingRequest $request)
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);
        $search = $request->search();

        $authors = Author::query()
            ->where('library_id', $branch->library_id)
            ->with('translations')
            ->when($search, fn ($query) => $query->whereHas('translations', fn ($translationQuery) => $translationQuery
                ->where('name', 'like', "%{$search}%")
            ))
            ->orderByDesc('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return AuthorResource::collection($authors);
    }

    public function store(StoreAuthorRequest $request, CreateAuthorAction $createAuthor): JsonResponse
    {
        $author = $createAuthor->execute(
            $request->managedBranch(),
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.author_created'),
            'author_id' => $author->id,
        ], 201);
    }
}

<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Catalog\CreateAuthorAction;
use App\Actions\Catalog\DeleteAuthorAction;
use App\Actions\Catalog\UpdateAuthorAction;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Http\Requests\Dashboard\StoreAuthorRequest;
use App\Http\Requests\Dashboard\UpdateAuthorRequest;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\AuthorResource;
use App\Models\Author;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function update(UpdateAuthorRequest $request, UpdateAuthorAction $updateAuthor, int $author): JsonResponse
    {
        $branch = $request->managedBranch();

        $authorModel = Author::query()
            ->where('library_id', $branch->library_id)
            ->findOrFail($author);

        $authorModel = $updateAuthor->execute($authorModel, $request->validated());

        return response()->json([
            'message' => __('messages.author_updated'),
            'author' => new AuthorResource($authorModel),
        ]);
    }

    public function destroy(Request $request, DeleteAuthorAction $deleteAuthor, int $author): JsonResponse
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        $authorModel = Author::query()
            ->where('library_id', $branch->library_id)
            ->findOrFail($author);

        $deleteAuthor->execute($authorModel);

        return response()->json([
            'message' => __('messages.author_deleted'),
            'author_id' => $authorModel->id,
        ]);
    }
}

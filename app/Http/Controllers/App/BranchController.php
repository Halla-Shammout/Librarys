<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\NearestBranchRequest;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\BranchResource;
use App\Models\Branch;
use App\Models\Library;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class BranchController extends Controller
{
    public function index(ListingRequest $request, int $library)
    {
        $search = $request->search();

        $branches = $this->query($library)
            ->when($search, fn ($query) => $query->whereHas('translations', fn ($translationQuery) => $translationQuery
                ->where('locale', app()->getLocale())
                ->where('name', 'like', "%{$search}%")
            ))
            ->orderByDesc('created_at')
            ->paginate($request->perPage())
            ->withQueryString();

        return BranchResource::collection($branches);
    }

    public function show(ListingRequest $request, int $library, int $branch)
    {
        return new BranchResource($this->query($library)->findOrFail($branch));
    }

    public function nearest(NearestBranchRequest $request, int $library): BranchResource|JsonResponse
    {
        $latitude = (float) $request->validated('latitude');
        $longitude = (float) $request->validated('longitude');

        $branch = $this->query($library)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->selectRaw(
                '(6371 * acos(least(1, greatest(-1,
                    cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?))
                    + sin(radians(?)) * sin(radians(latitude))
                )))) as distance_km',
                [$latitude, $longitude, $latitude]
            )
            ->orderBy('distance_km')
            ->first();

        if (! $branch) {
            return response()->json([
                'message' => __('messages.nearest_branch_missing'),
            ], 404);
        }

        return new BranchResource($branch);
    }

    private function query(int $library): Builder
    {
        $libraryModel = Library::query()->active()->findOrFail($library);

        return Branch::query()
            ->where('library_id', $libraryModel->id)
            ->active()
            ->with(['translations', 'library.translations'])
            ->withCount([
                'bookCopies as available_copies_count' => fn ($query) => $query->available(),
            ]);
    }
}

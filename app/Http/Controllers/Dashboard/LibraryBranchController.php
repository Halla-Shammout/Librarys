<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureLibraryManager;
use App\Http\Resources\BranchResource;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class LibraryBranchController extends Controller
{
    public function index(Request $request)
    {
        $library = $request->attributes->get(EnsureLibraryManager::ATTRIBUTE);

        $branches = Branch::query()
            ->where('library_id', $library->id)
            ->with(['translations', 'library.translations', 'manager.roles'])
            ->orderByDesc('id')
            ->get();

        return BranchResource::collection($branches);
    }

    public function store(Request $request): JsonResponse
    {
        $library = $request->attributes->get(EnsureLibraryManager::ATTRIBUTE);
        $validated = $this->validatedBranch($request);

        $branch = DB::transaction(function () use ($library, $validated) {
            $branch = Branch::create([
                'library_id' => $library->id,
                'phone' => $validated['phone'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'is_active' => true,
            ]);

            $branch->translations()->createMany($validated['translations']);

            return $branch;
        });

        return response()->json([
            'message' => __('messages.branch_created'),
            'branch_id' => $branch->id,
        ], 201);
    }

    public function update(Request $request, int $branch): JsonResponse
    {
        $library = $request->attributes->get(EnsureLibraryManager::ATTRIBUTE);
        $branchModel = Branch::query()->where('library_id', $library->id)->findOrFail($branch);
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $branchModel->update($validated);

        return response()->json([
            'message' => __('messages.branch_updated'),
            'branch_id' => $branchModel->id,
            'is_active' => $branchModel->is_active,
        ]);
    }

    public function storeManager(Request $request): JsonResponse
    {
        $library = $request->attributes->get(EnsureLibraryManager::ATTRIBUTE);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('library_id', $library->id),
            ],
        ]);

        $branch = Branch::query()
            ->where('library_id', $library->id)
            ->findOrFail($validated['branch_id']);

        if ($branch->manager_id) {
            return response()->json([
                'message' => __('messages.branch_has_manager'),
            ], 422);
        }

        $manager = DB::transaction(function () use ($validated, $branch) {
            $manager = User::create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'locale' => 'ar',
                'phone_verified_at' => now(),
                'must_change_password' => true,
                'is_active' => true,
            ]);

            $manager->assignRole(Role::firstOrCreate([
                'name' => 'branch_manager',
                'guard_name' => 'web',
            ]));

            $branch->update(['manager_id' => $manager->id]);

            return $manager;
        });

        return response()->json([
            'message' => __('messages.branch_manager_created'),
            'user_id' => $manager->id,
            'branch_id' => $branch->id,
        ], 201);
    }

    private function validatedBranch(Request $request): array
    {
        return $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'in:ar,en', 'distinct'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.address' => ['nullable', 'string'],
        ]);
    }
}

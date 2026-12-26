<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\LibraryResource;
use App\Models\Library;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class AdminLibraryController extends Controller
{
    public function index()
    {
        $libraries = Library::query()
            ->with(['translations', 'managers.roles'])
            ->orderByDesc('id')
            ->paginate(15);

        return LibraryResource::collection($libraries);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'in:ar,en', 'distinct'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string'],
        ]);

        $library = DB::transaction(function () use ($validated) {
            $library = Library::create([
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'is_active' => true,
            ]);

            $library->translations()->createMany($validated['translations']);

            return $library;
        });

        return response()->json([
            'message' => __('messages.library_created'),
            'library_id' => $library->id,
        ], 201);
    }

    public function update(Request $request, int $library): JsonResponse
    {
        $libraryModel = Library::query()->findOrFail($library);
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $libraryModel->update($validated);

        return response()->json([
            'message' => __('messages.library_updated'),
            'library_id' => $libraryModel->id,
            'is_active' => $libraryModel->is_active,
        ]);
    }

    public function storeManager(Request $request, int $library): JsonResponse
    {
        $libraryModel = Library::query()->findOrFail($library);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($libraryModel->managers()->exists()) {
            return response()->json([
                'message' => __('messages.library_has_manager'),
            ], 422);
        }

        $manager = DB::transaction(function () use ($validated, $libraryModel) {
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
                'name' => 'library_manager',
                'guard_name' => 'web',
            ]));

            $libraryModel->managers()->attach($manager->id);

            return $manager;
        });

        return response()->json([
            'message' => __('messages.library_manager_created'),
            'user_id' => $manager->id,
            'library_id' => $libraryModel->id,
        ], 201);
    }
}

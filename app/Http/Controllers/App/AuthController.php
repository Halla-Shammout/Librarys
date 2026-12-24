<?php

namespace App\Http\Controllers\App;

use App\Actions\Auth\RegisterBorrowerAction;
use App\Actions\Auth\VerifyRegistrationAction;
use App\Contracts\SmsSender;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\Auth\LoginRequest;
use App\Http\Requests\App\Auth\RegisterRequest;
use App\Http\Requests\App\Auth\VerifyRegistrationRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        if (! app()->bound(SmsSender::class)) {
            return response()->json([
                'message' => __('messages.sms_not_configured'),
            ], 503);
        }

        $user = app(RegisterBorrowerAction::class)->execute($request->validated());

        return response()->json([
            'message' => __('messages.registration_success'),
            'user_id' => $user->id,
            'phone' => $user->phone,
            'phone_verified' => false,
        ], 201);
    }

    public function verifyRegistration(
        VerifyRegistrationRequest $request,
        VerifyRegistrationAction $verifyRegistration
    ): JsonResponse {
        $user = $verifyRegistration->execute(
            $request->validated('phone'),
            $request->validated('code')
        );

        return $this->tokenResponse($user, __('messages.phone_verified'));
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('phone', $request->validated('phone'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'phone' => [__('messages.invalid_credentials')],
            ]);
        }

        if (! $user->is_active || ! $user->phone_verified_at) {
            return response()->json([
                'message' => __('messages.account_inactive'),
            ], 403);
        }

        if (! $user->hasRole('borrower')) {
            return response()->json([
                'message' => __('messages.app_login_forbidden'),
            ], 403);
        }

        return $this->tokenResponse($user, __('messages.login_success'));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => __('messages.logout_success'),
        ]);
    }

    private function tokenResponse(User $user, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'user' => new UserResource($user),
            'token' => $user->createToken('mobile-app', ['*'])->plainTextToken,
        ]);
    }
}

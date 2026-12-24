<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\PhoneVerificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyRegistrationAction
{
    public function __construct(
        private PhoneVerificationService $verificationService
    ) {}

    public function execute(string $phone, string $code): User
    {
        $this->ensurePending(User::where('phone', $phone)->first());

        // Must run outside the transaction below, otherwise a failed attempt
        // is rolled back and the attempts limit is never enforced.
        $verification = $this->verificationService->verify($phone, 'register', $code);

        return DB::transaction(function () use ($phone, $verification) {
            $user = User::where('phone', $phone)->lockForUpdate()->first();

            $this->ensurePending($user);

            $user->phone_verified_at = now();
            $user->is_active = true;
            $user->save();

            $this->verificationService->consume($verification);

            return $user;
        });
    }

    private function ensurePending(?User $user): void
    {
        if (! $user || $user->phone_verified_at || $user->is_active) {
            throw ValidationException::withMessages([
                'phone' => [__('messages.registration_cannot_verify')],
            ]);
        }
    }
}

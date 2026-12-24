<?php

namespace App\Services;

use App\Models\PhoneVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PhoneVerificationService
{
    private const OTP_LENGTH = 6;

    private const OTP_EXPIRATION_MINUTES = 5;

    private const MAX_ATTEMPTS = 5;

    public function issue(string $phone, string $purpose): string
    {
        if (! in_array($purpose, ['register', 'password_reset'], true)) {
            throw ValidationException::withMessages([
                'purpose' => __('messages.otp_invalid_purpose'),
            ]);
        }

        return DB::transaction(function () use ($phone, $purpose) {
            PhoneVerification::query()
                ->where('phone', $phone)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->update([
                    'consumed_at' => now(),
                ]);

            $code = (string) random_int(100000, 999999);

            PhoneVerification::create([
                'phone' => $phone,
                'code_hash' => Hash::make($code),
                'purpose' => $purpose,
                'expires_at' => now()->addMinutes(
                    self::OTP_EXPIRATION_MINUTES
                ),
                'attempts' => 0,
                'created_at' => now(),
            ]);

            return $code;
        });
    }

    public function verify(
        string $phone,
        string $purpose,
        string $code
    ): PhoneVerification {
        $verification = DB::transaction(
            function () use ($phone, $purpose, $code) {
                $record = PhoneVerification::query()
                    ->where('phone', $phone)
                    ->where('purpose', $purpose)
                    ->whereNull('consumed_at')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (! $record) {
                    return null;
                }

                if ($record->verified_at !== null) {
                    return null;
                }

                if ($record->expires_at->isPast()) {
                    return null;
                }

                if ($record->attempts >= self::MAX_ATTEMPTS) {
                    return null;
                }

                if (! Hash::check($code, $record->code_hash)) {
                    $record->increment('attempts');

                    return null;
                }

                $record->update([
                    'verified_at' => now(),
                ]);

                return $record;
            }
        );

        if (! $verification) {
            throw ValidationException::withMessages([
                'code' => __('messages.otp_invalid'),
            ]);
        }

        return $verification;
    }

    public function consume(PhoneVerification $verification): void
    {
        DB::transaction(function () use ($verification) {
            $record = PhoneVerification::query()
                ->whereKey($verification->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $record->verified_at === null ||
                $record->consumed_at !== null
            ) {
                throw ValidationException::withMessages([
                    'code' => __('messages.otp_unusable'),
                ]);
            }

            $record->update([
                'consumed_at' => now(),
            ]);
        });
    }
}

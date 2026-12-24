<?php

namespace App\Actions\Auth;

use App\Contracts\SmsSender;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\PhoneVerificationService;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RegisterBorrowerAction
{
    public function __construct(
        private PhoneVerificationService $verificationService,
        private SmsSender $smsSender
    ) {}

    public function execute(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'locale' => $data['locale'] ?? SetLocale::DEFAULT,
                'is_active' => false,
            ]);

            $user->assignRole(Role::firstOrCreate([
                'name' => 'borrower',
                'guard_name' => 'web',
            ]));

            return $user;
        });

        $code = $this->verificationService->issue($user->phone, 'register');

        $this->smsSender->send($user->phone, "Your verification code is: {$code}");

        return $user;
    }
}

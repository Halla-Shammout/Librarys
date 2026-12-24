<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'phone',
        'password',
        'locale',
        'phone_verified_at',
        'must_change_password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function libraries()
    {
        return $this->belongsToMany(
            Library::class,
            'library_managers'
        )->withTimestamps();
    }

    public function managedBranch()
    {
        return $this->hasOne(Branch::class, 'manager_id');
    }

    public function staffBranch(): ?Branch
    {
        if ($this->hasRole('branch_manager')) {
            return $this->managedBranch;
        }

        return null;
    }

    public function isBranchStaff(): bool
    {
        return $this->hasRole('branch_manager');
    }

    public function isDashboardUser(): bool
    {
        return $this->hasAnyRole(['branch_manager', 'library_manager', 'super_admin']);
    }

    public function managedLibrary(): ?Library
    {
        return $this->libraries()->first();
    }

    public function updatedBorrowingSettings()
    {
        return $this->hasMany(BorrowingSetting::class, 'updated_by');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'borrower_id');
    }

    public function confirmedOrderPayments()
    {
        return $this->hasMany(Order::class, 'payment_confirmed_by');
    }

    public function favoriteBooks()
    {
        return $this->belongsToMany(
            Book::class,
            'favorites'
        )->withTimestamps();
    }
}

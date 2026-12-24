<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('branch_employees');

        $role = Role::query()
            ->where('name', 'employee')
            ->where('guard_name', 'web')
            ->first();

        if ($role) {
            DB::table('model_has_roles')
                ->where('role_id', $role->id)
                ->delete();

            $role->delete();
        }
    }

    public function down(): void
    {
        Schema::create('branch_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Role::firstOrCreate([
            'name' => 'employee',
            'guard_name' => 'web',
        ]);
    }
};

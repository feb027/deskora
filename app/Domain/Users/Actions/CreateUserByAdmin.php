<?php

namespace App\Domain\Users\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateUserByAdmin
{
    /**
     * @param  array{name: string, email: string, password: string, role: string, is_active?: bool}  $payload
     *
     * @throws AuthorizationException
     */
    public function __invoke(array $payload): User
    {
        Gate::authorize('users.create');
        Gate::authorize('users.assign_role');

        /** @var User $actor */
        $actor = auth()->user();

        return DB::transaction(function () use ($payload, $actor): User {
            $user = User::create([
                'organization_id' => $actor->organization_id,
                'name' => $payload['name'],
                'email' => $payload['email'],
                'password' => $payload['password'],
                'is_active' => $payload['is_active'] ?? true,
            ]);

            $user->assignRole($payload['role']);

            return $user;
        });
    }
}

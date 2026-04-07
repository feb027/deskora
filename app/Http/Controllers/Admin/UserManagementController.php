<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Users\Actions\CreateUserByAdmin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    /**
     * Handle admin-only user provisioning.
     */
    public function store(Request $request, CreateUserByAdmin $createUserByAdmin): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')
                    ->where(fn ($query) => $query->where('organization_id', $actor->organization_id)),
            ],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(['admin', 'technician', 'user'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $createUserByAdmin($validated);

        return back()->with('status', 'user-created');
    }
}

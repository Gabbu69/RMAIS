<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('super-admin.users.index', [
            'title' => 'User Administration',
            'location' => "M'lang, North Cotabato",
            'users' => User::query()->with('role')->orderBy('name')->paginate(20),
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($request->user()->is($user)
            && ((int) $validated['role_id'] !== (int) $user->role_id || ! (bool) $validated['is_active'])) {
            throw ValidationException::withMessages([
                'is_active' => 'You cannot deactivate or remove the super-admin role from your own account.',
            ]);
        }

        $superAdminRole = Role::query()->where('slug', 'super_admin')->first();
        $removesActiveSuperAdmin = $user->role?->slug === 'super_admin'
            && ($superAdminRole === null
                || (int) $validated['role_id'] !== (int) $superAdminRole->id
                || ! (bool) $validated['is_active']);

        if ($removesActiveSuperAdmin && User::query()
            ->where('role_id', $user->role_id)
            ->where('is_active', true)
            ->count() <= 1) {
            throw ValidationException::withMessages([
                'is_active' => 'RMAIS must retain at least one active super administrator.',
            ]);
        }

        $user->update([
            'role_id' => $validated['role_id'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return back()->with('status', "Account controls updated for {$user->name}.");
    }

    public function sendPasswordReset(User $user): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        return $status === Password::ResetLinkSent
            ? back()->with('status', "Password reset instructions were sent for {$user->email}.")
            : back()->withErrors(['email' => __($status)]);
    }
}

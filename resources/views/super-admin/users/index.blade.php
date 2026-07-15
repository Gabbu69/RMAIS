@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Super administration</p>
            <h1 class="mt-1 text-2xl font-bold">User account controls</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Review roles, deactivate access without deleting audit history, and send secure password-reset instructions.</p>
        </div>

        <div class="notice-warning">
            RMAIS prevents you from deactivating your own account and always keeps at least one active super administrator.
        </div>

        <section class="section-card !p-0 overflow-hidden">
            <div class="overflow-x-auto" role="region" aria-label="User administration table" tabindex="0">
                <table class="data-table">
                    <thead><tr><th>User</th><th>Email</th><th>Account controls</th><th>Recovery</th></tr></thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <p class="font-semibold">{{ $user->name }}</p>
                                    @if (auth()->user()->is($user))<span class="chip mt-1">Your account</span>@endif
                                </td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    <form class="grid min-w-72 gap-2 sm:grid-cols-[1fr_1fr_auto]" method="POST" action="{{ route('super-admin.users.update', $user) }}">
                                        @csrf
                                        @method('PUT')
                                        <label>
                                            <span class="sr-only">Role for {{ $user->name }}</span>
                                            <select class="form-control" name="role_id" required>
                                                @foreach ($roles as $role)
                                                    <option value="{{ $role->id }}" @selected($user->role_id === $role->id)>{{ $role->name }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label>
                                            <span class="sr-only">Status for {{ $user->name }}</span>
                                            <select class="form-control" name="is_active" required>
                                                <option value="1" @selected($user->is_active)>Active</option>
                                                <option value="0" @selected(! $user->is_active)>Inactive</option>
                                            </select>
                                        </label>
                                        <button class="secondary-button !px-4" type="submit">Save</button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('super-admin.users.password-reset', $user) }}">
                                        @csrf
                                        <button class="link-button" type="submit">Send reset link</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{ $users->links() }}
    </section>
@endsection

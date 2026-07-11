@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-lg space-y-5">
        <div>
            <p class="text-sm font-semibold text-secondary">Account recovery</p>
            <h1 class="mt-1 text-2xl font-bold">Choose a new password</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">The new password must contain at least 10 characters with letters and numbers.</p>
        </div>

        <form class="section-card space-y-4" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="block">
                <span class="text-sm font-semibold">Email</span>
                <input class="form-control mt-2" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required autofocus>
                @error('email')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
            </label>
            <label class="block">
                <span class="text-sm font-semibold">New password</span>
                <input class="form-control mt-2" type="password" name="password" autocomplete="new-password" required>
                @error('password')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
            </label>
            <label class="block">
                <span class="text-sm font-semibold">Confirm new password</span>
                <input class="form-control mt-2" type="password" name="password_confirmation" autocomplete="new-password" required>
            </label>
            <button class="primary-button w-full" type="submit">Update password</button>
        </form>
    </section>
@endsection

@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-lg space-y-5">
        <div>
            <p class="text-sm font-semibold text-secondary">Account recovery</p>
            <h1 class="mt-1 text-2xl font-bold">Reset your password</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Enter your registered email. RMAIS will send a secure, time-limited reset link through the configured mail channel.</p>
        </div>

        <form class="section-card space-y-4" method="POST" action="{{ route('password.email') }}">
            @csrf
            <label class="block">
                <span class="text-sm font-semibold">Email</span>
                <input class="form-control mt-2" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                @error('email')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
            </label>
            <button class="primary-button w-full" type="submit">Send reset link</button>
            <a class="secondary-button w-full" href="{{ route('login') }}">Back to login</a>
        </form>
    </section>
@endsection

@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-4xl space-y-6">
        <div class="page-hero min-h-0 text-center">
            <div class="relative z-10 mx-auto max-w-2xl">
                <p class="page-kicker justify-center"><x-icon name="sprout" class="h-4 w-4" /> Community account</p>
                <h1 class="hero-title text-3xl sm:text-4xl">Join the M'lang rice advisory system</h1>
                <p class="hero-copy mx-auto">Registration is open for farmers, rice traders, and consumers who want traceable local-market guidance.</p>
            </div>
        </div>

        <form class="section-card p-6 sm:p-8" method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="mb-6 flex items-center gap-3 border-b border-outline-variant/70 pb-5 dark:border-white/10">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-primary/10 text-primary dark:bg-primary/20"><x-icon name="users" class="h-6 w-6" /></span>
                <div>
                    <h2 class="font-extrabold">Your account details</h2>
                    <p class="mt-1 text-xs text-on-surface-variant">All fields are required.</p>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-bold">Full name</span>
                    <input class="form-control mt-2" type="text" name="name" value="{{ old('name') }}" autocomplete="name" placeholder="Your full name" required autofocus>
                    @error('name')
                        <span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>
                    @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Email address</span>
                    <input class="form-control mt-2" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required>
                    @error('email')
                        <span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>
                    @enderror
                </label>
                <label class="block sm:col-span-2">
                    <span class="text-sm font-bold">How will you use RMAIS?</span>
                    <select class="form-control mt-2" name="role" required>
                        <option value="" @selected(old('role') === null) disabled>Select your role</option>
                        @foreach ($roles as $slug => $label)
                            <option value="{{ $slug }}" @selected(old('role') === $slug)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>
                    @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Password</span>
                    <input class="form-control mt-2" type="password" name="password" autocomplete="new-password" placeholder="Create a strong password" required>
                    <span class="mt-2 block text-xs text-on-surface-variant dark:text-[#c7cdc3]">At least 10 characters with letters and numbers.</span>
                    @error('password')
                        <span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>
                    @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Confirm password</span>
                    <input class="form-control mt-2" type="password" name="password_confirmation" autocomplete="new-password" placeholder="Repeat your password" required>
                </label>
            </div>

            <div class="mt-7 flex flex-col-reverse items-center justify-between gap-4 border-t border-outline-variant/70 pt-6 sm:flex-row dark:border-white/10">
                <p class="text-sm text-on-surface-variant dark:text-[#c7cdc3]">Already registered? <a class="font-bold text-primary hover:underline dark:text-[#91d78a]" href="{{ route('login') }}">Login</a></p>
                <button class="primary-button w-full sm:w-auto" type="submit">Create account <x-icon name="login" class="h-4 w-4" /></button>
            </div>
        </form>
    </section>
@endsection

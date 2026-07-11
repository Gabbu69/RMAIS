@extends('layouts.app')

@section('content')
    <section class="mx-auto grid max-w-6xl overflow-hidden rounded-[2rem] border border-outline-variant/80 bg-white shadow-[0_24px_70px_rgba(23,55,38,0.12)] lg:grid-cols-[0.9fr_1.1fr] dark:border-white/10 dark:bg-white/[0.045]">
        <div class="relative hidden overflow-hidden bg-primary p-10 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="relative z-10">
                <p class="page-kicker"><x-icon name="sprout" class="h-4 w-4" /> Secure account access</p>
                <h1 class="mt-5 max-w-md text-4xl font-extrabold leading-tight tracking-[-0.05em]">Market intelligence your team can trust.</h1>
                <p class="mt-5 max-w-md text-sm leading-7 text-white/75">Open the workspace for your role—whether you collect observations, govern the data, or use market guidance.</p>
            </div>

            <div class="relative z-10 space-y-3">
                <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.07] p-4 text-sm font-semibold">
                    <x-icon name="shield" class="h-5 w-5 text-secondary" /> Role-based access and audit trails
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.07] p-4 text-sm font-semibold">
                    <x-icon name="sources" class="h-5 w-5 text-secondary" /> Traceable sources behind every price
                </div>
            </div>

            <div class="pointer-events-none absolute -bottom-28 -right-24 h-80 w-80 rounded-full border-[44px] border-white/[0.04]"></div>
            <div class="pointer-events-none absolute right-10 top-20 h-32 w-32 rounded-full bg-secondary/10 blur-3xl"></div>
        </div>

        <div class="p-6 sm:p-10 lg:p-14">
            <div class="max-w-xl">
                <p class="page-kicker">Welcome back</p>
                <h1 class="mt-3 text-3xl font-extrabold tracking-[-0.04em] sm:text-4xl">Login to RMAIS</h1>
                <p class="mt-3 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Use your M'lang rice-market account to open the correct dashboard.</p>

                <form class="mt-8 space-y-5" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <label class="block">
                        <span class="text-sm font-bold">Email address</span>
                        <span class="relative mt-2 block">
                            <x-icon name="users" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant/65" />
                            <input class="form-control !pl-12" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required autofocus>
                        </span>
                        @error('email')
                            <span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-bold">Password</span>
                        <span class="relative mt-2 block">
                            <x-icon name="shield" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant/65" />
                            <input class="form-control !pl-12" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
                        </span>
                        @error('password')
                            <span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>
                        @enderror
                    </label>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="flex items-center gap-2 text-sm text-on-surface-variant dark:text-[#c7cdc3]">
                            <input class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary" type="checkbox" name="remember" value="1">
                            Remember this device
                        </label>
                        <a class="link-button" href="{{ route('password.request') }}">Forgot password?</a>
                    </div>
                    <button class="primary-button w-full" type="submit">
                        Login securely <x-icon name="login" class="h-4 w-4" />
                    </button>
                </form>

                <p class="mt-7 text-center text-sm text-on-surface-variant dark:text-[#c7cdc3]">
                    New farmer, rice trader, or consumer?
                    <a class="font-bold text-primary hover:underline dark:text-[#91d78a]" href="{{ route('register') }}">Create an account</a>
                </p>
            </div>
        </div>
    </section>
@endsection

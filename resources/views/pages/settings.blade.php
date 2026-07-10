@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Settings</p>
            <h1 class="mt-1 text-2xl font-bold">Account and display</h1>
            <p class="mt-2 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Review the active account and device display behavior.</p>
        </div>

        <section class="section-card">
            <h2 class="text-lg font-semibold">Signed-in account</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-on-surface-variant dark:text-[#c7cdc3]">Name</dt><dd class="text-right font-semibold">{{ auth()->user()->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-on-surface-variant dark:text-[#c7cdc3]">Email</dt><dd class="break-all text-right font-semibold">{{ auth()->user()->email }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-on-surface-variant dark:text-[#c7cdc3]">Role</dt><dd class="text-right font-semibold">{{ auth()->user()->role?->name ?? 'User' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-on-surface-variant dark:text-[#c7cdc3]">Location</dt><dd class="text-right font-semibold">{{ $location }}</dd></div>
            </dl>
        </section>

        <section class="section-card">
            <h2 class="text-lg font-semibold">Display</h2>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Use the Theme button at the top. Your choice is saved on this device and does not require an internet connection.</p>
        </section>

        <section class="soft-card">
            <h2 class="text-sm font-semibold">Available rice items</h2>
            <p class="mt-2 text-xs leading-5 text-on-surface-variant dark:text-[#c7cdc3]">{{ $varieties->count() }} active items are currently configured by RMAIS administrators.</p>
        </section>
    </section>
@endsection

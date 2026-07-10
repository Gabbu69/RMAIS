@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Super Admin Dashboard</p>
            <h1 class="mt-1 text-2xl font-bold">RMAIS system overview</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Monitor accounts and the completeness of the municipal rice price collection workflow.</p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="metric-card"><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Users</p><p class="mt-2 text-2xl font-bold">{{ $metrics['users'] }}</p></div>
            <div class="metric-card"><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Administrators</p><p class="mt-2 text-2xl font-bold">{{ $metrics['admins'] }}</p></div>
            <div class="metric-card"><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Published prices</p><p class="mt-2 text-2xl font-bold">{{ $metrics['published_prices'] }}</p></div>
            <div class="metric-card"><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Active sources</p><p class="mt-2 text-2xl font-bold">{{ $metrics['sources'] }}</p></div>
        </div>

        <section class="section-card">
            <h2 class="text-lg font-semibold">Market data controls</h2>
            <div class="mt-4 grid gap-2">
                <a class="primary-button w-full" href="{{ route('admin.price-records.create') }}">Add price record</a>
                <a class="secondary-button w-full" href="{{ route('admin.price-records.index') }}">Audit price history</a>
                <a class="secondary-button w-full" href="{{ route('admin.sources.index') }}">Manage sources</a>
                <a class="secondary-button w-full" href="{{ route('admin.varieties.index') }}">Manage varieties</a>
                <a class="secondary-button w-full" href="{{ route('admin.reports.index') }}">View reports</a>
            </div>
        </section>

        <div class="notice-warning">User administration is intentionally not exposed until account approval and password-reset controls are designed.</div>
    </section>
@endsection

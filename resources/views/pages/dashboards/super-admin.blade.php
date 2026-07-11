@extends('layouts.app')

@section('content')
    <div class="space-y-7">
        <section class="page-hero min-h-0 lg:flex lg:items-end lg:justify-between lg:gap-8">
            <div class="relative z-10 max-w-3xl">
                <p class="page-kicker"><x-icon name="dashboard" class="h-4 w-4" /> Super administrator</p>
                <h1 class="hero-title text-3xl sm:text-4xl">RMAIS system overview</h1>
                <p class="hero-copy">Monitor accounts and the completeness of the municipal rice-price collection workflow from one accountable workspace.</p>
            </div>
            <div class="trust-pill relative z-10 mt-6 border-white/15 bg-white/10 text-white lg:mt-0">
                <x-icon name="shield" class="h-4 w-4 text-secondary" />
                Full system access
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="System metrics">
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="users" class="h-5 w-5" /></span>
                <p class="metric-label">Registered users</p>
                <p class="metric-value">{{ number_format($metrics['users']) }}</p>
                <p class="metric-note">Across all user roles</p>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="shield" class="h-5 w-5" /></span>
                <p class="metric-label">Administrators</p>
                <p class="metric-value">{{ number_format($metrics['admins']) }}</p>
                <p class="metric-note">Authorized data managers</p>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="records" class="h-5 w-5" /></span>
                <p class="metric-label">Published prices</p>
                <p class="metric-value">{{ number_format($metrics['published_prices']) }}</p>
                <p class="metric-note">Available to the public board</p>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="sources" class="h-5 w-5" /></span>
                <p class="metric-label">Active sources</p>
                <p class="metric-value">{{ number_format($metrics['sources']) }}</p>
                <p class="metric-note">Contributing market evidence</p>
            </article>
        </section>

        <section class="grid gap-5 lg:grid-cols-[1.35fr_0.65fr]">
            <article class="section-card">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="page-kicker">Administration</p>
                        <h2 class="mt-2 text-2xl font-extrabold tracking-tight">Market data controls</h2>
                    </div>
                    <span class="chip">6 tools</span>
                </div>

                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    <a class="action-tile action-tile-primary group" href="{{ route('admin.price-records.create') }}">
                        <span class="action-tile-icon"><x-icon name="records" class="h-5 w-5" /></span>
                        <span><strong>Add price record</strong><small>Encode a new field observation</small></span>
                    </a>
                    <a class="action-tile group" href="{{ route('admin.price-records.index') }}">
                        <span class="action-tile-icon"><x-icon name="database" class="h-5 w-5" /></span>
                        <span><strong>Audit price history</strong><small>Review revisions and status</small></span>
                    </a>
                    <a class="action-tile group" href="{{ route('admin.sources.index') }}">
                        <span class="action-tile-icon"><x-icon name="sources" class="h-5 w-5" /></span>
                        <span><strong>Manage sources</strong><small>Maintain evidence providers</small></span>
                    </a>
                    <a class="action-tile group" href="{{ route('admin.varieties.index') }}">
                        <span class="action-tile-icon"><x-icon name="sprout" class="h-5 w-5" /></span>
                        <span><strong>Manage varieties</strong><small>Organize tracked rice items</small></span>
                    </a>
                    <a class="action-tile group" href="{{ route('admin.reports.index') }}">
                        <span class="action-tile-icon"><x-icon name="reports" class="h-5 w-5" /></span>
                        <span><strong>View reports</strong><small>Analyze and export results</small></span>
                    </a>
                    <a class="action-tile group" href="{{ route('super-admin.users.index') }}">
                        <span class="action-tile-icon"><x-icon name="users" class="h-5 w-5" /></span>
                        <span><strong>Manage accounts</strong><small>Control roles and access</small></span>
                    </a>
                </div>
            </article>

            <aside class="rounded-[2rem] bg-[#e5f3e6] p-6 dark:bg-[#1c3022]">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-primary text-white shadow-lg shadow-primary/15">
                    <x-icon name="shield" class="h-6 w-6" />
                </span>
                <p class="page-kicker mt-6">Governance reminder</p>
                <h2 class="mt-2 text-xl font-extrabold">Keep every result defensible.</h2>
                <p class="mt-3 text-sm leading-7 text-on-surface-variant dark:text-[#c7cdc3]">Publish only verified observations, preserve source traceability, and use the audit history when explaining changes in your thesis.</p>
                <a class="secondary-button mt-6 w-full" href="{{ route('admin.price-records.index') }}">Review audit trail</a>
            </aside>
        </section>
    </div>
@endsection

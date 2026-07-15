<!doctype html>
<html lang="{{ app()->getLocale() === 'fil' ? 'fil' : 'en' }}" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123f2d">
    <meta name="description" content="RMAIS is a rice and palay price monitoring and decision-support system for M'lang, North Cotabato.">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <title>{{ $title ?? 'RMAIS' }} - Rice Market Intelligence</title>
    <script>
        try {
            document.documentElement.classList.toggle('dark', localStorage.getItem('rmais-theme') === 'dark');
            document.documentElement.classList.toggle('light', localStorage.getItem('rmais-theme') !== 'dark');
        } catch (error) {
            document.documentElement.classList.add('light');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    @php
        $role = auth()->user()?->role?->slug;
        $navItems = match (true) {
            $role === 'super_admin' => [
                ['label' => 'Overview', 'icon' => 'dashboard', 'path' => route('dashboard'), 'matches' => ['dashboard', 'super-admin/dashboard']],
                ['label' => 'Records', 'icon' => 'records', 'path' => route('admin.price-records.index'), 'matches' => ['admin/price-records', 'admin/price-records/*']],
                ['label' => 'Reports', 'icon' => 'reports', 'path' => route('admin.reports.index'), 'matches' => ['admin/reports', 'admin/reports/*']],
                ['label' => 'Users', 'icon' => 'users', 'path' => route('super-admin.users.index'), 'matches' => ['super-admin/users', 'super-admin/users/*']],
            ],
            $role === 'admin' => [
                ['label' => 'Overview', 'icon' => 'dashboard', 'path' => route('dashboard'), 'matches' => ['dashboard', 'admin/dashboard']],
                ['label' => 'Records', 'icon' => 'records', 'path' => route('admin.price-records.index'), 'matches' => ['admin/price-records', 'admin/price-records/*']],
                ['label' => 'Reports', 'icon' => 'reports', 'path' => route('admin.reports.index'), 'matches' => ['admin/reports', 'admin/reports/*']],
                ['label' => 'Prices', 'icon' => 'prices', 'path' => route('prices'), 'matches' => ['prices']],
            ],
            $role === 'farmer' => [
                ['label' => 'Overview', 'icon' => 'dashboard', 'path' => route('dashboard'), 'matches' => ['dashboard', 'farmer/dashboard']],
                ['label' => 'Prices', 'icon' => 'prices', 'path' => route('prices'), 'matches' => ['prices']],
                ['label' => 'Sell', 'icon' => 'advisor', 'path' => route('sell-calculator'), 'matches' => ['sell-calculator']],
                ['label' => 'Planner', 'icon' => 'planner', 'path' => route('planting-planner'), 'matches' => ['planting-planner']],
            ],
            auth()->check() => [
                ['label' => 'Overview', 'icon' => 'dashboard', 'path' => route('dashboard'), 'matches' => ['dashboard', 'trader/dashboard', 'consumer/dashboard']],
                ['label' => 'Prices', 'icon' => 'prices', 'path' => route('prices'), 'matches' => ['prices']],
                ['label' => 'Advice', 'icon' => 'advisor', 'path' => route('advisor'), 'matches' => ['advisor']],
                ['label' => 'Settings', 'icon' => 'settings', 'path' => route('settings'), 'matches' => ['settings']],
            ],
            default => [
                ['label' => 'Home', 'icon' => 'home', 'path' => route('home'), 'matches' => ['/']],
                ['label' => 'Prices', 'icon' => 'prices', 'path' => route('prices'), 'matches' => ['prices']],
                ['label' => 'Sell', 'icon' => 'advisor', 'path' => route('sell-calculator'), 'matches' => ['sell-calculator']],
                ['label' => 'Planner', 'icon' => 'planner', 'path' => route('planting-planner'), 'matches' => ['planting-planner']],
                ['label' => 'Login', 'icon' => 'login', 'path' => route('login'), 'matches' => ['login', 'register', 'forgot-password', 'reset-password/*']],
            ],
        };
        $initials = auth()->check()
            ? collect(explode(' ', auth()->user()->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('')
            : null;
    @endphp

    <div class="app-shell">
        <header class="site-header">
            <div class="mx-auto flex h-[72px] max-w-[1440px] items-center gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="brand-lockup" aria-label="RMAIS home">
                    <span class="brand-mark"><x-icon name="sprout" class="h-6 w-6" /></span>
                    <span class="min-w-0">
                        <span class="block text-[15px] font-extrabold tracking-[-0.02em] text-on-surface dark:text-white">RMAIS</span>
                        <span class="hidden truncate text-[11px] font-medium text-on-surface-variant dark:text-[#aebdb3] sm:block">Rice Market Intelligence</span>
                    </span>
                </a>

                <nav class="ml-4 hidden flex-1 items-center justify-center gap-1 lg:flex" aria-label="Primary navigation">
                    @foreach ($navItems as $item)
                        @php
                            $active = collect($item['matches'])->contains(fn ($match) => $match === '/' ? request()->is('/') : request()->is($match));
                        @endphp
                        <a class="desktop-nav-link {{ $active ? 'desktop-nav-link-active' : '' }}" href="{{ $item['path'] }}" @if ($active) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" class="h-4 w-4" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="ml-auto flex items-center gap-2">
                    <form method="POST" action="{{ route('language.update') }}">
                        @csrf
                        <label class="sr-only" for="site-locale">Language</label>
                        <select class="h-10 rounded-xl border border-outline-variant bg-white px-2 text-xs font-bold text-on-surface-variant dark:border-white/10 dark:bg-white/[0.05] dark:text-[#c9d6cd]" id="site-locale" name="locale" onchange="this.form.submit()" title="Language">
                            <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                            <option value="fil" @selected(app()->getLocale() === 'fil')>FIL</option>
                        </select>
                    </form>
                    @auth
                        <div class="user-chip hidden sm:flex">
                            <span class="user-avatar">{{ $initials }}</span>
                            <span class="min-w-0">
                                <span class="block max-w-32 truncate text-xs font-bold">{{ auth()->user()->name }}</span>
                                <span class="block text-[10px] capitalize text-on-surface-variant dark:text-[#aebdb3]">{{ str_replace('_', ' ', $role) }}</span>
                            </span>
                        </div>
                    @endauth
                    <button class="icon-button" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
                        <x-icon name="moon" class="h-[18px] w-[18px]" data-theme-moon />
                        <x-icon name="sun" class="hidden h-[18px] w-[18px]" data-theme-sun />
                        <span class="sr-only" data-theme-label>Dark mode</span>
                    </button>
                    @auth
                        <form class="hidden lg:block" method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="icon-button" type="submit" aria-label="Logout" title="Logout"><x-icon name="logout" class="h-[18px] w-[18px]" /></button>
                        </form>
                    @endauth
                </div>
            </div>
        </header>

        <main id="main-content" class="page-frame screen-pad py-6 sm:py-8" tabindex="-1">
            <div class="notice-warning mb-5" data-connectivity role="status" hidden>
                <div class="flex items-start gap-3"><x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0" /><span>You are offline. A saved public price page may be shown; always check its update date before selling.</span></div>
            </div>

            @if (session('status'))
                <div class="notice-success mb-5" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="notice-error mb-5" role="alert" tabindex="-1" data-error-summary>
                    <p class="font-bold">Please correct the following information:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="hidden border-t border-outline-variant/60 bg-white/40 lg:block dark:bg-white/[0.02]">
            <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-4 px-8 py-5 text-xs text-on-surface-variant dark:text-[#aebdb3]">
                <span>RMAIS · M'lang, North Cotabato</span>
                <span>Explainable decision support for rice-market monitoring</span>
            </div>
        </footer>

        <nav class="mobile-nav lg:hidden" aria-label="Mobile navigation">
            <div class="mx-auto flex max-w-xl gap-1 px-2 py-2">
                @foreach ($navItems as $item)
                    @php
                        $active = collect($item['matches'])->contains(fn ($match) => $match === '/' ? request()->is('/') : request()->is($match));
                    @endphp
                    <a class="mobile-nav-link {{ $active ? 'mobile-nav-link-active' : '' }}" href="{{ $item['path'] }}" @if ($active) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" class="h-5 w-5" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
                @auth
                    <form class="min-w-0 flex-1" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="mobile-nav-link w-full" type="submit"><x-icon name="logout" class="h-5 w-5" /><span>Logout</span></button>
                    </form>
                @endauth
            </div>
        </nav>
    </div>
</body>
</html>

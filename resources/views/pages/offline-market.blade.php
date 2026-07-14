<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123f2d">
    <meta name="robots" content="noindex">
    <title>{{ $title }} - RMAIS</title>
    <style>
        :root { color-scheme: light dark; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f6f1; color: #172019; }
        main { width: min(42rem, 100%); margin: 0 auto; padding: 1rem 1rem 2rem; }
        header { border-radius: 1.5rem; padding: 1.25rem; background: #123f2d; color: #fff; }
        h1 { margin: .5rem 0; font-size: 1.75rem; line-height: 1.15; }
        p { margin: 0; line-height: 1.55; }
        .eyebrow { color: #f3c35d; font-size: .75rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
        .warning { margin-top: 1rem; border: 1px solid #e5b64e; border-radius: 1rem; padding: .9rem; background: #fff4d6; color: #624000; font-size: .875rem; }
        .list { display: grid; gap: .75rem; margin-top: 1rem; }
        article { border: 1px solid #d8e1d9; border-radius: 1.25rem; padding: 1rem; background: #fffefa; }
        .row { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
        h2 { margin: 0; font-size: 1rem; }
        .price { font-size: 1.5rem; font-weight: 800; white-space: nowrap; }
        .meta { margin-top: .5rem; color: #617066; font-size: .8rem; }
        .source { display: flex; justify-content: space-between; gap: .75rem; margin-top: .6rem; border-top: 1px solid #d8e1d9; padding-top: .6rem; font-size: .8rem; }
        button { width: 100%; min-height: 2.75rem; margin-top: 1rem; border: 0; border-radius: .9rem; background: #123f2d; color: #fff; font-weight: 800; }
        @media (prefers-color-scheme: dark) {
            body { background: #0c1712; color: #edf5ef; }
            article { border-color: #354035; background: #17251d; }
            .source { border-color: #354035; }
            .meta { color: #c7cdc3; }
            .warning { border-color: #805f1a; background: #34270c; color: #ffe29c; }
        }
    </style>
</head>
<body>
    <main>
        <header>
            <p class="eyebrow">Offline public snapshot</p>
            <h1>Saved public palay prices</h1>
            <p>{{ $location }} &middot; Snapshot refreshed {{ $generatedAt->format('M j, Y g:i A') }}</p>
        </header>

        <div class="warning">
            You are viewing an identity-free saved snapshot. Confirm each price and update date with the buyer before selling.
            @if ($hasDemoData) These values are demonstration data and must not be used for a real transaction. @endif
        </div>

        <section class="list" aria-label="Saved palay prices">
            @forelse ($prices as $price)
                <article>
                    <div class="row">
                        <div><h2>{{ $price['name'] }}</h2><p class="meta">{{ $price['source_count'] }} verified source{{ $price['source_count'] === 1 ? '' : 's' }} &middot; {{ $price['coverage'] }} coverage</p></div>
                        <div class="price">&#8369;{{ number_format($price['price'], 2) }}<small>/kg</small></div>
                    </div>
                    <p class="meta">Market observation date: {{ $price['recorded_on']->format('M j, Y') }} &middot; {{ $price['trend'] }}</p>
                    @foreach ($price['sources'] as $source)
                        <p class="source"><span>{{ $source['name'] }} &middot; {{ $source['barangay'] }}</span><strong>&#8369;{{ number_format($source['price'], 2) }}</strong></p>
                    @endforeach
                </article>
            @empty
                <article><h2>No saved verified prices</h2><p class="meta">Reconnect after the next verified field collection.</p></article>
            @endforelse
        </section>

        <button type="button" onclick="location.href='/prices?category=palay'">Reconnect and refresh prices</button>
    </main>
</body>
</html>

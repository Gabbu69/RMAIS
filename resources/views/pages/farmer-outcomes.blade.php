@extends('layouts.app')

@section('content')
    @php
        $defaultVarietyId = old('rice_variety_id', request('rice_variety_id'));
        $defaultSourceId = old('market_source_id');
        $defaultWeight = old('weight_kg');
        $defaultPrice = old('price_per_kg');
        $defaultTransport = old('transport_cost');
        $defaultDeductions = old('other_deductions');
        $selectedRecordedWeight = $selectedDecision ? (float) $selectedDecision->recorded_weight_kg : 0;
        $selectedRemainingWeight = $selectedDecision
            ? round(max(0, (float) $selectedDecision->weight_kg - $selectedRecordedWeight), 2)
            : null;
    @endphp

    <section class="space-y-7">
        <div class="page-hero min-h-0">
            <div class="relative z-10 max-w-3xl">
                <p class="page-kicker"><x-icon name="records" class="h-4 w-4" /> {{ __('farmer.journal.hero_kicker') }}</p>
                <h1 class="hero-title text-3xl sm:text-4xl">{{ __('farmer.decisions.title') }}</h1>
                <p class="hero-copy">{{ __('farmer.journal.hero_copy') }}</p>
            </div>
        </div>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="{{ __('farmer.journal.summary') }}">
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="advisor" class="h-5 w-5" /></span>
                <p class="metric-label">{{ __('farmer.journal.saved_decisions') }}</p>
                <p class="metric-value">{{ number_format($savedDecisionCount) }}</p>
                <p class="metric-note">{{ __('farmer.journal.timestamped_estimates') }}</p>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="shield" class="h-5 w-5" /></span>
                <p class="metric-label">{{ __('farmer.journal.with_outcomes') }}</p>
                <p class="metric-value">{{ number_format($completedDecisionCount) }}</p>
                <p class="metric-note">{{ __('farmer.journal.linked_sales') }}</p>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="prices" class="h-5 w-5" /></span>
                <p class="metric-label">{{ __('farmer.journal.net_proceeds') }}</p>
                <p class="metric-value text-2xl {{ $totalNetIncome < 0 ? 'text-error dark:text-[#ffb4ab]' : '' }}">{{ $totalNetIncome < 0 ? '-' : '' }}&#8369;{{ number_format(abs($totalNetIncome), 2) }}</p>
                <p class="metric-note">{{ __('farmer.journal.across_sales') }}</p>
            </article>
        </section>

        <section id="saved-decisions" class="scroll-mt-24">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.12em] text-secondary">{{ __('farmer.journal.evidence_kicker') }}</p>
                    <h2 class="mt-1 text-2xl font-extrabold">{{ __('farmer.decisions.heading') }}</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.decisions.intro') }}</p>
                </div>
                <a class="secondary-button" href="{{ route('sell-calculator') }}">{{ __('farmer.journal.compare_buyers') }}</a>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                @forelse ($decisions as $decision)
                    @php
                        $recordedWeight = (float) ($decision->recorded_weight_kg ?? 0);
                        $actualNet = (float) ($decision->recorded_net_income ?? 0);
                        $hasOutcomes = $recordedWeight > 0;
                        $plannedNetPerKg = (float) $decision->weight_kg > 0
                            ? (float) $decision->estimated_net_income / (float) $decision->weight_kg
                            : 0;
                        $actualNetPerKg = $recordedWeight > 0 ? $actualNet / $recordedWeight : null;
                        $perKgDifference = $actualNetPerKg !== null ? $actualNetPerKg - $plannedNetPerKg : null;
                        $estimatedNet = (float) $decision->estimated_net_income;
                        $remainingWeight = round(max(0, (float) $decision->weight_kg - $recordedWeight), 2);
                        $isCovered = $remainingWeight <= 0;
                        $statusLabel = $isCovered
                            ? __('farmer.journal.plan_covered')
                            : ($hasOutcomes ? __('farmer.journal.partial_outcome') : __('farmer.decisions.awaiting'));
                        $localizedAdvice = $decision->advice_code
                            ? __('farmer.advice_actions.'.$decision->advice_code)
                            : ($decision->advice_action ?? __('farmer.journal.no_guidance'));
                        $localizedConfidence = __('farmer.confidence_levels.'.strtolower($decision->advice_confidence ?? 'unknown'));
                    @endphp
                    <article class="section-card">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <span class="chip {{ $isCovered ? 'chip-success' : ($hasOutcomes ? '' : 'chip-warning') }}">{{ $statusLabel }}</span>
                                <h3 class="mt-3 text-lg font-extrabold">{{ $decision->variety?->name }}</h3>
                                <p class="mt-1 text-sm text-on-surface-variant dark:text-[#c7cdc3]">{{ $decision->source?->name ?? __('farmer.journal.unlisted_buyer') }} &middot; {{ $decision->decided_at->translatedFormat('M j, Y g:i A') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-bold uppercase tracking-[0.1em] text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.journal.estimated_net') }}</p>
                                <p class="mt-1 text-2xl font-extrabold {{ $estimatedNet < 0 ? 'text-error dark:text-[#ffb4ab]' : 'text-primary dark:text-[#91d78a]' }}">{{ $estimatedNet < 0 ? '-' : '' }}&#8369;{{ number_format(abs($estimatedNet), 2) }}</p>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-2 text-xs sm:grid-cols-3">
                            <div class="data-point"><p class="data-point-label">{{ __('farmer.journal.planned_weight') }}</p><p class="data-point-value">{{ number_format((float) $decision->weight_kg, 2) }} kg</p></div>
                            <div class="data-point"><p class="data-point-label">{{ __('farmer.journal.evidence_price') }}</p><p class="data-point-value">&#8369;{{ number_format((float) $decision->price_per_kg, 2) }}/kg</p></div>
                            <div class="data-point"><p class="data-point-label">{{ __('farmer.journal.price_date') }}</p><p class="data-point-value">{{ $decision->evidence_date?->translatedFormat('M j, Y') ?? __('farmer.journal.unavailable') }}</p></div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <span class="chip">{{ $localizedAdvice }}</span>
                            <span class="chip">{{ __('farmer.journal.evidence_confidence', ['level' => $localizedConfidence]) }}</span>
                            @if ($decision->data_scope === 'demo')
                                <span class="chip chip-warning">{{ __('farmer.journal.demo_data') }}</span>
                            @endif
                            @if (data_get($decision->evidence_snapshot, 'chosen_offer.is_stale'))
                                <span class="chip chip-error">{{ __('farmer.journal.stale_at_save') }}</span>
                            @endif
                        </div>

                        @if ($hasOutcomes)
                            <div class="mt-4 rounded-2xl bg-[#eef7ef] p-4 dark:bg-primary/10">
                                <div class="grid gap-3 sm:grid-cols-3">
                                    <div><p class="text-xs font-bold text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.journal.recorded_weight') }}</p><p class="mt-1 font-extrabold">{{ number_format($recordedWeight, 2) }} kg</p></div>
                                    <div><p class="text-xs font-bold text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.journal.actual_net_per_kg') }}</p><p class="mt-1 font-extrabold">{{ $actualNetPerKg < 0 ? '-' : '' }}&#8369;{{ number_format(abs($actualNetPerKg), 2) }}</p></div>
                                    <div><p class="text-xs font-bold text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.journal.per_kg_difference') }}</p><p class="mt-1 font-extrabold {{ $perKgDifference >= 0 ? 'text-primary dark:text-[#91d78a]' : 'text-error dark:text-[#ffb4ab]' }}">{{ $perKgDifference >= 0 ? '+' : '-' }}&#8369;{{ number_format(abs($perKgDifference), 2) }}</p></div>
                                </div>
                                <p class="mt-3 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.journal.normalized_note') }}</p>
                            </div>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-outline-variant/70 pt-4 dark:border-white/10">
                            <div>
                                <p class="text-xs leading-5 text-on-surface-variant dark:text-[#c7cdc3]">{{ $decision->data_scope === 'demo' ? __('farmer.research.demo_excluded') : ($decision->research_consent ? __('farmer.research.shared') : __('farmer.research.private')) }}</p>
                                @if ($decision->research_consent)
                                    <form class="mt-2" method="POST" action="{{ route('farmer.decisions.research-consent.withdraw', $decision) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="link-button text-xs" type="submit">{{ __('farmer.research.withdraw') }}</button>
                                    </form>
                                @endif
                            </div>
                            @if (! $isCovered)
                                <a class="primary-button" href="{{ route('farmer.outcomes.index', ['farmer_decision_id' => $decision->id]) }}#record-outcome">{{ __('farmer.decisions.record') }} <span class="sr-only">{{ __('farmer.journal.for_buyer', ['buyer' => $decision->source?->name ?? __('farmer.journal.unlisted_buyer')]) }}</span></a>
                            @endif
                        </div>
                        @if (! $isCovered && $hasOutcomes)
                            <p class="mt-3 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.journal.remaining_weight', ['weight' => number_format($remainingWeight, 2)]) }}</p>
                        @endif
                    </article>
                @empty
                    <div class="notice-warning lg:col-span-2">
                        <div class="flex items-start gap-3"><x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0" /><div><p class="font-bold">{{ __('farmer.decisions.empty') }}</p><p class="mt-1 text-sm">{{ __('farmer.journal.empty_help') }}</p></div></div>
                    </div>
                @endforelse
            </div>
            <div class="mt-4">{{ $decisions->fragment('saved-decisions')->links() }}</div>
        </section>

        <section id="record-outcome" class="section-card space-y-5 scroll-mt-24">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[0.12em] text-secondary">{{ __('farmer.journal.actual_result') }}</p>
                <h2 class="mt-1 text-2xl font-extrabold">{{ __('farmer.outcomes.heading') }}</h2>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.outcomes.intro') }}</p>
            </div>

            @if ($selectedDecision)
                <div class="notice-success">
                    <div class="flex items-start gap-3">
                        <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0" />
                        <div>
                            <p class="font-extrabold">{{ __('farmer.journal.linked_title', ['date' => $selectedDecision->decided_at->translatedFormat('M j, Y')]) }}</p>
                            <p class="mt-1 text-sm">{{ __('farmer.journal.linked_copy', [
                                'buyer' => $selectedDecision->source?->name ?? __('farmer.journal.unlisted_buyer'),
                                'weight' => number_format((float) $selectedDecision->weight_kg, 2),
                                'price' => number_format((float) $selectedDecision->price_per_kg, 2),
                                'transport' => number_format((float) $selectedDecision->transport_cost, 2),
                                'deductions' => number_format((float) $selectedDecision->other_deductions, 2),
                                'net' => number_format((float) $selectedDecision->estimated_net_income, 2),
                            ]) }}</p>
                            @if ($selectedRecordedWeight > 0)
                                <p class="mt-2 text-xs font-bold">{{ __('farmer.journal.remaining_weight', ['weight' => number_format($selectedRemainingWeight, 2)]) }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="notice-warning text-sm">{{ __('farmer.journal.unlinked_warning') }}</div>
            @endif

            <form class="space-y-4" method="POST" action="{{ route('farmer.outcomes.store') }}">
                @csrf
                @if ($selectedDecision)
                    <input type="hidden" name="farmer_decision_id" value="{{ $selectedDecision->id }}">
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <span class="text-sm font-bold" id="outcome-rice-variety-label">{{ __('farmer.journal.palay_type') }}</span>
                        @if ($selectedDecision)
                            <input type="hidden" name="rice_variety_id" value="{{ $selectedDecision->rice_variety_id }}">
                            <span class="form-control mt-2 flex items-center">{{ $selectedDecision->variety?->name }}</span>
                        @else
                            <select class="form-control mt-2 @error('rice_variety_id') !border-error @enderror" id="outcome-rice-variety" name="rice_variety_id" aria-labelledby="outcome-rice-variety-label" aria-invalid="{{ $errors->has('rice_variety_id') ? 'true' : 'false' }}" @error('rice_variety_id') aria-describedby="outcome-rice-variety-error" @enderror required>
                                @foreach ($varieties as $variety)
                                    <option value="{{ $variety->id }}" @selected($defaultVarietyId == $variety->id)>{{ $variety->name }}</option>
                                @endforeach
                            </select>
                            @error('rice_variety_id')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-rice-variety-error">{{ $message }}</span>@enderror
                        @endif
                    </div>
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.journal.actual_buyer') }}</span>
                        <select class="form-control mt-2 @error('market_source_id') !border-error @enderror" id="outcome-market-source" name="market_source_id" aria-invalid="{{ $errors->has('market_source_id') ? 'true' : 'false' }}" @error('market_source_id') aria-describedby="outcome-market-source-error" @enderror>
                            <option value="">{{ __('farmer.journal.buyer_not_listed') }}</option>
                            @foreach ($sources as $source)
                                <option value="{{ $source->id }}" @selected($defaultSourceId == $source->id)>{{ $source->name }} &mdash; {{ $source->barangay }}{{ $source->is_active ? '' : ' · '.__('farmer.journal.inactive_source') }}</option>
                            @endforeach
                        </select>
                        @error('market_source_id')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-market-source-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.journal.sale_date') }}</span>
                        <input class="form-control mt-2 @error('sold_on') !border-error @enderror" id="outcome-sold-on" type="date" name="sold_on" min="{{ $selectedDecision?->decided_at?->toDateString() ?? now()->subYears(2)->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('sold_on', now()->toDateString()) }}" aria-invalid="{{ $errors->has('sold_on') ? 'true' : 'false' }}" @error('sold_on') aria-describedby="outcome-sold-on-error" @enderror required>
                        @error('sold_on')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-sold-on-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.journal.actual_weight') }}</span>
                        <input class="form-control mt-2 @error('weight_kg') !border-error @enderror" id="outcome-weight" type="number" name="weight_kg" min="{{ $selectedDecision ? '0.01' : '1' }}" max="{{ $selectedRemainingWeight ?? 100000 }}" step="0.01" inputmode="decimal" value="{{ $defaultWeight }}" aria-invalid="{{ $errors->has('weight_kg') ? 'true' : 'false' }}" @error('weight_kg') aria-describedby="outcome-weight-error" @enderror required>
                        @error('weight_kg')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-weight-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.journal.actual_price') }}</span>
                        <input class="form-control mt-2 @error('price_per_kg') !border-error @enderror" id="outcome-price" type="number" name="price_per_kg" min="1" max="500" step="0.01" inputmode="decimal" value="{{ $defaultPrice }}" aria-invalid="{{ $errors->has('price_per_kg') ? 'true' : 'false' }}" @error('price_per_kg') aria-describedby="outcome-price-error" @enderror required>
                        @error('price_per_kg')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-price-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.journal.actual_transport') }}</span>
                        <input class="form-control mt-2 @error('transport_cost') !border-error @enderror" id="outcome-transport" type="number" name="transport_cost" min="0" max="1000000" step="0.01" inputmode="decimal" value="{{ $defaultTransport }}" aria-invalid="{{ $errors->has('transport_cost') ? 'true' : 'false' }}" aria-describedby="outcome-transport-help{{ $errors->has('transport_cost') ? ' outcome-transport-error' : '' }}" required>
                        <span class="mt-1 block text-xs text-on-surface-variant dark:text-[#c7cdc3]" id="outcome-transport-help">{{ __('farmer.journal.enter_zero_if_none') }}</span>
                        @error('transport_cost')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-transport-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.journal.actual_deductions') }}</span>
                        <input class="form-control mt-2 @error('other_deductions') !border-error @enderror" id="outcome-deductions" type="number" name="other_deductions" min="0" max="1000000" step="0.01" inputmode="decimal" value="{{ $defaultDeductions }}" aria-invalid="{{ $errors->has('other_deductions') ? 'true' : 'false' }}" aria-describedby="outcome-deductions-help{{ $errors->has('other_deductions') ? ' outcome-deductions-error' : '' }}" required>
                        <span class="mt-1 block text-xs text-on-surface-variant dark:text-[#c7cdc3]" id="outcome-deductions-help">{{ __('farmer.journal.enter_zero_if_none') }}</span>
                        @error('other_deductions')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-deductions-error">{{ $message }}</span>@enderror
                    </label>
                    @if ($selectedDecision)
                        <label class="block">
                            <span class="text-sm font-bold">{{ __('farmer.journal.followed_advice') }}</span>
                            <select class="form-control mt-2 @error('followed_advice') !border-error @enderror" id="outcome-followed-advice" name="followed_advice" aria-invalid="{{ $errors->has('followed_advice') ? 'true' : 'false' }}" @error('followed_advice') aria-describedby="outcome-followed-advice-error" @enderror>
                                <option value="unsure">{{ __('farmer.journal.unsure') }}</option>
                                <option value="1" @selected(old('followed_advice') === '1')>{{ __('farmer.journal.yes') }}</option>
                                <option value="0" @selected(old('followed_advice') === '0')>{{ __('farmer.journal.no') }}</option>
                            </select>
                            @error('followed_advice')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-followed-advice-error">{{ $message }}</span>@enderror
                        </label>
                    @endif
                </div>
                <label class="block">
                    <span class="text-sm font-bold">{{ __('farmer.journal.notes') }}</span>
                    <textarea class="form-control mt-2 @error('notes') !border-error @enderror" id="outcome-notes" name="notes" maxlength="1000" placeholder="{{ __('farmer.journal.notes_placeholder') }}" aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}" @error('notes') aria-describedby="outcome-notes-error" @enderror>{{ old('notes') }}</textarea>
                    @error('notes')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-notes-error">{{ $message }}</span>@enderror
                </label>
                @if ($selectedDecision)
                    <label class="flex items-start gap-3 rounded-2xl bg-surface-container-low p-4 text-sm leading-6 text-on-surface-variant dark:bg-white/[0.03] dark:text-[#c7cdc3]">
                        <input class="mt-1 h-5 w-5 shrink-0 rounded border-outline-variant text-primary @error('decision_preceded_sale') !border-error @enderror" id="outcome-pre-sale-attestation" type="checkbox" name="decision_preceded_sale" value="1" aria-invalid="{{ $errors->has('decision_preceded_sale') ? 'true' : 'false' }}" @error('decision_preceded_sale') aria-describedby="outcome-pre-sale-attestation-error" @enderror @checked(old('decision_preceded_sale')) required>
                        <span><strong class="text-on-surface dark:text-white">{{ __('farmer.journal.attestation_title') }}</strong><br>{{ __('farmer.journal.attestation_copy') }}@error('decision_preceded_sale')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="outcome-pre-sale-attestation-error">{{ $message }}</span>@enderror</span>
                    </label>
                @endif
                <button class="primary-button w-full" type="submit">{{ __('farmer.journal.save_outcome') }}</button>
            </form>
        </section>

        <section id="recorded-sales" class="scroll-mt-24">
            <div class="mb-3">
                <p class="text-xs font-extrabold uppercase tracking-[0.12em] text-secondary">{{ __('farmer.journal.recorded_evidence') }}</p>
                <h2 class="mt-1 text-2xl font-extrabold">{{ __('farmer.journal.sale_history') }}</h2>
            </div>
            <div class="space-y-3">
                @forelse ($outcomes as $outcome)
                    @php
                        $expectedNetPerKg = $outcome->decision && (float) $outcome->decision->weight_kg > 0
                            ? (float) $outcome->decision->estimated_net_income / (float) $outcome->decision->weight_kg
                            : null;
                        $actualNetPerKg = (float) $outcome->weight_kg > 0
                            ? (float) $outcome->net_income / (float) $outcome->weight_kg
                            : null;
                        $outcomeDifference = $expectedNetPerKg !== null ? $actualNetPerKg - $expectedNetPerKg : null;
                        $isVoided = $outcome->voided_at !== null;
                        $costsConfirmed = (bool) $outcome->costs_confirmed;
                        $outcomeAdvice = match (true) {
                            $outcome->decision === null => __('farmer.journal.not_saved_then'),
                            filled($outcome->decision->advice_code) => __('farmer.advice_actions.'.$outcome->decision->advice_code),
                            default => $outcome->advice_action ?? __('farmer.journal.no_guidance'),
                        };
                        $isDemoEvidence = $outcome->decision?->data_scope === 'demo' || $outcome->actual_source_data_scope === 'demo';
                        $researchUse = $isVoided || ! $costsConfirmed || $isDemoEvidence
                            ? __('farmer.journal.excluded')
                            : ($outcome->decision?->research_consent ? __('farmer.journal.opted_in') : __('farmer.journal.private'));
                        $outcomeNet = (float) $outcome->net_income;
                    @endphp
                    <article class="section-card">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-extrabold">{{ $outcome->variety?->name }}</h3>
                                    <span class="chip {{ $outcome->decision ? 'chip-success' : '' }}">{{ $outcome->decision ? __('farmer.journal.linked_comparison') : __('farmer.journal.unlinked_sale') }}</span>
                                    @if ($isVoided)<span class="chip chip-error">{{ __('farmer.journal.voided') }}</span>@endif
                                    @if (! $costsConfirmed)<span class="chip chip-warning">{{ __('farmer.journal.costs_unconfirmed') }}</span>@endif
                                    @if ($isDemoEvidence)<span class="chip chip-warning">{{ __('farmer.journal.demo_data') }}</span>@endif
                                </div>
                                <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $outcome->source?->name ?? __('farmer.journal.unlisted_buyer') }} &middot; {{ $outcome->sold_on->translatedFormat('M j, Y') }}</p>
                            </div>
                            <p class="text-xl font-extrabold {{ $isVoided ? 'text-on-surface-variant line-through dark:text-[#c7cdc3]' : ($outcomeNet < 0 ? 'text-error dark:text-[#ffb4ab]' : 'text-primary dark:text-[#91d78a]') }}">{{ $outcomeNet < 0 ? '-' : '' }}&#8369;{{ number_format(abs($outcomeNet), 2) }} {{ __('farmer.journal.net') }}</p>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                            <div class="data-point"><p class="data-point-label">{{ __('farmer.journal.weight') }}</p><p class="data-point-value">{{ number_format((float) $outcome->weight_kg, 2) }} kg</p></div>
                            <div class="data-point"><p class="data-point-label">{{ __('farmer.journal.actual_price_short') }}</p><p class="data-point-value">&#8369;{{ number_format((float) $outcome->price_per_kg, 2) }}</p></div>
                            <div class="data-point"><p class="data-point-label">{{ __('farmer.journal.advice_then') }}</p><p class="data-point-value">{{ $outcomeAdvice }}</p></div>
                            <div class="data-point"><p class="data-point-label">{{ __('farmer.journal.research_use') }}</p><p class="data-point-value">{{ $researchUse }}</p></div>
                        </div>
                        @if ($outcome->decision && ! $isVoided && $costsConfirmed)
                            <div class="mt-4 grid gap-3 rounded-2xl bg-surface-container-low p-4 text-sm dark:bg-white/[0.03] sm:grid-cols-3">
                                <p><span class="font-bold">{{ __('farmer.journal.expected_net_per_kg') }}</span><br>{{ $expectedNetPerKg < 0 ? '-' : '' }}&#8369;{{ number_format(abs($expectedNetPerKg), 2) }}</p>
                                <p><span class="font-bold">{{ __('farmer.journal.actual_net_per_kg') }}</span><br>{{ $actualNetPerKg < 0 ? '-' : '' }}&#8369;{{ number_format(abs($actualNetPerKg), 2) }}</p>
                                <p class="font-extrabold {{ $outcomeDifference >= 0 ? 'text-primary dark:text-[#91d78a]' : 'text-error dark:text-[#ffb4ab]' }}">{{ __('farmer.journal.difference') }}<br>{{ $outcomeDifference >= 0 ? '+' : '-' }}&#8369;{{ number_format(abs($outcomeDifference), 2) }}/kg</p>
                            </div>
                        @endif
                        @if ($isVoided)
                            <div class="notice-warning mt-4 text-sm">
                                <div><p class="font-bold">{{ __('farmer.journal.voided_excluded') }}</p><p class="mt-1">{{ $outcome->void_reason }}</p><p class="mt-1 text-xs">{{ $outcome->voided_at->translatedFormat('M j, Y g:i A') }}</p></div>
                            </div>
                        @else
                            @if (! $costsConfirmed)
                                <div class="notice-warning mt-4 text-sm">{{ __('farmer.journal.costs_unconfirmed_help') }}</div>
                            @endif
                            <details class="mt-4 rounded-2xl border border-outline-variant/70 p-4 dark:border-white/10" @if ((int) old('voiding_outcome_id') === $outcome->id) open @endif>
                                <summary class="cursor-pointer text-sm font-bold">{{ __('farmer.journal.correct_outcome') }}</summary>
                                <p class="mt-2 text-xs leading-5 text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.journal.void_help') }}</p>
                                <form class="mt-3 space-y-3" method="POST" action="{{ route('farmer.outcomes.void', $outcome) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="voiding_outcome_id" value="{{ $outcome->id }}">
                                    <label class="block">
                                        <span class="text-xs font-bold">{{ __('farmer.journal.void_reason') }}</span>
                                        <textarea class="form-control mt-2 @if ((int) old('voiding_outcome_id') === $outcome->id && $errors->has('void_reason')) !border-error @endif" name="void_reason" minlength="10" maxlength="500" aria-invalid="{{ (int) old('voiding_outcome_id') === $outcome->id && $errors->has('void_reason') ? 'true' : 'false' }}" @if ((int) old('voiding_outcome_id') === $outcome->id && $errors->has('void_reason')) aria-describedby="void-outcome-{{ $outcome->id }}-error" @endif required>{{ (int) old('voiding_outcome_id') === $outcome->id ? old('void_reason') : '' }}</textarea>
                                        @if ((int) old('voiding_outcome_id') === $outcome->id)@error('void_reason')<span class="mt-2 block text-xs font-semibold text-error dark:text-[#ffb4ab]" id="void-outcome-{{ $outcome->id }}-error">{{ $message }}</span>@enderror @endif
                                    </label>
                                    <button class="secondary-button" type="submit">{{ __('farmer.journal.void_outcome') }}</button>
                                </form>
                            </details>
                        @endif
                    </article>
                @empty
                    <div class="notice-warning">{{ __('farmer.journal.no_sales') }}</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $outcomes->fragment('recorded-sales')->links() }}</div>
        </section>
    </section>
@endsection

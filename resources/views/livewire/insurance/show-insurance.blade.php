<div
    class="app-page app-insurance-detail"
    x-data="{
        loading: false,
        filterPanelOpen: false,
        pendingActiveEvaluationFilterAlert: null,
        async loadMore() {
            if (this.loading) return;
            const y = window.scrollY;
            this.loading = true;
            try {
                await $wire.loadMore();
                requestAnimationFrame(() => window.scrollTo({ top: y, left: 0, behavior: 'instant' }));
            } finally {
                this.loading = false;
            }
        },
        handleFilterPanelState(detail) {
            this.filterPanelOpen = !!detail?.open && !detail?.isDesktop;

            if (!this.filterPanelOpen) {
                this.flushPendingActiveEvaluationFilterAlert();
            }
        },
        handleActiveEvaluationFilterAlert(detail) {
            if (!detail?.active) {
                this.pendingActiveEvaluationFilterAlert = null;
                return;
            }

            const payload = {
                type: detail.type || 'info',
                title: detail.title || 'Information',
                text: detail.message || detail.text || '',
            };

            if (this.filterPanelOpen && !$store.nav.isScreenXl) {
                this.pendingActiveEvaluationFilterAlert = payload;
                return;
            }

            this.showActiveEvaluationFilterAlert(payload);
        },
        flushPendingActiveEvaluationFilterAlert() {
            if (!this.pendingActiveEvaluationFilterAlert) return;

            const payload = this.pendingActiveEvaluationFilterAlert;
            this.pendingActiveEvaluationFilterAlert = null;
            this.showActiveEvaluationFilterAlert(payload);
        },
        showActiveEvaluationFilterAlert(payload) {
            window.dispatchEvent(new CustomEvent('swal:toast', {
                detail: {
                    type: payload.type,
                    title: payload.title,
                    text: payload.text,
                },
            }));
        }
    }"
    x-on:filter-panel-state.window="handleFilterPanelState($event.detail)"
    x-on:active-evaluation-filter-alert.window="handleActiveEvaluationFilterAlert($event.detail)"
>
    @section('title', trim($insurance->name))
    @section('customPageHeader', 'true')

    @php($showReviews = $publishedRatingsCount > 0 || $this->isFiltered)

    <div class="app-shell">
        <header class="insurance-profile" aria-labelledby="insurance-profile-title">
            <div class="insurance-profile-copy">
                <a class="insurance-profile-back" href="{{ route('insurances') }}">
                    <i class="fal fa-arrow-left" aria-hidden="true"></i>
                    Alle Versicherungen
                </a>
                <div class="insurance-profile-identity">
                    <h1 id="insurance-profile-title" class="app-heading">{{ $insurance->name }}</h1>
                    @if ($insurance->logo)
                        <div class="insurance-profile-brand">
                            <div class="insurance-profile-logo">
                                <img src="{{ asset('storage/' . $insurance->logo) }}" alt="" decoding="async">
                            </div>
                            <x-insurance.insurance-logo-disclaim
                                buttonClass="insurance-profile-logo-info"
                                panelClass="app-panel z-50 w-64 !p-3 text-sm text-[var(--ink)]"
                            />
                        </div>
                    @elseif (filled($insurance->initials))
                        <span class="insurance-profile-initials" aria-hidden="true"
                              style="background-color: {{ $insurance->style['bg_color'] ?? '#eee' }}; color: {{ $insurance->style['font_color'] ?? '#333' }}; border-color: {{ $insurance->style['border_color'] ?? '#ccc' }};">
                            {{ strtoupper(substr($insurance->initials, 0, 8)) }}
                        </span>
                    @endif
                </div>
                @if (filled($insurance->description))
                    <p>{{ $insurance->description }}</p>
                @endif
            </div>

            <section class="insurance-overview" aria-labelledby="insurance-overview-title">
                <h2 id="insurance-overview-title" class="sr-only">Regulierung im Überblick</h2>
                <p class="insurance-overview-scope">
                    {{ !empty($selectedInsuranceTypefilter) || !empty($selectedInsuranceSubTypefilter)
                        ? 'Für die ausgewählten Versicherungssparten'
                        : 'Über alle Versicherungssparten' }}
                </p>
                <dl class="insurance-metrics">
                    <div class="insurance-metric">
                        <dt><span aria-hidden="true">Ø Regulierung</span><span class="sr-only">Durchschnittliche Regulierungsdauer</span></dt>
                        <dd>{{ $days > 0 ? $days : '–' }} @if ($days > 0)<span>Tage</span>@endif</dd>
                    </div>
                    <div class="insurance-metric">
                        <dt>Bewertung</dt>
                        <dd>{{ $score5 !== null ? number_format($score5, 1, ',', '.') : '–' }} @if ($score5 !== null)<span>/ 5</span>@endif</dd>
                    </div>
                    <div class="insurance-metric">
                        <dt>Bewertungen</dt>
                        <dd>{{ $count }}</dd>
                    </div>
                </dl>

                @if ($showReviews)
                    <a class="app-button-secondary insurance-profile-link" href="#versicherer-bewertungen">
                        Zu den Bewertungen
                        <i class="fal fa-arrow-down" aria-hidden="true"></i>
                    </a>
                @endif
            </section>
        </header>

        <section
            class="insurance-analysis-section"
            aria-labelledby="insurance-analysis-title"
            wire:key="insurance-mobile-swiper-{{ $insurance->id }}"
            x-data="{
                swiper: null,
                active: 0,
                subTypeId: $wire.entangle('subTypeFilterSubTypeId').live,

                init() {
                    this.$nextTick(() => this.initSwiper());
                    this.$watch('subTypeId', () => this.$nextTick(() => {
                        requestAnimationFrame(() => this.swiper?.update());
                    }));
                },

                initSwiper() {
                    if (typeof Swiper === 'undefined') return;

                    this.swiper = new Swiper(this.$refs.mobileSwiper, {
                        slidesPerView: 1,
                        spaceBetween: 12,
                        speed: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 300,
                        observer: true,
                        observeParents: true,
                        on: {
                            slideChange: (slider) => this.active = slider.activeIndex,
                        },
                    });
                },

                selectSlide(index) {
                    this.swiper?.slideTo(index);
                },

                destroy() {
                    this.swiper?.destroy(true, true);
                },
            }"
        >
            <h2 id="insurance-analysis-title">Auswertung</h2>
            <div class="insurance-analysis-navigation" role="group" aria-label="Versicherungsauswertung">
                @foreach (['Übersicht', 'Scorings', 'KI-Kommentar'] as $index => $label)
                    <button type="button" class="insurance-analysis-tab"
                            aria-controls="insurance-analysis-panel-{{ $index }}"
                            x-bind:aria-pressed="active === {{ $index }} ? 'true' : 'false'"
                            x-on:click="selectSlide({{ $index }})">{{ $label }}</button>
                @endforeach
            </div>
            @if ($count > 0)
                <div class="insurance-outcomes" x-bind:class="{ 'max-md:!hidden': active !== 0 }">
                    <div class="insurance-outcomes-chart" aria-hidden="true">
                        @foreach ($regulationTypeLegend as $entry)
                            @if ($entry['count'] > 0)
                                <span style="flex-grow: {{ (int) $entry['count'] }}; background-color: {{ $entry['color'] }};"></span>
                            @endif
                        @endforeach
                    </div>
                    <ul aria-label="Ergebnisse der Schadensregulierung">
                        @foreach ($regulationTypeLegend as $entry)
                            <li>
                                <span class="insurance-outcomes-dot" style="background-color: {{ $entry['color'] }};" aria-hidden="true"></span>
                                <span><strong>{{ $entry['count'] }}</strong> {{ $entry['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="hidden md:block">
                @if ($hasDetailInsuranceRatings)
                    <div class="insurance-analysis">
                        <x-insurance.insurance-detail-insurance-ratings
                            :detailInsuranceRating="$detailInsuranceRating"
                            :insurance="$insurance"
                            :autoSummaryItems="$autoSummaryItems"
                        />
                    </div>
                @else
                    <div class="insurance-analysis-empty">
                        <i class="fal fa-info-circle" aria-hidden="true"></i>
                        <div>
                            <h3>Noch keine detaillierte Auswertung</h3>
                            <p>Für diese Versicherung liegen aktuell noch keine ausreichend bewerteten Fälle vor. Sobald erste Bewertungen eingegangen sind, wird hier eine Auswertung angezeigt.</p>
                        </div>
                    </div>
                @endif
            </div>

            <div class="insurance-mobile-analysis swiper" x-ref="mobileSwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide" id="insurance-analysis-panel-0" x-bind:inert="active !== 0 ? '' : null">
                        <div class="insurance-analysis">
                            <h3 class="insurance-analysis-title">
                                <i class="fal fa-list-check text-[var(--accent)]" aria-hidden="true"></i>
                                Kompakte Auswertung
                            </h3>
                            <ul class="mt-3 space-y-2.5">
                                @foreach ($autoSummaryItems as $item)
                                    <li class="flex items-start gap-2.5 py-1 text-sm leading-relaxed">
                                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[var(--surface-soft)] text-[var(--accent)]">
                                            <i class="fal {{ $item['icon'] ?? 'fa-check' }} text-[10px]" aria-hidden="true"></i>
                                        </span>
                                        <span>{{ $item['text'] ?? '' }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <div class="swiper-slide" id="insurance-analysis-panel-1" x-bind:inert="active !== 1 ? '' : null">
                        @if ($hasDetailInsuranceRatings)
                            <div class="insurance-analysis">
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <h3 class="insurance-analysis-title">
                                        <i class="fal fa-chart-bar text-[var(--accent)]" aria-hidden="true"></i>
                                        Scorings
                                    </h3>
                                    <span class="rounded-full bg-[var(--surface-soft)] px-2 py-0.5 text-xs text-[var(--muted)]">Ø / 5</span>
                                </div>
                                <div class="divide-y divide-[var(--line)]">
                                    @foreach ([
                                        'Dauer' => ['fa-clock', $detailInsuranceRating->speed],
                                        'Kundenservice' => ['fa-headset', $detailInsuranceRating->communication],
                                        'Fairness' => ['fa-balance-scale', $detailInsuranceRating->fairness],
                                        'Transparenz' => ['fa-eye', $detailInsuranceRating->transparency],
                                    ] as $label => [$icon, $score])
                                        <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                            <span class="flex items-center gap-2 text-sm">
                                                <i class="fal {{ $icon }} text-[var(--accent)]" aria-hidden="true"></i>
                                                {{ $label }}
                                            </span>
                                            <x-insurance.insurance-rating-stars :score="$score" size="md" />
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="insurance-analysis-empty">
                                <i class="fal fa-info-circle" aria-hidden="true"></i>
                                <div>
                                    <h3>Noch keine Auswertung</h3>
                                    <p>Sobald erste Bewertungen eingehen, erscheint hier eine Auswertung.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="swiper-slide" id="insurance-analysis-panel-2" x-bind:inert="active !== 2 ? '' : null">
                        @if ($hasDetailInsuranceRatings)
                            <div class="insurance-analysis">
                                <h3 class="insurance-analysis-title">
                                    <i class="fal fa-comment-alt text-[var(--accent)]" aria-hidden="true"></i>
                                    KI-Kommentar
                                </h3>
                                <div class="mt-3 text-sm leading-relaxed">
                                    <x-ui.read-more-typewriter
                                        :text="$detailInsuranceRating->ai_comment ?: 'Kein Kommentar vorhanden.'"
                                        limitPx="200"
                                        speed="0.5"
                                    />
                                </div>
                            </div>
                        @else
                            <div class="insurance-analysis-empty">
                                <i class="fal fa-info-circle" aria-hidden="true"></i>
                                <div>
                                    <h3>Noch keine Auswertung</h3>
                                    <p>Sobald erste Bewertungen eingehen, erscheint hier eine Auswertung.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>

    @if ($showReviews)
        <section id="versicherer-bewertungen" class="app-shell insurance-profile-reviews app-reviews-page" aria-labelledby="insurance-profile-reviews-title">
            <h2 id="insurance-profile-reviews-title">Bewertungen</h2>
            @php($reviewSortOptions = ['score_desc' => 'Beste zuerst', 'score_asc' => 'Niedrigste zuerst', 'date_desc' => 'Neueste zuerst', 'date_asc' => 'Älteste zuerst'])

            <x-filter.filter-container class="mt-4" panelTitle="Filter und Sortierung">
                <x-slot name="toolbar">
                    <x-filter.filter-search-field
                        wire:model.live.debounce.300ms="search"
                        label="Bewertungen suchen"
                        placeholder="Versicherungsart oder Stichwort"
                        aria-controls="insurance-review-results"
                    />
                </x-slot>

                <x-slot name="mobileReset">
                    <button type="button" wire:click="resetFilters" class="app-button-secondary min-h-11">
                        Zurücksetzen
                    </button>
                </x-slot>

                <x-slot name="filters">
                    <div class="app-review-filters">
                        <div role="group" aria-labelledby="insurance-review-types-label">
                            <div id="insurance-review-types-label" class="app-review-control-label">Versicherungssparten</div>
                            <x-filter.filter-dropdown-checkbox wire:model.live="selectedInsuranceTypefilter" :options="$insuranceTypes" />
                        </div>
                        <div role="group" aria-labelledby="insurance-review-subtypes-label">
                            <div id="insurance-review-subtypes-label" class="app-review-control-label">Versicherungsarten</div>
                            <div wire:key="insurance-subtype-filter-{{ collect($insuranceSubTypes)->pluck('id')->implode('-') }}">
                                <x-filter.filter-dropdown-checkbox wire:model.live="selectedInsuranceSubTypefilter" :options="$insuranceSubTypes" />
                            </div>
                        </div>
                        <div>
                            <label for="insurance-review-min-score" class="app-review-control-label">Mindestbewertung</label>
                            <select id="insurance-review-min-score" wire:model.live="minAvgScore" class="app-review-select app-control">
                                <option value="">Alle Bewertungen</option>
                                <option value=".1">Ab 0,5 Sternen</option>
                                <option value=".2">Ab 1 Stern</option>
                                <option value=".4">Ab 2 Sternen</option>
                                <option value=".6">Ab 3 Sternen</option>
                                <option value=".8">Ab 4 Sternen</option>
                                <option value=".9">Ab 4,5 Sternen</option>
                            </select>
                        </div>
                        <div class="min-[1180px]:hidden">
                            <label for="insurance-review-mobile-sort" class="app-review-control-label">Sortierung</label>
                            <select id="insurance-review-mobile-sort" wire:model.live="sort" class="app-review-select app-control">
                                @foreach ($reviewSortOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="hidden min-[1180px]:block">
                            <button type="button" wire:click="resetFilters" class="app-button-secondary min-h-11 w-full">
                                Filter zurücksetzen
                            </button>
                        </div>
                    </div>
                </x-slot>

                <x-slot name="listContent">
                    <div class="app-review-results">
                        <p aria-live="polite" class="app-review-result-count">
                            <strong>{{ number_format($claimRatings->total(), 0, ',', '.') }}</strong>
                            {{ $claimRatings->total() === 1 ? 'Bewertung' : 'Bewertungen' }}
                        </p>
                        <span class="text-sm text-[var(--muted)] min-[1180px]:hidden">{{ $reviewSortOptions[$sort] ?? $reviewSortOptions['score_desc'] }}</span>
                        <label class="app-review-sort max-[1179px]:hidden">
                            <span class="sr-only">Bewertungen sortieren</span>
                            <select wire:model.live="sort" class="app-review-select app-control">
                                @foreach ($reviewSortOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div id="insurance-review-results" class="app-review-grid">
                        @forelse ($claimRatings as $claimRating)
                            <div class="min-w-0" wire:key="insurance-review-{{ $claimRating->id }}">
                                <x-claim-rating.claim-rating-card :rating="$claimRating" :showInsurance="false" />
                            </div>
                        @empty
                            <div class="app-review-empty">
                                <p>Keine Bewertungen gefunden.</p>
                                @if ($this->isFiltered)
                                    <button type="button" wire:click="resetFilters" class="app-button-secondary min-h-11 px-4">
                                        Filter zurücksetzen
                                    </button>
                                @endif
                            </div>
                        @endforelse
                    </div>

                    @if ($claimRatings->hasMorePages())
                        <div class="mt-7 text-center">
                            <button
                                type="button"
                                class="app-button-secondary min-h-12 px-6"
                                x-on:click="loadMore()"
                                :aria-disabled="String(loading)"
                                aria-controls="insurance-review-results"
                            >
                                <span x-show="!loading">Mehr laden</span>
                                <span x-show="loading" x-cloak>Wird geladen …</span>
                            </button>
                        </div>
                    @endif
                </x-slot>
            </x-filter.filter-container>
        </section>
    @endif
</div>

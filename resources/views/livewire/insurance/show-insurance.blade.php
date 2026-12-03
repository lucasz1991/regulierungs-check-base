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
            document.activeElement?.blur();
            await $wire.loadMore();
            requestAnimationFrame(() => {
                window.scrollTo({ top: y, left: 0, behavior: 'auto' });
                this.loading = false;
            });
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
    <div class="app-shell">
        <header class="insurance-profile" aria-labelledby="insurance-profile-title">
            <div class="insurance-profile-brand">
                @if ($insurance->logo)
                    <div class="insurance-profile-logo">
                        <img src="{{ asset('storage/' . $insurance->logo) }}"
                             alt="" decoding="async">
                    </div>
                    <x-insurance.insurance-logo-disclaim
                        button-class="insurance-profile-logo-info"
                        panel-class="app-panel z-50 w-64 !p-3 text-sm text-[var(--ink)]"
                    />
                @else
                    <span class="insurance-profile-initials" aria-hidden="true"
                          style="background-color: {{ $insurance->style['bg_color'] ?? '#eee' }}; color: {{ $insurance->style['font_color'] ?? '#333' }}; border-color: {{ $insurance->style['border_color'] ?? '#ccc' }};">
                        {{ strtoupper(substr($insurance->initials, 0, 8)) }}
                    </span>
                @endif
            </div>
            <div class="insurance-profile-copy">
                <h2 id="insurance-profile-title" class="app-heading">{{ $insurance->name }}</h2>
                @if (filled($insurance->description))
                    <p>{{ $insurance->description }}</p>
                @endif
            </div>
            @if ($publishedRatingsCount > 0)
                <a class="app-button-secondary insurance-profile-link" href="#versicherer-bewertungen">
                    Bewertungen lesen
                    <i class="fal fa-arrow-down" aria-hidden="true"></i>
                </a>
            @endif
        </header>

        <section class="insurance-overview" aria-labelledby="insurance-overview-title">
            <div class="insurance-overview-heading">
                <h2 id="insurance-overview-title">Regulierung im Überblick</h2>
                <p>
                    {{ !empty($selectedInsuranceTypefilter) || !empty($selectedInsuranceSubTypefilter)
                        ? 'Für die ausgewählten Versicherungssparten'
                        : 'Über alle Versicherungssparten' }}
                </p>
            </div>
            <div class="insurance-metrics">
                <div class="insurance-metric">
                    <dl class="insurance-metric-copy">
                        <dt>Ø Regulierungsdauer</dt>
                        <dd>{{ $days > 0 ? $days : '–' }} @if ($days > 0)<span>Tage</span>@endif</dd>
                    </dl>
                    <span class="insurance-metric-icon" aria-hidden="true"><i class="fal fa-clock"></i></span>
                </div>
                <div class="insurance-metric">
                    <dl class="insurance-metric-copy">
                        <dt>Gesamtbewertung</dt>
                        <dd>{{ $score5 !== null ? number_format($score5, 1, ',', '.') : '–' }} @if ($score5 !== null)<span>/ 5</span>@endif</dd>
                    </dl>
                    <span class="insurance-metric-icon is-score" aria-hidden="true"><i class="fal fa-star"></i></span>
                </div>
                <div class="insurance-metric">
                    <dl class="insurance-metric-copy">
                        <dt>Bewertungen</dt>
                        <dd>{{ $count }}</dd>
                    </dl>
                    <span class="insurance-metric-icon" aria-hidden="true"><i class="fal fa-comments"></i></span>
                </div>
            </div>
            @if ($count > 0)
                <div class="insurance-outcomes">
                    <span class="insurance-outcomes-chart" style="--insurance-outcomes-gradient: {{ $countDonutGradient }};" aria-hidden="true"></span>
                    <ul>
                        @foreach ($regulationTypeLegend as $entry)
                            <li>
                                <span class="insurance-outcomes-dot" style="background-color: {{ $entry['color'] }};" aria-hidden="true"></span>
                                <strong>{{ $entry['count'] }}</strong> {{ $entry['label'] }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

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

        <div
            class="insurance-mobile-analysis md:hidden"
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
            <div class="insurance-analysis-navigation" role="group" aria-label="Versicherungsauswertung">
                @foreach (['Auswertung', 'Scorings', 'KI-Kommentar'] as $index => $label)
                    <button type="button" class="insurance-analysis-tab"
                            aria-controls="insurance-analysis-panel-{{ $index }}"
                            x-bind:aria-pressed="active === {{ $index }} ? 'true' : 'false'"
                            x-on:click="selectSlide({{ $index }})">{{ $label }}</button>
                @endforeach
            </div>
            <div class="swiper" x-ref="mobileSwiper">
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
        </div>
    </div>

    @if ($publishedRatingsCount > 0)
        <section id="versicherer-bewertungen" class="app-shell insurance-profile-reviews" aria-labelledby="insurance-profile-reviews-title">
            <h2 id="insurance-profile-reviews-title">
                Bewertungen
                <span>{{ $publishedRatingsCount }}</span>
            </h2>
                <x-filter.filter-container>
                    <x-slot name="filters">
                        <div class="p-2 mb-2">
                            <x-filter.filter-search-field wire:model.live="search" :label="'Suche'"/>
                        </div>
                        <div class="p-2 mb-2">
                            <label class="text-sm text-[var(--muted)] px-2  mb-1 flex justify-left space-x-2 align-middle content-center">
                                <svg class="w-4 stroke-current stroke-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M10 18h4" />
                                </svg>
                                <span>Typen:</span>
                            </label>
                            <x-filter.filter-dropdown-checkbox wire:model.live="selectedInsuranceTypefilter" :options="$insuranceTypes" />
                        </div>
                        <div class="p-2 mb-2">
                            <label class="text-sm text-[var(--muted)] px-2  mb-1 flex justify-left space-x-2 align-middle content-center">
                                <svg class="w-4 stroke-current stroke-2" fill="currentColor" xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 50 50">
                                    <path d="M 20 3 C 18.355469 3 17 4.355469 17 6 L 17 9 L 3 9 C 1.355469 9 0 10.355469 0 12 L 0 26.8125 C -0.0078125 26.875 -0.0078125 26.9375 0 27 L 0 44 C 0 45.644531 1.355469 47 3 47 L 47 47 C 48.644531 47 50 45.644531 50 44 L 50 12 C 50 10.355469 48.644531 9 47 9 L 33 9 L 33 6 C 33 4.355469 31.644531 3 30 3 Z M 20 5 L 30 5 C 30.5625 5 31 5.4375 31 6 L 31 9 L 19 9 L 19 6 C 19 5.4375 19.4375 5 20 5 Z M 3 11 L 47 11 C 47.5625 11 48 11.4375 48 12 L 48 26.84375 C 48 26.875 48 26.90625 48 26.9375 L 48 27 C 48 27.5625 47.5625 28 47 28 L 3 28 C 2.4375 28 2 27.5625 2 27 C 2.007813 26.9375 2.007813 26.875 2 26.8125 L 2 12 C 2 11.4375 2.4375 11 3 11 Z M 25 22 C 23.894531 22 23 22.894531 23 24 C 23 25.105469 23.894531 26 25 26 C 26.105469 26 27 25.105469 27 24 C 27 22.894531 26.105469 22 25 22 Z M 2 29.8125 C 2.316406 29.925781 2.648438 30 3 30 L 47 30 C 47.351563 30 47.683594 29.925781 48 29.8125 L 48 44 C 48 44.5625 47.5625 45 47 45 L 3 45 C 2.4375 45 2 44.5625 2 44 Z"></path>
                                </svg>                                
                                <span>Unterarten:</span>
                            </label>
                            <div wire:key="insurance-subtype-filter-{{ collect($insuranceSubTypes)->pluck('id')->implode('-') }}">
                                <x-filter.filter-dropdown-checkbox wire:model.live="selectedInsuranceSubTypefilter"  :options="$insuranceSubTypes" />
                            </div>
                        </div>
                        <div class="p-2 mb-2">
                            <label class=" text-sm text-[var(--muted)] px-2  mb-1 flex justify-left space-x-2 align-middle content-center">
                                <svg class="w-4 h-4 stroke-current stroke-2" viewBox="0 0 20 20">
                                    <path class="stroke-current" fill="none" stroke="1" d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.37-2.448a1 1 0 00-1.176 0l-3.37 2.448c-.784.57-1.838-.197-1.54-1.118l1.286-3.957a1 1 0 00-.364-1.118L2.049 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.957z"/>
                                </svg>
                                <span>
                                    Mind. Ø Sterne
                                </span>
                            </label>
                            <select wire:model.live="minAvgScore"
                                    class="app-control min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--surface)] px-3 py-2 text-sm text-[var(--ink)]">
                                <option value="">Keine Auswahl</option>
                                <option value=".1">0,5+</option>
                                <option value=".2">1+</option>
                                <option value=".4">2+</option>
                                <option value=".6">3+</option>
                                <option value=".8">4+</option>
                                <option value=".9">4,5+</option>
                            </select>
                        </div>
                        <div class="p-2 mb-2">
                            <label class="text-sm text-[var(--muted)] px-2  mb-1 flex justify-left space-x-2 align-middle content-center">
                                <svg class="w-4 h-4" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40.2299 34.1955"><polygon  points="8.046 6.034 8.046 34.195 4.023 34.195 4.023 6.034 0 6.034 6.034 0 12.069 6.034 8.046 6.034"/><path  d="M14.0804,4.023V0H40.2299V4.023Zm0,10.0575v-4.023h20.115v4.023Zm0,20.115v-4.023h8.046v4.023Zm0-10.0575V20.115H28.1609v4.023Z"/></svg>
                                <span>Sortierung</span>
                            </label>
                            <select wire:model.live="sort"
                                    class="app-control min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--surface)] px-3 py-2 pr-8 text-sm text-[var(--ink)]">
                                <option value="score_desc">Ø Sterne ↓</option>
                                <option value="score_asc">
                                    Ø Sterne ↑
                                </option>
                                <option value="ratings_desc">Bewertungen ↓</option>
                                <option value="ratings_asc">Bewertungen ↑</option>
                            </select>
                        </div>
                        <div class="p-2">
                            <x-buttons.button-basic wire:click="resetFilters" class="app-button-secondary mt-4 w-full text-sm">
                                Filter zurücksetzen
                            </x-buttons.button-basic>
                        </div>
                    </x-slot>
                    <x-slot name="listContent">
                        @if($this->isFiltered)
                            <div class="mb-4 text-sm text-[var(--muted)]">
                                {{ $claimRatings->total() }} Bewertungen gefunden.
                            </div>
                        @endif
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($claimRatings as $claim_rating)
                                <x-claim-rating.claim-rating-card :rating="$claim_rating" />
                            @endforeach
                        </div>
                        @if($claimRatings->count() >= $perPage * $pages)
                            <div class="mt-6 text-center" wire:ignore>
                                <button
                                    type="button"
                                    class="app-button-secondary min-h-12 px-6"
                                    x-on:click.prevent="loadMore()"
                                    :disabled="loading"
                                >
                                    Mehr laden
                                </button>
                            </div>
                        @endif
                    </x-slot>
                </x-filter.filter-container>
        </section>
    @endif
</div>


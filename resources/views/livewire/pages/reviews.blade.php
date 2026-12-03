<div
    x-data="{
        loading: false,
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
        }
    }"
>
    <div class="app-page app-reviews-page">
        <div class="app-shell">
            <x-filter.filter-container>
                <x-slot name="toolbar">
                    <x-filter.filter-search-field
                        wire:model.live.debounce.300ms="search"
                        label="Bewertungen suchen"
                        placeholder="Versicherer oder Stichwort"
                        aria-controls="review-directory-results"
                    />
                </x-slot>

                <x-slot name="filters">
                    <div class="app-review-filters">
                        <div role="group" aria-labelledby="review-types-label">
                            <div id="review-types-label" class="app-review-control-label">Versicherungsarten</div>
                            <x-filter.filter-dropdown-checkbox wire:model.live="selectedInsuranceSubTypefilter" :options="$insuranceSubTypes" />
                        </div>
                        <div role="group" aria-labelledby="review-insurers-label">
                            <div id="review-insurers-label" class="app-review-control-label">Versicherer</div>
                            <x-filter.filter-dropdown-checkbox wire:model.live="selectedInsurancesfilter" :options="$insurances" />
                        </div>
                        <div>
                            <label for="review-min-score" class="app-review-control-label">Mindestbewertung</label>
                            <select id="review-min-score" wire:model.live="minAvgScore" class="app-review-select app-control">
                                <option value="">Alle Bewertungen</option>
                                <option value=".1">Ab 0,5 Sternen</option>
                                <option value=".2">Ab 1 Stern</option>
                                <option value=".4">Ab 2 Sternen</option>
                                <option value=".6">Ab 3 Sternen</option>
                                <option value=".8">Ab 4 Sternen</option>
                                <option value=".9">Ab 4,5 Sternen</option>
                            </select>
                        </div>
                        <button type="button" wire:click="resetFilters" class="app-button-secondary min-h-11 w-full">
                            Filter zurücksetzen
                        </button>
                    </div>
                </x-slot>

                <x-slot name="listContent">
                    <div class="app-review-results">
                        <p aria-live="polite" class="app-review-result-count">
                            <strong>{{ number_format($claimRatings->total(), 0, ',', '.') }}</strong>
                            {{ $claimRatings->total() === 1 ? 'Bewertung' : 'Bewertungen' }}
                        </p>
                        <label class="app-review-sort">
                            <span class="sr-only">Bewertungen sortieren</span>
                            <select wire:model.live="sort" class="app-review-select app-control">
                                <option value="score_desc">Beste zuerst</option>
                                <option value="score_asc">Niedrigste zuerst</option>
                                <option value="newest">Neueste zuerst</option>
                                <option value="oldest">Älteste zuerst</option>
                            </select>
                        </label>
                    </div>

                    <div id="review-directory-results" class="app-review-grid">
                        @forelse ($claimRatings as $rating)
                            <div class="min-w-0" wire:key="rating-{{ $rating->id }}">
                                <x-claim-rating.claim-rating-card :rating="$rating" />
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
                                aria-controls="review-directory-results"
                            >
                                <span x-show="!loading">Mehr laden</span>
                                <span x-show="loading" x-cloak>Wird geladen …</span>
                            </button>
                        </div>
                    @endif
                </x-slot>
            </x-filter.filter-container>
        </div>
    </div>
</div>

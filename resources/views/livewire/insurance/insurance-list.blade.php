<div
    x-data="{
        loading: false,
        async loadMore() {
            if (this.loading) return;

            const scrollPosition = window.scrollY;
            this.loading = true;

            try {
                await $wire.loadMore();
            } finally {
                requestAnimationFrame(() => {
                    window.scrollTo({ top: scrollPosition, left: 0, behavior: 'instant' });
                    this.loading = false;
                });
            }
        }
    }"
>
    <section class="app-catalog-page app-page rc-insurance-directory" aria-labelledby="insurance-directory-title">
        <div class="app-shell">
            <header class="rc-insurance-directory-header">
                <h2 id="insurance-directory-title">Versicherer im Vergleich</h2>
            </header>

            <x-filter.filter-container class="rc-insurance-directory-layout">
                <x-slot name="toolbar">
                    <x-filter.filter-search-field
                        wire:model.live.debounce.300ms="search"
                        label="Versicherer suchen"
                        placeholder="Name des Versicherers"
                        aria-controls="insurance-directory-results"
                    />
                </x-slot>

                <x-slot name="filters">
                    <div class="rc-insurance-directory-fields">
                        <fieldset>
                            <legend>Typen</legend>
                            <x-filter.filter-dropdown-checkbox
                                wire:model.live="selectedInsuranceTypefilter"
                                :options="$insuranceTypes"
                            />
                        </fieldset>

                        <fieldset>
                            <legend>Unterarten</legend>
                            <div wire:key="insurance-list-subtype-filter-{{ $insuranceSubTypes->pluck('id')->implode('-') }}">
                                <x-filter.filter-dropdown-checkbox
                                    wire:model.live="selectedInsuranceSubTypefilter"
                                    :options="$insuranceSubTypes"
                                />
                            </div>
                        </fieldset>

                        <div>
                            <label for="insurance-directory-score">Mind. Ø Sterne</label>
                            <select id="insurance-directory-score" wire:model.live="minAvgScore" class="app-control min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--surface)] px-3 py-2 pr-8 text-sm text-[var(--ink)]">
                                <option value="">Keine Auswahl</option>
                                <option value=".1">0,5+</option>
                                <option value=".2">1+</option>
                                <option value=".4">2+</option>
                                <option value=".6">3+</option>
                                <option value=".8">4+</option>
                                <option value=".9">4,5+</option>
                            </select>
                        </div>

                        <div>
                            <label for="insurance-directory-sort">Sortierung</label>
                            <select id="insurance-directory-sort" wire:model.live="sort" class="app-control min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--surface)] px-3 py-2 pr-8 text-sm text-[var(--ink)]">
                                <option value="score_desc">Ø Sterne ↓</option>
                                <option value="score_asc">Ø Sterne ↑</option>
                                <option value="count_desc">Bewertungen ↓</option>
                                <option value="count_asc">Bewertungen ↑</option>
                            </select>
                        </div>

                        <x-buttons.button-basic wire:click="resetFilters" class="app-button-secondary min-h-11 w-full text-sm" type="button">
                            Filter zurücksetzen
                        </x-buttons.button-basic>
                    </div>
                </x-slot>

                <x-slot name="listContent">
                    <div class="rc-insurance-directory-status" role="status">
                        <span><strong>{{ number_format($insurances->count(), 0, ',', '.') }}</strong> Anbieter geladen</span>
                    </div>

                    <ul id="insurance-directory-results" wire:key="insurances-list" class="rc-insurance-directory-grid" role="list">
                        @foreach($insurances as $insurance)
                            <li wire:key="insurance-{{ $insurance->id }}" class="min-w-0">
                                <x-insurance.insurance-card
                                    :insurance="$insurance"
                                    :rank="$loop->iteration"
                                    :isSubTypeFilter="$isSubTypeFilter"
                                    :subTypeFilterSubType="$subTypeFilterSubType"
                                    :selectedInsuranceTypeIds="$selectedInsuranceTypeIds"
                                    :selectedInsuranceSubTypeIds="$selectedInsuranceSubTypeIds"
                                    :selectedInsuranceTypeSubtypeIds="$selectedInsuranceTypeSubtypeIds"
                                />
                            </li>
                        @endforeach
                    </ul>

                    @if($insurances->isEmpty())
                        <div class="rc-insurance-directory-empty">
                            <p>Keine Versicherungen gefunden.</p>
                            @if($this->isFiltered)
                                <button type="button" class="app-button-secondary min-h-11 px-5" wire:click="resetFilters">
                                    Filter zurücksetzen
                                </button>
                            @endif
                        </div>
                    @endif

                    @if($insurances->count() >= $perPage * $pages)
                        <div class="rc-insurance-directory-more" wire:ignore>
                            <button
                                type="button"
                                class="app-button-secondary min-h-12 px-6"
                                x-on:click="loadMore()"
                                :aria-disabled="String(loading)"
                                aria-controls="insurance-directory-results"
                            >
                                <span x-show="!loading">Mehr laden</span>
                                <span x-show="loading" x-cloak>Wird geladen …</span>
                            </button>
                        </div>
                    @endif
                </x-slot>
            </x-filter.filter-container>
        </div>
    </section>
</div>

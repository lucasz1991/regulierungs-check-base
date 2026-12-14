<div class="app-page app-subtype-page">
    @section('title', $insuranceSubtype->name)

    <div class="app-shell">
        <header class="app-subtype-intro">
            <a href="{{ route('reviews') }}" class="app-subtype-back">
                <i class="fal fa-arrow-left" aria-hidden="true"></i>
                Alle Bewertungen
            </a>
            <div class="app-subtype-title">
                <span class="app-subtype-icon" aria-hidden="true">
                    <i class="fal fa-shield-alt"></i>
                </span>
                <h1>{{ $insuranceSubtype->name }}</h1>
            </div>
        </header>

        <section class="app-subtype-reviews" aria-labelledby="subtype-reviews-title">
            <div class="app-subtype-toolbar">
                <x-filter.filter-search-field
                    wire:model.live.debounce.300ms="search"
                    label="Bewertungen dieser Sparte suchen"
                    :hideLabel="true"
                    placeholder="Versicherer oder Stichwort"
                    aria-controls="subtype-review-results"
                />
                <h2 id="subtype-reviews-title" class="sr-only">Bewertungen</h2>
                <p class="app-review-result-count" role="status">
                    <strong>{{ number_format($claimRatings->total(), 0, ',', '.') }}</strong>
                    {{ $claimRatings->total() === 1 ? 'Bewertung' : 'Bewertungen' }}{{ $isSearching ? ' gefunden' : '' }}
                </p>
            </div>

            <div id="subtype-review-results" class="app-review-grid">
                @forelse ($claimRatings as $rating)
                    <div class="min-w-0" wire:key="subtype-rating-{{ $rating->id }}">
                        <x-claim-rating.claim-rating-card :rating="$rating" :showInsuranceSubtype="false" />
                    </div>
                @empty
                    <div class="app-review-empty">
                        @if ($isSearching)
                            <p>Keine passenden Bewertungen gefunden.</p>
                            <button type="button" wire:click="clearSearch" class="app-button-secondary min-h-11 px-4">
                                Suche zurücksetzen
                            </button>
                        @else
                            <p>Für diese Versicherungsart liegen noch keine Bewertungen vor.</p>
                            <a href="{{ route('reviews') }}" class="app-button-secondary inline-flex min-h-11 items-center px-4">
                                Alle Bewertungen ansehen
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($claimRatings->hasMorePages())
                <div class="mt-7 text-center">
                    <button
                        type="button"
                        wire:click="loadMore"
                        wire:loading.attr="disabled"
                        wire:target="loadMore"
                        class="app-button-secondary min-h-12 px-6"
                        aria-controls="subtype-review-results"
                    >
                        <span wire:loading.remove wire:target="loadMore">Mehr laden</span>
                        <span wire:loading wire:target="loadMore">Wird geladen …</span>
                    </button>
                </div>
            @endif
        </section>
    </div>
</div>

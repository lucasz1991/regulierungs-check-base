@props([
    'detailInsuranceRating',
    'autoSummaryItems' => [],
])

<div class="space-y-5">
    <div>
        <h2 class="insurance-analysis-title">
            <i class="fal fa-comment-alt text-[var(--accent)]" aria-hidden="true"></i>
            Zusammenfassung
        </h2>
        <div class="mt-3 text-sm leading-relaxed">
            <x-ui.read-more-typewriter
                :text="$detailInsuranceRating->ai_comment ?: 'Kein Kommentar vorhanden.'"
                limitPx="200"
                speed="1"
            />
        </div>
    </div>

    <div class="grid gap-5 border-t border-[var(--line)] pt-5 md:grid-cols-2 lg:gap-8">
        <div>
            <h3 class="insurance-analysis-title">Kompakte Auswertung</h3>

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

        <div class="border-l border-[var(--line)] pl-5 lg:pl-8">
            <div class="mb-2 flex items-center justify-between gap-2">
                <h3 class="insurance-analysis-title">
                    <i class="fal fa-chart-bar text-[var(--accent)]" aria-hidden="true"></i>
                    Scorings
                </h3>
                <span class="rounded-full bg-[var(--surface-soft)] px-2 py-0.5 text-xs text-[var(--muted)]">Ã˜ / 5</span>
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
    </div>
</div>

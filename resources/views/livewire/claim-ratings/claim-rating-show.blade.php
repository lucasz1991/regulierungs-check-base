<div class="app-page app-review-detail">
    @section('title', 'Bewertung im Detail')

    @php
        $insurance = $claimRating->insurance;
        $answers = $claimRating->answers;
        $isClosed = data_get($answers, 'is_closed');
        $date = data_get($answers, $isClosed ? 'selectedDates.ended_at' : 'selectedDates.started_at');
        $year = $date ? \Carbon\Carbon::parse($date)->format('Y') : '–';
        $duration = $claimRating->ratingDuration();
        $regulationType = data_get($answers, 'regulationType');
        $regulationTypeLabel = match ($regulationType) {
            'vollzahlung' => 'Vollzahlung',
            'teilzahlung' => 'Teilzahlung',
            'ablehnung' => 'Ablehnung',
            'austehend', 'ausstehend' => 'Ausstehend',
            default => $regulationType ?? '–',
        };
        $regulationDetails = data_get($answers, 'regulationDetail.selected_values');
        $scorings = data_get($claimRating->attachments, 'scorings');
        $overallScore = $claimRating->score();
        $variableScore = data_get($scorings, 'variable_questions');
        $questions = data_get($scorings, 'questions') ?? [];
        $tags = $claimRating->tags();
        $factRows = [
            ['Versicherungsart', 'fa-shield-check', $claimRating->insuranceSubtype->name ?? 'Keine Angabe'],
            ['Regulierungsart', 'fa-file-invoice', $regulationTypeLabel],
            ['Abgeschlossen', 'fa-check-circle', $isClosed === null ? '–' : ($isClosed ? 'Ja' : 'Nein')],
            ['Jahr', 'fa-calendar-alt', $year],
            ['Dauer', 'fa-clock', $duration === null ? '–' : $duration . ($duration === 1 ? ' Tag' : ' Tage')],
        ];
        $scoreRows = [
            ['Dauer', 'fa-clock', 'regulation_speed'],
            ['Kundenservice', 'fa-headset', 'customer_service'],
            ['Fairness', 'fa-balance-scale', 'fairness'],
            ['Transparenz', 'fa-eye', 'transparency'],
        ];
    @endphp

    <div class="app-shell space-y-8 md:space-y-10">
        <section aria-labelledby="review-provider" class="rounded-3xl border border-[var(--line)] bg-[var(--surface)]">
            <div class="grid min-w-0 gap-5 p-5 sm:p-7 md:grid-cols-2 md:items-center md:gap-8">
                <div class="min-w-0">
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-[var(--accent)]">Versicherung</p>
                    <h2 id="review-provider" class="break-words text-2xl font-semibold leading-tight tracking-tight text-[var(--ink)] sm:text-3xl">
                        {{ $insurance?->name ?? 'Keine Angabe' }}
                    </h2>
                    @if ($insurance)
                        <div class="mt-2">
                            <x-insurance.insurance-name-button :insurance="$insurance" />
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] pt-4 md:justify-end md:border-0 md:pt-0">
                    <div class="min-w-0 space-y-1 break-words">
                        <x-user.public-info :user="$claimRating->user" context="ratings" />
                        <time datetime="{{ $claimRating->created_at->toDateString() }}" class="block pl-10 text-xs text-[var(--muted)]">
                            {{ $claimRating->created_at->format('d.m.Y') }}
                        </time>
                    </div>
                    <div class="shrink-0">
                        @php
                            $reportClass = 'inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-full border border-[var(--line)] px-3 text-sm font-medium text-[var(--muted)] transition-colors hover:bg-[var(--surface-soft)] hover:text-[var(--accent)]';
                        @endphp
                        @auth
                            <livewire:claim-ratings.report-claim-rating-form :claimRatingId="$claimRating->id" />
                            <button type="button" wire:click="$dispatch('showReportClaimForm')" aria-label="Bewertung melden" class="{{ $reportClass }}">
                                <i class="fal fa-flag" aria-hidden="true"></i>
                                <span>Melden</span>
                            </button>
                        @else
                            <a href="{{ route('login') }}" aria-label="Bewertung melden" class="{{ $reportClass }}">
                                <i class="fal fa-flag" aria-hidden="true"></i>
                                <span>Melden</span>
                            </a>
                        @endauth
                    </div>
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-px border-t border-[var(--line)] bg-[var(--line)] lg:grid-cols-5">
                @foreach ($factRows as [$label, $icon, $value])
                    <div class="min-w-0 bg-[var(--surface-soft)] px-5 py-4 last:col-span-full sm:px-7 lg:last:col-span-1">
                        <dt class="mb-1 flex items-baseline gap-2 break-words text-xs font-medium text-[var(--muted)]">
                            <i class="fal {{ $icon }} shrink-0 text-[var(--accent)]" aria-hidden="true"></i>
                            <span class="min-w-0">{{ $label }}</span>
                        </dt>
                        <dd class="break-words text-sm font-semibold text-[var(--ink)]">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            <dl class="px-5 py-4 sm:flex sm:items-baseline sm:gap-4 sm:px-7">
                <dt class="mb-1 shrink-0 text-xs font-medium text-[var(--muted)] sm:mb-0">Details</dt>
                <dd class="min-w-0 break-words text-sm leading-relaxed text-[var(--ink)]">
                    {{ is_array($regulationDetails) ? implode(', ', $regulationDetails) ?: '–' : ($regulationDetails ?? '–') }}
                </dd>
            </dl>
        </section>

        <section aria-labelledby="review-analysis" class="space-y-4">
            <h2 id="review-analysis" class="text-2xl font-semibold tracking-tight text-[var(--ink)] md:text-3xl">Auswertung</h2>

            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.52fr)]">
                <div class="min-w-0 rounded-3xl border border-[var(--line)] bg-[var(--surface)] p-5 sm:p-7">
                    <h3 class="mb-3 flex items-center gap-2 text-lg font-semibold text-[var(--ink)]">
                        <i class="fal fa-comment-alt text-[var(--accent)]" aria-hidden="true"></i>
                        Zusammenfassung
                    </h3>
                    <p class="max-w-[65ch] whitespace-pre-line break-words text-sm leading-relaxed text-[var(--ink)] sm:text-base">
                        {{ $claimRating->comment() ?: 'Kein Kommentar vorhanden.' }}
                    </p>
                    @if ($tags->isNotEmpty())
                        <div class="mt-5 flex flex-wrap gap-2 border-t border-[var(--line)] pt-4">
                            @foreach ($tags as $tag)
                                <x-profile.claim-rating.claim-rating-tag-badge :tag="$tag" />
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="min-w-0 rounded-3xl border border-[var(--line)] bg-[var(--surface)] p-5 sm:p-7">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-[var(--line)] pb-4">
                        <h3 class="text-lg font-semibold text-[var(--ink)]">Gesamtbewertung</h3>

                        @if (is_numeric($overallScore))
                            <div class="flex items-center gap-2">
                                <div aria-hidden="true">
                                    <x-insurance.insurance-rating-stars-review-overview :score="$overallScore" />
                                </div>
                                <span class="whitespace-nowrap text-sm font-semibold tabular-nums text-[var(--ink)]">
                                    {{ number_format($overallScore * 5, 1, ',', '') }} / 5
                                </span>
                            </div>
                        @else
                            <span class="text-sm text-[var(--muted)]">–</span>
                        @endif
                    </div>

                    <dl class="divide-y divide-[var(--line)] text-sm">
                        @foreach ($scoreRows as [$label, $icon, $key])
                            @php
                                $score = data_get($scorings, $key);
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2 first:pt-0 last:pb-0">
                                <dt class="flex items-center gap-2 text-[var(--ink)]">
                                    <i class="fal {{ $icon }} w-4 text-[var(--muted)]" aria-hidden="true"></i>
                                    {{ $label }}
                                </dt>
                                <dd>
                                    @if (is_numeric($score))
                                        <span class="sr-only">{{ number_format($score * 5, 1, ',', '') }} von 5</span>
                                        <div aria-hidden="true">
                                            <x-insurance.insurance-rating-stars-review-overview :score="$score" />
                                        </div>
                                    @else
                                        <span class="text-[var(--muted)]">–</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </section>

        <section aria-labelledby="review-questions" class="rounded-3xl border border-[var(--line)] bg-[var(--surface)]">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-7">
                <h2 id="review-questions" class="text-lg font-semibold text-[var(--ink)]">Bewertung der Fragen</h2>
                @if (is_numeric($variableScore))
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-[var(--muted)]">Gesamt</span>
                        <span class="sr-only">{{ number_format($variableScore * 5, 1, ',', '') }} von 5</span>
                        <div aria-hidden="true">
                            <x-insurance.insurance-rating-stars-review-overview :score="$variableScore" />
                        </div>
                    </div>
                @endif
            </div>

            @if ($questions)
                <ul role="list" class="divide-y divide-[var(--line)] border-t border-[var(--line)]">
                    @foreach ($questions as $question)
                        @php
                            $type = data_get($question, 'type');
                            $score = match ($type) {
                                'calc' => data_get($question, 'score'),
                                'ai' => data_get($question, 'ai_score'),
                                default => null,
                            };
                        @endphp
                        <li class="grid gap-3 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-start sm:px-7">
                            <div class="min-w-0 space-y-2 break-words text-sm leading-relaxed">
                                <h3 class="font-semibold text-[var(--ink)]">{{ $question['question_title'] }}</h3>
                                <p class="text-[var(--muted)]">{{ $question['question_text'] }}</p>
                                @if ($type === 'ai' && filled(data_get($question, 'ai_comment')))
                                    <p class="whitespace-pre-line text-[var(--ink)]">{{ $question['ai_comment'] }}</p>
                                @endif
                            </div>

                            @if (is_numeric($score))
                                <div>
                                    <span class="sr-only">{{ number_format($score * 5, 1, ',', '') }} von 5</span>
                                    <div aria-hidden="true">
                                        <x-insurance.insurance-rating-stars-review-overview :score="$score" />
                                    </div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="border-t border-[var(--line)] px-5 py-4 text-sm text-[var(--muted)] sm:px-7">Keine variablen Fragen gefunden.</p>
            @endif
        </section>
    </div>
</div>

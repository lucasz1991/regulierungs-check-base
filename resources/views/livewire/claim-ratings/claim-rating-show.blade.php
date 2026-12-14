<div class="app-page app-review-detail !pt-4 sm:!pt-6">
    @section('title', 'Bewertung im Detail')
    @section('customPageHeader', 'true')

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
        $regulationDetailsLabel = is_array($regulationDetails) ? implode(', ', $regulationDetails) : $regulationDetails;
        $factRows = [
            'Versicherungsart' => $claimRating->insuranceSubtype->name ?? 'Keine Angabe',
            'Regulierung' => $regulationTypeLabel,
            'Dauer' => $duration === null ? '–' : $duration . ($duration === 1 ? ' Tag' : ' Tage'),
            'Abgeschlossen' => $isClosed === null ? '–' : ($isClosed ? 'Ja' : 'Nein'),
            'Jahr' => $year,
        ];
        if (filled($regulationDetailsLabel)) {
            $factRows['Details'] = $regulationDetailsLabel;
        }
        $scoreRows = [
            ['Dauer', 'fa-clock', 'regulation_speed'],
            ['Kundenservice', 'fa-headset', 'customer_service'],
            ['Fairness', 'fa-balance-scale', 'fairness'],
            ['Transparenz', 'fa-eye', 'transparency'],
        ];
        $reportClass = 'inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--surface)] px-3 text-sm font-medium text-[var(--ink)] transition-colors hover:border-[var(--accent)] hover:text-[var(--accent)] motion-reduce:transition-none';
    @endphp

    <div class="app-shell space-y-6 sm:space-y-8">
        <header class="space-y-1">
            <a href="{{ route('reviews') }}"
                class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-[var(--accent)] hover:underline"
                x-data
                @click="
                    const referrer = document.referrer ? new URL(document.referrer) : null;
                    if ($event.button === 0 && !$event.ctrlKey && !$event.metaKey && !$event.shiftKey && !$event.altKey
                        && referrer?.origin === window.location.origin && history.length > 1
                        && (/^\/(?:insurance|insurancetype)\//.test(referrer.pathname) || referrer.pathname === new URL($el.href).pathname)) {
                        $event.preventDefault();
                        history.back();
                    }
                ">
                <i class="fal fa-arrow-left" aria-hidden="true"></i>
                Zurück zu Bewertungen
            </a>
            <h1 class="app-page-title !text-[clamp(1.75rem,7.15vw,2.7rem)] !font-bold !leading-tight">Bewertung im Detail</h1>
        </header>

        <section aria-labelledby="review-provider">
            <div class="mb-3 flex items-start justify-between gap-3 sm:mb-4 sm:gap-6">
                <div class="min-w-0">
                    <div class="flex min-w-0 flex-wrap items-center gap-x-4">
                        <h2 id="review-provider" class="min-w-0 break-words !text-[clamp(1.3rem,5.5vw,1.8rem)] font-semibold tracking-tight">
                            @if ($insurance)
                                <a href="{{ route('insurance.show-insurance', $insurance->slug) }}"
                                    @class([
                                        'inline-flex min-h-11 items-center hover:text-[var(--accent)] hover:underline',
                                        'md:hidden' => $insurance->logo,
                                    ])>{{ $insurance->name }}</a>
                                @if ($insurance->logo)
                                    <span class="hidden md:inline">{{ $insurance->name }}</span>
                                @endif
                            @else
                                Keine Angabe
                            @endif
                        </h2>
                        @if ($insurance?->logo)
                            <div class="hidden md:block">
                                <x-insurance.insurance-name-button :insurance="$insurance" />
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <div class="min-w-0 [overflow-wrap:anywhere] [&_img]:shrink-0">
                            <x-user.public-info :user="$claimRating->user" context="ratings" />
                        </div>
                        <time datetime="{{ $claimRating->created_at->toDateString() }}" class="text-xs tabular-nums text-[var(--muted)]">
                            {{ $claimRating->created_at->format('d.m.Y') }}
                        </time>
                    </div>
                </div>
                <div class="shrink-0">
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

            <dl class="divide-y divide-[var(--line)] rounded-2xl bg-[var(--surface-soft)] px-4 sm:px-6 lg:divide-y-0 lg:grid lg:grid-cols-5 lg:gap-x-5">
                @foreach ($factRows as $label => $value)
                    <div @class([
                        'grid min-w-0 grid-cols-2 items-baseline gap-x-3 py-2.5 text-sm lg:block lg:py-4',
                        'lg:col-span-full lg:border-t lg:border-[var(--line)]' => $label === 'Details',
                    ])>
                        <dt class="min-w-0 break-words font-medium text-[var(--muted)] lg:mb-1">{{ $label }}</dt>
                        <dd class="min-w-0 break-words font-semibold text-[var(--ink)]">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(17rem,0.55fr)] lg:gap-10">
            <section aria-labelledby="review-summary" class="min-w-0">
                <h2 id="review-summary" class="mb-2 !text-[clamp(1.25rem,5vw,1.625rem)] font-semibold tracking-tight">Zusammenfassung</h2>
                <p class="max-w-[65ch] whitespace-pre-line break-words text-base leading-relaxed text-[var(--ink)]">{{ trim($claimRating->comment()) ?: 'Kein Kommentar vorhanden.' }}</p>
                @if ($tags->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($tags as $tag)
                            <x-profile.claim-rating.claim-rating-tag-badge :tag="$tag" />
                        @endforeach
                    </div>
                @endif
            </section>

            <section aria-labelledby="review-score"
                class="min-w-0 border-t border-[var(--line)] pt-4 lg:self-start lg:rounded-2xl lg:border lg:bg-[var(--surface)] lg:p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-[var(--line)] pb-3">
                    <h2 id="review-score" class="!text-xl font-semibold tracking-tight">Gesamtbewertung</h2>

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
            </section>
        </div>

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

@props(['rating', 'showInsurance' => true, 'showInsuranceSubtype' => true])

@php
    use App\Support\Text;
    $comment = Text::utf8((string) data_get($rating->attachments, 'scorings.ai_overall_comment', ''));
    $insurance = $showInsurance ? $rating->insurance : null;
    $insuranceSubtype = $showInsuranceSubtype ? $rating->insuranceSubtype : null;
@endphp

<article class="app-review-card flex h-full flex-col rounded-2xl border border-[var(--line)] bg-[var(--surface)] p-5 text-[var(--ink)] [&_.text-gray-800]:text-[var(--ink)]">
    <header class="app-review-card-header flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
            <x-user.public-info :user="$rating->user" context="ratings" />
        </div>
        <time class="app-review-card-date shrink-0 text-[10px] text-[var(--muted)]" datetime="{{ \Carbon\Carbon::parse($rating->created_at)->toDateString() }}">{{ \Carbon\Carbon::parse($rating->created_at)->format('d.m.Y') }}</time>
    </header>
    <div class="app-review-card-content my-3 space-y-2.5 text-sm leading-relaxed">
        <div class="flex justify-start">
            @if ($rating->rating_score !== null)
                <x-insurance.insurance-rating-stars :score="$rating->rating_score" />
            @else
                <span class="text-xs text-[var(--muted)]">Keine Gesamtbewertung</span>
            @endif
        </div>
        @if (trim($comment) !== '')
            <p class="app-review-card-summary line-clamp-3">{{ $comment }}</p>
        @endif
    </div>
    <footer class="app-review-card-footer mt-auto flex flex-wrap items-center justify-between gap-x-3 border-t border-[var(--line)] pt-2">
        @if ($insurance || $insuranceSubtype)
            <div class="app-review-card-context flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                @if ($insurance)
                    <x-insurance.insurance-name-button :insurance="$insurance" />
                @endif
                @if ($insuranceSubtype)
                    @php
                        $bgColor = $insuranceSubtype->style['bg_color'] ?? '#f3f4f6';
                        $fontColor = $insuranceSubtype->style['font_color'] ?? '#4d4d4d';
                        $borderColor = $insuranceSubtype->style['border_color'] ?? '#4d4d4d';
                    @endphp
                    <a href="{{ route('insurance.show-subtype', $insuranceSubtype) }}"
                        class="inline-flex max-w-full items-center rounded-md border px-2.5 py-1.5 text-[10px] font-medium leading-relaxed"
                        style="background-color: {{ $bgColor }}; color: {{ $fontColor }}; border-color: {{ $borderColor }};"
                        title="{{ $insuranceSubtype->name }}">{{ $insuranceSubtype->name }}</a>
                @endif
            </div>
        @endif
        <a href="{{ route('review.show', $rating->id) }}" class="app-review-card-action ml-auto inline-flex min-h-11 items-center gap-2 text-xs font-semibold text-[var(--accent)]">
            Bewertung ansehen <i class="fal fa-arrow-right" aria-hidden="true"></i>
        </a>
    </footer>
</article>

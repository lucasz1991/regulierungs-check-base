@php
    $images = $post->newsImages();
    $heroImage = $post->firstNewsImage();
    $secondaryImages = array_slice($images, 1);
    $category = $post->newsCategory;
    $project = $post->pagebuilderProject;
    $layout = in_array($post->layout, \App\Models\Post::NEWS_LAYOUTS, true) ? $post->layout : 'image_top';
    $hasSideLayout = in_array($layout, ['image_left', 'image_right'], true) && count($secondaryImages) > 0;
    $mediaAfterContent = in_array($layout, ['image_bottom', 'image_right'], true);
    $pagebuilderHasContainer = str_contains($pagebuilderHtml, 'data-news-container="true"');
    $hasPagebuilderContent = $project && $pagebuilderHtml !== '';
    $pagebuilderLeadHtml = $pagebuilderLeadHtml ?? '';
    $newsIndexHref = $newsIndexHref ?? route('news.index');
    $title = strip_tags((string) $post->title);
    $displayTitle = preg_replace('/\s+:/u', ':', $title) ?? $title;
@endphp

<div
    class="min-h-screen w-full text-[var(--ink)] app-background-canvas app-news-page app-news-detail"
>
    <article class="app-news-article">
        <header class="app-news-reading app-news-article-head">
            <a href="{{ $newsIndexHref }}" @unless(str_contains($newsIndexHref, '#')) wire:navigate @endunless class="app-news-article-back">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5m7-7-7 7 7 7"/>
                </svg>
                Zurück zu News
            </a>

            @if($isAdminPreview)
                <x-news.admin-preview-notice compact class="mt-2 mb-4" />
            @endif

            <div class="app-news-article-meta">
                <span class="app-news-article-category">
                    {{ $category?->name ?? 'News' }}
                </span>

                @if($post->published_at)
                    <time datetime="{{ $post->published_at->toDateString() }}">
                        {{ $post->published_at->translatedFormat('j. F Y') }}
                    </time>
                @else
                    <span class="app-news-article-draft">Entwurf</span>
                @endif
            </div>

            <h1 lang="de" class="news-detail-title">
                {{ $displayTitle }}
            </h1>

            @if($pagebuilderLeadHtml !== '')
                <div class="app-news-article-lead" wire:ignore>
                    {!! $pagebuilderLeadHtml !!}
                </div>
            @elseif(! $hasPagebuilderContent && $post->excerpt)
                <p class="app-news-article-lead">{{ $post->excerpt }}</p>
            @endif
        </header>

        @if($heroImage)
            <figure
                class="app-news-reading app-news-article-photo"
                x-data="{ imageFailed: false }"
                x-show="!imageFailed"
                x-init="$nextTick(() => { if ($refs.hero.complete && !$refs.hero.naturalWidth) imageFailed = true; })"
            >
                <img
                    x-ref="hero"
                    src="{{ $heroImage['url'] }}"
                    alt="{{ $heroImage['alt'] ?? $post->title }}"
                    decoding="async"
                    x-on:error="imageFailed = true"
                    x-on:load="imageFailed = false"
                >
                @if(!empty($heroImage['caption']))
                    <figcaption>{{ $heroImage['caption'] }}</figcaption>
                @endif
            </figure>
        @endif

        <section class="app-news-body">
            @if($hasPagebuilderContent)
                <div id="news-pagebuilder-{{ $project->id }}" class="news-pagebuilder-content w-full" wire:ignore>
                    @if($pagebuilderHasContainer)
                        {!! $pagebuilderHtml !!}
                    @else
                        <div class="container mx-auto px-3">
                            {!! $pagebuilderHtml !!}
                        </div>
                    @endif

                    @if(filled($project->css))
                        <style data-pagebuilder-project-css="{{ $project->id }}">{!! $project->css !!}</style>
                    @endif
                    @if(filled($project->js))
                        <script data-pagebuilder-project-js="{{ $project->id }}">{!! $project->js !!}</script>
                    @endif
                </div>
            @else
                <div class="app-news-reading">
                    <div class="app-news-article-body-content">
                        <div @class([
                            'grid gap-8',
                            'md:grid-cols-2 md:items-start' => $hasSideLayout,
                        ])>
                            @if(count($secondaryImages) > 0 && ! $mediaAfterContent)
                                <x-news.media :images="$secondaryImages" :title="$post->title" />
                            @endif

                            <div class="default-format-text blog-content app-prose w-full min-w-0">
                                {!! \App\Support\BlogHtmlSanitizer::sanitize((string) $post->body) !!}
                            </div>

                            @if(count($secondaryImages) > 0 && $mediaAfterContent)
                                <x-news.media :images="$secondaryImages" :title="$post->title" />
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </section>

        @if($relatedPosts->isNotEmpty())
            <section class="app-news-related pb-10 sm:pb-14" aria-labelledby="related-news-heading">
                <div class="container mx-auto w-full border-t border-slate-200 px-3 pt-7 sm:pt-8">
                    <div class="flex items-center justify-between gap-4">
                        <h2 id="related-news-heading" class="text-xs font-bold uppercase tracking-[0.1em] text-secondary sm:text-sm">
                            Ähnliche Themen
                        </h2>
                        <a href="{{ route('news.index') }}" wire:navigate class="inline-flex items-center gap-2 text-xs font-semibold text-secondary transition hover:text-primary sm:text-sm">
                            Alle anzeigen
                            <i class="fal fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                        @foreach($relatedPosts as $related)
                            @php
                                $relatedImage = $related->firstNewsImage();
                                $relatedCategory = $related->newsCategory;
                            @endphp

                            <a
                                href="{{ route('news.show', $related) }}"
                                wire:navigate
                                class="app-news-related-card group grid min-w-0 grid-cols-[6rem_minmax(0,1fr)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_8px_24px_-18px_rgba(15,23,42,0.55)] transition hover:-translate-y-0.5 hover:border-secondary/40 hover:shadow-[0_14px_30px_-18px_rgba(15,23,42,0.55)] md:grid-cols-1"
                            >
                                <div class="relative min-h-28 overflow-hidden bg-slate-100 md:h-32 md:min-h-0" x-data="{ imageFailed: false }">
                                    <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-primary via-primary-light to-secondary text-2xl text-white/80" aria-hidden="true">
                                        <i class="fal fa-newspaper" aria-hidden="true"></i>
                                    </div>
                                    @if($relatedImage)
                                        <img
                                            src="{{ $relatedImage['url'] }}"
                                            alt="{{ $relatedImage['alt'] ?? $related->title }}"
                                            class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                            loading="lazy"
                                            x-show="!imageFailed"
                                            x-init="$nextTick(() => { if ($el.complete && !$el.naturalWidth) imageFailed = true; })"
                                            x-on:error="imageFailed = true"
                                            x-on:load="imageFailed = false"
                                        >
                                    @endif
                                </div>

                                <div class="min-w-0 p-3.5 sm:p-4">
                                    <span
                                        class="news-category-badge inline-flex max-w-full truncate rounded-md px-2 py-1 text-[0.58rem] font-bold uppercase leading-none tracking-wide text-white"
                                        @if($relatedCategory) style="background-color: {{ $relatedCategory->color }};" @else style="background-color: #0c968e;" @endif
                                    >
                                        {{ $relatedCategory?->name ?? 'News' }}
                                    </span>

                                    @if($related->published_at)
                                        <time class="mt-2 block text-[0.68rem] text-[var(--muted)]" datetime="{{ $related->published_at->toDateString() }}">
                                            {{ $related->published_at->translatedFormat('j. F Y') }}
                                        </time>
                                    @else
                                        <span class="mt-2 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[0.55rem] font-bold uppercase tracking-wide text-amber-900">Entwurf</span>
                                    @endif

                                    <h3 class="mt-1.5 line-clamp-3 text-sm font-bold leading-snug text-[var(--ink)] transition group-hover:text-primary sm:text-base">
                                        {{ strip_tags((string) $related->title) }}
                                    </h3>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </article>

</div>

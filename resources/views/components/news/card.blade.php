@props(['post', 'returnContext' => []])

@php
    $image = $post->firstNewsImage();
    $category = $post->newsCategory;
    $title = preg_replace('/\h+:/u', ':', strip_tags((string) $post->title));
@endphp

<a href="{{ route('news.show', ['post' => $post] + $returnContext) }}"
   wire:navigate
   class="app-news-card"
   aria-labelledby="news-title-{{ $post->id }}"
>
    <div class="app-news-card-copy">
        <h2 id="news-title-{{ $post->id }}">{{ $title }}</h2>

        <div class="app-news-card-meta">
            @if($category)
                <span class="app-news-card-topic">{{ $category->name }}</span>
            @endif

            @if($post->published_at)
                <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('d.m.Y') }}</time>
            @else
                <span class="app-news-card-topic">Entwurf</span>
            @endif

            <span>{{ $post->reading_time_minutes }} Min. Lesezeit</span>
        </div>

        @if($post->excerpt_preview)
            <p class="app-news-card-excerpt line-clamp-2">{{ $post->excerpt_preview }}</p>
        @endif
    </div>

    <div class="app-news-card-thumbnail" x-data="{ imageFailed: false }">
        <i class="fal fa-newspaper" aria-hidden="true"></i>
        @if($image)
            <img
                src="{{ $image['url'] }}"
                alt="{{ $image['alt'] ?? '' }}"
                loading="lazy"
                x-show="!imageFailed"
                x-init="$nextTick(() => { if ($el.complete && !$el.naturalWidth) imageFailed = true; })"
                x-on:error="imageFailed = true"
                x-on:load="imageFailed = false"
            >
        @endif
    </div>
</a>

@php
    $sitemapSections = [
        'leistungs-check' => [
            'title' => 'Leistungs-CHECK',
            'links' => [
                ['route' => 'home', 'label' => 'Home'],
                ['route' => 'insurances', 'label' => 'Versicherer'],
                ['route' => 'reviews', 'label' => 'Bewertungen'],
                ['route' => 'ranking', 'label' => 'Ranking'],
            ],
        ],
        'informationen' => [
            'title' => 'Informationen',
            'links' => [
                ['route' => 'guidance', 'label' => 'Ratgeber'],
                ['route' => 'faqs', 'label' => 'Häufige Fragen'],
                ['route' => 'howto', 'label' => 'So funktioniert’s'],
                ['route' => 'aboutus', 'label' => 'Über uns'],
                ['route' => 'abos', 'label' => 'Abonnements'],
                ['route' => 'contact', 'label' => 'Kontakt'],
            ],
        ],
        'rechtliches' => [
            'title' => 'Rechtliches',
            'links' => [
                ['route' => 'terms', 'label' => 'AGB'],
                ['route' => 'privacypolicy', 'label' => 'Datenschutz'],
                ['route' => 'imprint', 'label' => 'Impressum'],
            ],
        ],
    ];

    if (\App\Models\Setting::enabled('webcontent', 'news_enabled', false)) {
        $sitemapSections['informationen']['links'][] = ['route' => 'news.index', 'label' => 'News'];
    }

    if (\App\Models\Setting::enabled('webcontent', 'blog_enabled', false)) {
        $sitemapSections['informationen']['links'][] = ['route' => 'blog.index', 'label' => 'Blog'];
    }
@endphp

<div class="app-page app-sitemap-page" wire:loading.class="cursor-wait">
    @section('customPageHeader', 'true')

    <div class="app-shell app-sitemap-shell">
        <header class="app-sitemap-heading">
            <h1 class="app-heading">Sitemap</h1>
            <nav class="app-sitemap-jumps" aria-label="Sitemap-Bereiche">
                @foreach($sitemapSections as $key => $section)
                    <a href="#sitemap-{{ $key }}">{{ $section['title'] }}</a>
                @endforeach
            </nav>
        </header>

        <div class="app-sitemap-groups">
            @foreach($sitemapSections as $key => $section)
                <section class="app-sitemap-group" aria-labelledby="sitemap-{{ $key }}">
                    <h2 id="sitemap-{{ $key }}" tabindex="-1">{{ $section['title'] }}</h2>
                    <ul role="list" class="app-sitemap-links">
                        @foreach($section['links'] as $link)
                            <li>
                                <a href="{{ route($link['route']) }}" wire:navigate>
                                    <span>{{ $link['label'] }}</span>
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12h14m-5-5 5 5-5 5" />
                                    </svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
</div>

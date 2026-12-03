    @if ($isWebPage && $showHeader)
        <header class="app-page-header{{ request()->routeIs('aboutus', 'howto', 'guidance', 'contact', 'faqs', 'abos', 'sitemap', 'imprint', 'terms', 'privacypolicy', 'blog.index', 'post.show', 'news.index', 'news.show', 'login', 'register', 'password.*') ? ' is-compact' : '' }}" >
            
            <div class="app-shell app-page-header-inner">
                <x-back-button />
                <h1 class="app-page-title">
                    {{ $title }}
                    @if (request()->routeIs('insurances'))
                        <img
                            src="{{ asset('site-images/versicherer-vergleich.webp') }}"
                            alt=""
                            width="96"
                            height="96"
                            decoding="async"
                            class="h-auto w-12 shrink-0 object-contain sm:w-16 lg:w-20"
                        >
                    @elseif (!empty($safeIcon))
                        <span class="pageheader-icon" aria-hidden="true">
                            {!! $safeIcon !!}
                        </span>
                    @endif
                </h1>
            </div>
        </header>
    @endif

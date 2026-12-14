<?php

namespace Tests\Unit;

use App\Livewire\Articles\News\NewsShow;
use App\Models\NewsCategory;
use App\Models\PagebuilderProject;
use App\Models\Post;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class NewsFullPageBuilderLayoutTest extends TestCase
{
    public function test_legacy_full_page_news_layout_keeps_only_its_middle_content(): void
    {
        $builderHtml = <<<'HTML'
            <main class="rc-news-template" data-template="news-layout-01">
                <section class="rc-news-hero"><h1>Legacy Hero Marker</h1></section>
                <div class="rc-news-shell"><p>Editable Middle Marker</p></div>
                <section class="rc-news-related"><h2>Legacy Related Marker</h2></section>
            </main>
            <aside class="rc-news-related">Unrelated Custom Marker</aside>
            HTML;

        $html = $this->renderNewsShow($builderHtml, 999);

        $this->assertStringContainsString('Editable Middle Marker', $html);
        $this->assertStringNotContainsString('Legacy Hero Marker', $html);
        $this->assertStringNotContainsString('Legacy Related Marker', $html);
        $this->assertStringContainsString('Unrelated Custom Marker', $html);
        $this->assertStringContainsString('data-template-version="2"', $html);
        $this->assertStringContainsString('data-template-scope="content"', $html);
        $this->assertStringContainsString('news-pagebuilder-999', $html);
        $this->assertStringContainsString('Zurück zu News', $html);
        $this->assertSame(1, substr_count($html, 'Synthetic News'));
    }

    public function test_regular_builder_content_is_rendered_between_native_sections(): void
    {
        $html = $this->renderNewsShow(
            '<main data-template="news-layout-01" data-template-version="2" data-template-scope="content" style="padding: 20px"><p style="color: #142536">Regular Builder Marker</p></main>',
            998,
            collect([$this->relatedPost()])
        );

        $this->assertStringContainsString('Regular Builder Marker', $html);
        $this->assertStringContainsString('news-pagebuilder-998', $html);
        $this->assertStringContainsString('Zurück zu News', $html);
        $this->assertStringContainsString('Ähnliche Themen', $html);
        $this->assertStringContainsString('Related News Marker', $html);
        $this->assertStringContainsString('Alle anzeigen', $html);
        $this->assertStringContainsString('data-pagebuilder-project-css="998"', $html);
        $this->assertStringContainsString('.editor-css-marker { color: #084058; }', $html);
        $this->assertSame(1, substr_count($html, '.editor-css-marker { color: #084058; }'));
        $this->assertStringContainsString('data-pagebuilder-project-js="998"', $html);
        $this->assertSame(1, substr_count($html, 'window.newsEditorMarker = true;'));
        $this->assertStringNotContainsString('rc-news-template--content {', $html);
        $this->assertStringContainsString('container mx-auto px-3', $html);
        $this->assertMatchesRegularExpression(
            '/id="news-pagebuilder-998"[^>]*>\s*<div class="container mx-auto px-3">\s*<main/s',
            $html
        );
    }

    public function test_shared_layout_registers_the_pagebuilder_link_share_handler_once(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $newsView = file_get_contents(resource_path('views/livewire/articles/news/news-show.blade.php'));
        $html = view('components.share-link-handler')->render();

        $this->assertSame(1, substr_count($layout, '<x-share-link-handler />'));
        $this->assertStringNotContainsString('data-rc-share-init', $newsView);
        $this->assertSame(1, substr_count($html, 'data-rc-share-init'));
        $this->assertSame(1, substr_count($html, 'window.rcShareInit = true'));
        preg_match_all('/<div[^>]*data-rc-share-notice/s', $html, $shareNotices);
        $this->assertCount(1, $shareNotices[0]);
        $this->assertStringContainsString("window.matchMedia('(hover: hover) and (pointer: fine)')", $html);
        $this->assertStringContainsString("document.execCommand('copy')", $html);
        $this->assertStringContainsString('Link wurde in die Zwischenablage kopiert.', $html);
        $this->assertStringContainsString('[data-news-role="meta"] a[aria-label="Artikel teilen"]', $html);
        $this->assertStringContainsString('link[rel="canonical"]', $html);
        $this->assertStringContainsString('meta[property="og:title"]', $html);
        $this->assertStringContainsString('meta[property="og:description"]', $html);
        $this->assertStringContainsString('text: pageDescription()', $html);
    }

    public function test_default_template_uses_its_own_container_without_a_nested_shell(): void
    {
        $html = $this->renderNewsShow(
            '<section data-template="news-layout-01" data-template-version="2" data-template-scope="content"><div class="container mx-auto px-3" data-news-container="true"><p>Owned Container Marker</p></div></section>',
            997
        );

        $this->assertStringContainsString('Owned Container Marker', $html);
        $this->assertMatchesRegularExpression(
            '/id="news-pagebuilder-997"[^>]*>\s*<section[^>]*>\s*<div class="container mx-auto px-3" data-news-container="true"/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/id="news-pagebuilder-997"[^>]*>\s*<div class="container mx-auto px-3">\s*<section/s',
            $html
        );
    }

    public function test_fallback_uses_first_image_only_as_hero_and_secondary_images_in_content(): void
    {
        $post = $this->newsPost();
        $post->images = [
            ['path' => 'uploads/news/hero.jpg', 'alt' => 'Hero', 'sort' => 1],
            ['path' => 'uploads/news/secondary.jpg', 'alt' => 'Secondary', 'sort' => 2],
        ];
        $post->body = '<h2>Fallback Body Marker</h2><p onfocus="newsXssOne()"><strong>Sicher formatiert</strong>'
            .'<img src=x onerror="newsXssTwo()"><a href="javascript:newsXssThree()">Unsicherer Link</a></p>'
            .'<script>newsXssFour()</script>';
        $post->setRelation('pagebuilderProject', null);
        $post->setRelation('newsCategory', null);

        $html = view('livewire.articles.news.news-show', [
            'post' => $post,
            'relatedPosts' => collect(),
            'isAdminPreview' => false,
            'pagebuilderHtml' => '',
        ])->render();

        $this->assertSame(1, substr_count($html, '/storage/uploads/news/hero.jpg'));
        $this->assertSame(1, substr_count($html, '/storage/uploads/news/secondary.jpg'));
        $this->assertStringContainsString('Fallback Body Marker', $html);
        $this->assertStringContainsString('<strong>Sicher formatiert</strong>', $html);
        $this->assertStringContainsString('<a>Unsicherer Link</a>', $html);
        $this->assertStringNotContainsString('newsXssOne', $html);
        $this->assertStringNotContainsString('newsXssTwo', $html);
        $this->assertStringNotContainsString('newsXssThree', $html);
        $this->assertStringNotContainsString('newsXssFour', $html);
    }

    public function test_article_displays_one_category_and_lead_before_editorial_media(): void
    {
        $post = $this->newsPost();
        $post->published_at = '2026-09-24 08:00:00';
        $post->excerpt = 'Separater groß gesetzter Einstieg';
        $post->images = [['path' => 'uploads/news/hero.jpg', 'alt' => 'Hero', 'sort' => 1]];
        $post->setRelation('pagebuilderProject', null);
        $post->setRelation('newsCategory', new NewsCategory([
            'name' => 'Sehr langes mobiles Nachrichtenthema',
            'color' => '#0c968e',
            'icon' => 'fa-chart-line',
        ]));

        $html = view('livewire.articles.news.news-show', [
            'post' => $post,
            'relatedPosts' => collect(),
            'isAdminPreview' => false,
            'pagebuilderHtml' => '',
        ])->render();

        $this->assertSame(1, substr_count($html, 'Sehr langes mobiles Nachrichtenthema'));
        $this->assertMatchesRegularExpression(
            '/Zurück zu News.*?Sehr langes mobiles Nachrichtenthema.*?<time [^>]+>.*?<h1 .*?Synthetic News.*?Separater groß gesetzter Einstieg.*?<\/header>.*?<figure\s[^>]*app-news-article-photo/s',
            $html
        );
    }

    public function test_only_an_unambiguous_template_intro_moves_before_media(): void
    {
        $component = new class extends NewsShow
        {
            public function split(string $html): array
            {
                return $this->splitPagebuilderLead($html);
            }
        };
        $intro = '<section data-news-role="intro"><p>Geprüfter Texteinstieg für Leser</p></section>';
        $summary = '<section data-news-role="summary">Kurzfassung</section>';
        $template = '<section data-news-container="true">'.$intro.$summary.'</section>';

        $split = $component->split($template);
        $this->assertSame($intro, $split['lead']);
        $this->assertSame('<section data-news-container="true">'.$summary.'</section>', $split['body']);
        $this->assertSame(['lead' => '', 'body' => $intro], $component->split($intro));
        $this->assertSame(['lead' => '', 'body' => $template.$template], $component->split($template.$template));
    }

    public function test_article_return_link_only_restores_valid_list_context(): void
    {
        $component = new class extends NewsShow
        {
            public function newsReturn(Post $post, array $query): string
            {
                return $this->returnToNews($post, $query);
            }
        };
        $post = $this->newsPost();
        $post->id = 41;
        $post->setRelation('newsCategory', new NewsCategory(['slug' => 'ratgeber']));
        $news = route('news.index');

        $this->assertSame($news, $component->newsReturn($post, ['category' => 'ratgeber']));
        $this->assertSame($news.'?category=ratgeber&shown=126#news-post-41', $component->newsReturn(
            $post,
            ['from_news' => '1', 'category' => 'ratgeber', 'shown' => '126']
        ));
        $this->assertSame($news.'#news-post-41', $component->newsReturn(
            $post,
            ['from_news' => '1', 'shown' => '17']
        ));
        $this->assertSame($news, $component->newsReturn($post, ['from_news' => '1', 'category' => ['ratgeber']]));
        $this->assertSame($news, $component->newsReturn($post, ['from_news' => '1', 'category' => 'kfz']));
    }

    public function test_news_title_uses_german_hyphenation_with_a_safe_overflow_fallback(): void
    {
        $post = $this->newsPost();
        $post->title = 'Rechtsschutzversicherungsangelegenheit';
        $post->setRelation('pagebuilderProject', null);
        $post->setRelation('newsCategory', null);

        $html = view('livewire.articles.news.news-show', [
            'post' => $post,
            'relatedPosts' => collect(),
            'isAdminPreview' => false,
            'pagebuilderHtml' => '',
        ])->render();
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression(
            '/<h1[^>]*lang="de"[^>]*class="[^"]*news-detail-title[^"]*"[^>]*>\s*Rechtsschutzversicherungsangelegenheit\s*<\/h1>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.news-detail-title\s*\{[^}]*-webkit-hyphens:\s*auto;[^}]*hyphens:\s*auto;[^}]*overflow-wrap:\s*break-word;[^}]*word-break:\s*normal;/s',
            $css
        );
        $this->assertStringNotContainsString('word-break: break-all', $this->newsTitleCss($css));
    }

    public function test_news_list_retains_preview_content_in_the_editorial_layout(): void
    {
        $post = $this->newsPost();
        $post->excerpt = 'List excerpt marker';
        $post->setRelation('pagebuilderProject', null);
        $post->setRelation('newsCategory', null);

        $posts = new LengthAwarePaginator(
            [$post],
            1,
            6,
            1,
            ['path' => route('news.index')]
        );

        $html = view('livewire.articles.news.news-list', [
            'posts' => $posts,
            'categories' => collect(),
            'selectedCategory' => null,
            'perPage' => 6,
            'isAdminPreview' => false,
        ])->render();

        $this->assertStringContainsString('app-news-index-shell', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-label="News-Beiträge"', $html);
        $this->assertStringContainsString('Synthetic News', $html);
        $this->assertStringContainsString('List excerpt marker', $html);
    }

    private function renderNewsShow(
        string $builderHtml,
        int $projectId,
        $relatedPosts = null
    ): string {
        $post = $this->newsPost();

        $project = new PagebuilderProject([
            'cleaned_html' => $builderHtml,
            'css' => '.editor-css-marker { color: #084058; }',
            'js' => 'window.newsEditorMarker = true;',
        ]);
        $project->id = $projectId;

        $post->setRelation('pagebuilderProject', $project);
        $post->setRelation('newsCategory', null);

        return view('livewire.articles.news.news-show', [
            'post' => $post,
            'relatedPosts' => $relatedPosts ?? collect(),
            'isAdminPreview' => false,
            'pagebuilderHtml' => $this->contentOnlyPagebuilderHtml($builderHtml),
        ])->render();
    }

    private function newsTitleCss(string $css): string
    {
        $start = strpos($css, '.news-detail-title {');

        $this->assertNotFalse($start, 'Die CSS-Regel für den News-Titel fehlt.');

        return substr($css, $start, 240);
    }

    private function contentOnlyPagebuilderHtml(string $html): string
    {
        $component = new class extends NewsShow
        {
            public function normalizePagebuilderHtml(string $html): string
            {
                return $this->contentOnlyPagebuilderHtml($html);
            }
        };

        return $component->normalizePagebuilderHtml($html);
    }

    private function newsPost(): Post
    {
        return new Post([
            'title' => 'Synthetic News',
            'slug' => 'synthetic-news',
            'type' => 'news',
            'body' => '<p>Fallback Body Marker</p>',
            'layout' => 'image_top',
        ]);
    }

    private function relatedPost(): Post
    {
        $post = new Post([
            'title' => 'Related News Marker',
            'slug' => 'related-news-marker',
            'type' => 'news',
        ]);
        $post->setRelation('newsCategory', null);

        return $post;
    }
}

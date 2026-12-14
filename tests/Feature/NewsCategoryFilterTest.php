<?php

namespace Tests\Feature;

use App\Livewire\Articles\News\NewsList;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class NewsCategoryFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->string('key');
            $table->string('value');
            $table->timestamps();
        });
        Schema::create('news_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('sort_order');
        });
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->string('title');
            $table->string('slug');
            $table->text('body');
            $table->unsignedBigInteger('news_category_id');
            $table->unsignedBigInteger('pagebuilder_project_id')->nullable();
            $table->boolean('published');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        DB::table('settings')->insert(['type' => 'webcontent', 'key' => 'news_enabled', 'value' => '1']);
        DB::table('news_categories')->insert([
            ['id' => 1, 'name' => 'Ratgeber', 'slug' => 'ratgeber', 'sort_order' => 1],
            ['id' => 2, 'name' => 'Kfz', 'slug' => 'kfz', 'sort_order' => 2],
            ['id' => 3, 'name' => 'Urteil', 'slug' => 'urteil', 'sort_order' => 3],
        ]);
    }

    public function test_deep_links_keep_category_cache_separate_and_exclude_unpublished_posts(): void
    {
        $this->createPost(1, 1);
        $this->createPost(2, 1);
        $this->createPost(3, 2);
        $this->createPost(4, 1, ['published' => false]);
        $this->createPost(5, 1, ['published_at' => now()->addDay()]);
        $this->createPost(6, 1, ['type' => 'blog']);

        Livewire::withQueryParams(['category' => 'ratgeber'])->test(NewsList::class)
            ->assertViewHas('posts', fn (LengthAwarePaginator $posts) => $posts->modelKeys() === [2, 1])
            ->assertSeeHtml('id="news-post-2"')
            ->assertSeeHtml('from_news=1&amp;category=ratgeber');

        Livewire::withQueryParams(['category' => 'kfz'])->test(NewsList::class)
            ->assertViewHas('posts', fn (LengthAwarePaginator $posts) => $posts->modelKeys() === [3]);
    }

    public function test_changing_category_resets_the_batch_and_offers_a_reset_for_empty_results(): void
    {
        for ($id = 1; $id <= 8; $id++) {
            $this->createPost($id, 1);
        }

        Livewire::withQueryParams(['category' => 'ratgeber'])->test(NewsList::class)
            ->assertViewHas('posts', fn (LengthAwarePaginator $posts) => $posts->count() === 6 && $posts->hasMorePages())
            ->call('loadMore')
            ->assertViewHas('posts', fn (LengthAwarePaginator $posts) => $posts->count() === 8)
            ->assertSeeHtml('from_news=1&amp;category=ratgeber&amp;shown=12')
            ->call('selectCategory', 'urteil')
            ->assertSet('perPage', 6)
            ->assertSee('Zu „Urteil“ sind derzeit keine News verfügbar.')
            ->assertSee('Alle News anzeigen')
            ->call('selectCategory', '')
            ->assertSet('category', '')
            ->assertViewHas('posts', fn (LengthAwarePaginator $posts) => $posts->count() === 6);
    }

    public function test_restored_batch_size_is_bounded_by_eligible_posts_and_invalid_parameters_fall_back(): void
    {
        for ($id = 1; $id <= 121; $id++) {
            $this->createPost($id, 1);
        }
        $this->createPost(122, 2);

        Livewire::withQueryParams(['category' => 'ratgeber', 'shown' => '9000000'])->test(NewsList::class)
            ->assertSet('perPage', 126)
            ->assertViewHas('posts', fn (LengthAwarePaginator $posts) => $posts->count() === 121);

        Livewire::withQueryParams(['category' => ['ratgeber'], 'shown' => ['12']])->test(NewsList::class)
            ->assertSet('category', '')
            ->assertSet('perPage', 6);
    }

    private function createPost(int $id, int $category, array $overrides = []): void
    {
        DB::table('posts')->insert(array_merge([
            'id' => $id,
            'type' => 'news',
            'title' => 'Beitrag '.$id,
            'slug' => 'beitrag-'.$id,
            'body' => 'Zusammenfassung',
            'news_category_id' => $category,
            'published' => true,
            'published_at' => now()->subDay()->addMinutes($id),
        ], $overrides));
    }
}

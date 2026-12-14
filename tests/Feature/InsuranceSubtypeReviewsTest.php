<?php

namespace Tests\Feature;

use App\Livewire\Insurance\ShowSubtype;
use App\Models\ClaimRating;
use App\Models\InsuranceSubtype;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class InsuranceSubtypeReviewsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        Schema::create('insurance_subtypes', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
        });
        Schema::create('insurances', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug');
            $table->string('initials');
            $table->string('logo')->nullable();
        });
        Schema::create('claim_ratings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('insurance_id');
            $table->unsignedInteger('insurance_subtype_id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('status');
            $table->boolean('is_public');
            $table->decimal('rating_score', 6, 3)->nullable();
            $table->json('attachments')->nullable();
            $table->text('moderator_comment')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('insurance_subtypes')->insert([
            ['id' => 1, 'name' => 'Hausratversicherung', 'slug' => 'hausratversicherung'],
            ['id' => 2, 'name' => 'Reiseversicherung', 'slug' => 'reiseversicherung'],
        ]);
        DB::table('insurances')->insert([
            ['id' => 1, 'name' => 'Nordstern', 'slug' => 'nordstern', 'initials' => 'NS'],
            ['id' => 2, 'name' => 'Südlicht', 'slug' => 'suedlicht', 'initials' => 'SL'],
        ]);
    }

    public function test_subtype_shows_public_reviews_in_newest_order_including_legacy_reviews_without_scores(): void
    {
        $this->rating(1, 'Sanierung nach dem Wasserschaden', [
            'status' => ClaimRating::STATUS_PUBLISHED,
            'rating_score' => null,
        ]);
        $this->rating(2, 'Regulierung nach dem Einbruch', ['rating_score' => 0]);
        $this->rating(3, 'Privater Einbruch', ['is_public' => false]);
        $this->rating(4, 'Wartender Einbruch', ['status' => ClaimRating::STATUS_PENDING]);
        $this->rating(5, 'Einbruch einer anderen Sparte', ['insurance_subtype_id' => 2]);
        $this->rating(6, 'Gelöschter Einbruch', ['deleted_at' => now()]);

        $this->subtype()
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->total() === 2
                && $ratings->getCollection()->modelKeys() === [2, 1])
            ->assertSee('Sanierung nach dem Wasserschaden')
            ->assertSee('Keine Gesamtbewertung')
            ->assertDontSee(route('insurance.show-subtype', 'hausratversicherung'))
            ->assertDontSee('Privater Einbruch')
            ->assertDontSee('Wartender Einbruch')
            ->assertDontSee('Einbruch einer anderen Sparte')
            ->assertDontSee('Gelöschter Einbruch');
    }

    public function test_search_matches_visible_summary_or_insurer_within_the_same_public_subtype(): void
    {
        $this->rating(1, 'Reparatur des Türschlosses', ['insurance_id' => 2]);
        $this->rating(2, 'Ersatz für den Schaden', ['moderator_comment' => 'Internes Suchwort']);
        $this->rating(3, 'Reparatur außerhalb der Sparte', ['insurance_subtype_id' => 2]);
        $this->rating(4, 'Private Reparatur', ['is_public' => false]);

        $this->subtype()
            ->set('search', 'Nordstern')
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->getCollection()->modelKeys() === [2])
            ->set('search', 'Reparatur')
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->getCollection()->modelKeys() === [1])
            ->set('search', 'Internes Suchwort')
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->total() === 0)
            ->call('clearSearch')
            ->assertSet('search', '')
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->getCollection()->modelKeys() === [2, 1]);
    }

    public function test_more_reviews_are_available_and_search_restores_the_first_batch(): void
    {
        for ($id = 1; $id <= 11; $id++) {
            $this->rating($id, "Reparatur des Fensters {$id}");
        }

        $this->subtype()
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->count() === 10 && $ratings->hasMorePages())
            ->call('loadMore')
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->count() === 11 && ! $ratings->hasMorePages())
            ->set('search', 'Reparatur')
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->count() === 10 && $ratings->hasMorePages())
            ->call('clearSearch')
            ->assertViewHas('claimRatings', fn (LengthAwarePaginator $ratings) => $ratings->count() === 10 && $ratings->hasMorePages());
    }

    private function subtype()
    {
        return Livewire::test(ShowSubtype::class, ['insuranceSubtype' => InsuranceSubtype::findOrFail(1)]);
    }

    private function rating(int $id, string $summary, array $overrides = []): void
    {
        DB::table('claim_ratings')->insert(array_merge([
            'id' => $id,
            'insurance_id' => 1,
            'insurance_subtype_id' => 1,
            'status' => ClaimRating::STATUS_RATED,
            'is_public' => true,
            'rating_score' => 0.6,
            'attachments' => json_encode(['scorings' => ['ai_overall_comment' => $summary]], JSON_THROW_ON_ERROR),
            'created_at' => now()->startOfDay()->addMinutes($id),
            'updated_at' => now()->startOfDay()->addMinutes($id),
        ], $overrides));
    }
}

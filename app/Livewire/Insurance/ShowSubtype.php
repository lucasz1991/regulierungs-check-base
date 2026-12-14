<?php

namespace App\Livewire\Insurance;

use App\Models\InsuranceSubtype;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowSubtype extends Component
{
    private const PAGE_SIZE = 10;

    public InsuranceSubtype $insuranceSubtype;
    public string $search = '';

    #[Locked]
    public int $visibleReviews = self::PAGE_SIZE;

    public function mount(InsuranceSubtype $insuranceSubtype): void
    {
        $this->insuranceSubtype = $insuranceSubtype;
    }

    public function updatingSearch(): void
    {
        $this->visibleReviews = self::PAGE_SIZE;
    }

    public function clearSearch(): void
    {
        $this->reset('search', 'visibleReviews');
    }

    public function loadMore(): void
    {
        $this->visibleReviews += self::PAGE_SIZE;
    }

    public function render()
    {
        $search = trim($this->search);
        $claimRatings = $this->insuranceSubtype->publishedClaimRatings()
            ->with(['insurance', 'insuranceSubtype', 'user'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%' . $search . '%';

                $query->where(function (Builder $reviews) use ($pattern): void {
                    $reviews->whereHas('insurance', fn (Builder $insurance) => $insurance->where('name', 'like', $pattern))
                        ->orWhere('attachments->scorings->ai_overall_comment', 'like', $pattern);
                });
            })
            ->latest()
            ->orderByDesc('id')
            ->paginate($this->visibleReviews, page: 1);

        return view('livewire.insurance.show-subtype', [
            'claimRatings' => $claimRatings,
            'isSearching' => $search !== '',
        ])->layout('layouts.app');
    }
}

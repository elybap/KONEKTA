<?php

namespace App\Livewire;

use App\Models\AcademicResource;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ResourceLibraryBrowser extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    public const CATEGORIES = [
        'All',
        'Notes',
        'Reviewers',
        'Presentations',
        'Study Guides',
        'Practice Activities',
        'Other Materials',
    ];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectCategory(string $category): void
    {
        $this->category = $category === 'All' ? '' : $category;
        $this->resetPage();
    }

    public function render(): View
    {
        $resources = AcademicResource::query()
            ->with('user')
            ->withCount('loves')
            ->withExists(['loves' => fn ($q) => $q->where('user_id', auth()->id())])
            ->when($this->search !== '', function ($query): void {
                $term = $this->search;
                $query->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when($this->category !== '', fn ($query) => $query->where('category', $this->category))
            ->latest()
            ->paginate(12);

        return view('livewire.resource-library-browser', [
            'resources' => $resources,
            'categories' => self::CATEGORIES,
        ]);
    }
}

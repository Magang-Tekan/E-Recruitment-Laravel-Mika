<?php

namespace App\Livewire\Admin\OfferingLetterTemplate;

use App\Models\OfferingLetterTemplate;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function toggleActive(int $id): void
    {
        $template = OfferingLetterTemplate::findOrFail($id);
        $template->update(['is_active' => !$template->is_active]);
    }

    public function duplicate(int $id): void
    {
        $template = OfferingLetterTemplate::findOrFail($id);
        OfferingLetterTemplate::create([
            'name' => $template->name . ' (Copy)',
            'employee_type' => $template->employee_type,
            'content' => $template->content,
            'header_html' => $template->header_html,
            'footer_html' => $template->footer_html,
            'settings' => $template->settings,
            'is_active' => false,
            'created_by' => Auth::id(),
        ]);

        session()->flash('success', 'Template berhasil diduplikasi.');
    }

    public function delete(int $id): void
    {
        OfferingLetterTemplate::findOrFail($id)->delete();
        session()->flash('success', 'Template berhasil dihapus.');
    }

    public function render()
    {
        $stats = [
            'total' => OfferingLetterTemplate::count(),
            'active' => OfferingLetterTemplate::where('is_active', true)->count(),
            'inactive' => OfferingLetterTemplate::where('is_active', false)->count(),
        ];

        $templates = OfferingLetterTemplate::with('creator')
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('employee_type', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(10);

        return view('livewire.admin.offering-letter-template.index', [
            'templates' => $templates,
            'stats' => $stats,
        ])->layout('layouts.app');
    }
}

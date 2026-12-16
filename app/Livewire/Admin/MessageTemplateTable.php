<?php

namespace App\Livewire\Admin;

use App\Livewire\Traits\WithTableSkeleton;
use App\Models\MessageTemplate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class MessageTemplateTable extends Component
{
    use WithPagination, WithTableSkeleton;

    public $search = '';
    public $statusFilter = '';
    public $perPage = 15;

    public string $formStatus = 'Reviewed';
    public string $formTitle = '';
    public string $formBody = '';
    public int $formSortOrder = 1;
    public bool $formIsActive = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    private function isCurrentUserAdmin(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin'])));
    }

    public function saveTemplate(?int $id, string $status, string $title, string $body, int $sortOrder = 1, bool $isActive = true): bool
    {
        if (! $this->isCurrentUserAdmin()) {
            abort(403);
        }

        $this->formStatus = $status;
        $this->formTitle = trim($title);
        $this->formBody = trim($body);
        $this->formSortOrder = max(0, $sortOrder);
        $this->formIsActive = $isActive;

        $this->validate([
            'formStatus'    => ['required', Rule::in(array_keys(MessageTemplate::STATUS_LABELS))],
            'formTitle'     => 'required|string|max:120',
            'formBody'      => 'required|string|max:2000',
            'formSortOrder' => 'required|integer|min:0|max:999',
        ], [
            'formTitle.required' => 'Judul/nama variasi template wajib diisi.',
            'formBody.required'  => 'Isi pesan template wajib diisi.',
        ]);

        $payload = [
            'status'     => $this->formStatus,
            'title'      => $this->formTitle,
            'body'       => $this->formBody,
            'sort_order' => $this->formSortOrder,
            'is_active'  => $this->formIsActive,
        ];

        if ($id) {
            $template = MessageTemplate::findOrFail($id);
            $template->update($payload);
            session()->flash('update', 'Template pesan berhasil diperbarui.');
        } else {
            MessageTemplate::create($payload);
            session()->flash('create', 'Template pesan baru berhasil ditambahkan.');
        }

        return true;
    }

    public function setTemplateActive(int $id, bool $isActive): void
    {
        if (! $this->isCurrentUserAdmin()) {
            abort(403);
        }

        $template = MessageTemplate::find($id);
        if (! $template) {
            return;
        }

        $template->update(['is_active' => $isActive]);
    }

    public function toggleActive(int $id): void
    {
        if (! $this->isCurrentUserAdmin()) {
            abort(403);
        }

        $template = MessageTemplate::find($id);
        if (! $template) {
            return;
        }

        $this->setTemplateActive($id, ! $template->is_active);
    }

    public function deleteTemplate(int $id): void
    {
        if (! $this->isCurrentUserAdmin()) {
            abort(403);
        }

        $template = MessageTemplate::find($id);
        if (! $template) {
            return;
        }

        $template->delete();
        session()->flash('delete', 'Template pesan berhasil dihapus.');
    }

    public function render()
    {
        $query = MessageTemplate::query();

        if (! empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        if (! empty($this->search)) {
            $search = strtolower(trim($this->search));
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(title) LIKE ?', ['%' . $search . '%'])
                  ->orWhereRaw('LOWER(body) LIKE ?', ['%' . $search . '%'])
                  ->orWhereRaw('LOWER(status) LIKE ?', ['%' . $search . '%']);
            });
        }

        $templates = $query->orderBy('status', 'asc')
            ->orderBy('id', 'asc')
            ->paginate($this->perPage);

        return view('livewire.admin.message-template.table', [
            'templates'    => $templates,
            'statusLabels' => MessageTemplate::STATUS_LABELS,
        ]);
    }
}

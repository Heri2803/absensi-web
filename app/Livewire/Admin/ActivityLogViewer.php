<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Jejak audit lintas role — hanya Super Admin. Read-only: log tidak bisa
 * diedit/dihapus dari sini.
 */
class ActivityLogViewer extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $userFilter = '';

    #[Url]
    public string $eventFilter = '';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    public function mount(): void
    {
        $this->authorize('view-activity-log');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'userFilter', 'eventFilter', 'dari', 'sampai'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'userFilter', 'eventFilter', 'dari', 'sampai']);
        $this->resetPage();
    }

    #[Computed]
    public function logs()
    {
        return ActivityLog::query()
            ->with(['user:id,name'])
            ->when($this->search !== '', fn ($q) => $q->where('description', 'like', "%{$this->search}%"))
            ->when($this->userFilter !== '', fn ($q) => $q->where('user_id', $this->userFilter))
            ->when($this->eventFilter !== '', fn ($q) => $q->where('event', $this->eventFilter))
            ->when($this->dari !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->dari))
            ->when($this->sampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->sampai))
            ->latest('id')
            ->paginate(25);
    }

    #[Computed]
    public function actors()
    {
        return User::whereIn('id', ActivityLog::query()->distinct()->pluck('user_id')->filter())
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function events()
    {
        return ActivityLog::query()->distinct()->orderBy('event')->pluck('event');
    }

    public function render()
    {
        return view('livewire.admin.activity-log-viewer')->layout('layouts.app');
    }
}

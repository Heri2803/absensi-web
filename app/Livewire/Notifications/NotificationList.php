<?php

namespace App\Livewire\Notifications;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class NotificationList extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function notifications()
    {
        return auth()->user()
            ->notifications()
            ->when($this->filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->paginate(20);
    }

    #[Computed]
    public function unreadCount(): int
    {
        return auth()->user()->unreadNotifications()->count();
    }

    public function markAsRead(string $id): void
    {
        auth()->user()->notifications()->whereKey($id)->update(['read_at' => now()]);

        unset($this->notifications, $this->unreadCount);
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();

        unset($this->notifications, $this->unreadCount);
    }

    public function destroyRead(): void
    {
        auth()->user()->readNotifications()->delete();

        unset($this->notifications, $this->unreadCount);

        session()->flash('status', 'Notifikasi yang sudah dibaca dihapus.');
    }

    public function render()
    {
        return view('livewire.notifications.notification-list')->layout('layouts.app');
    }
}

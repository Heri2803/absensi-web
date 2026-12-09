<?php

namespace App\Livewire\SpecialRequest;

use App\Enums\RequestStatus;
use App\Exceptions\SpecialRequestException;
use App\Models\SpecialRequest;
use App\Services\SpecialRequestService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SpecialApprovalList extends Component
{
    use WithPagination;

    #[Url]
    public string $statusFilter = 'pending';

    public ?int $rejectingId = null;

    public string $rejectionReason = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        $this->authorize('approve-special');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    private function scopeQuery(Builder $query): Builder
    {
        $user = auth()->user();

        $query->where('user_id', '!=', $user->id);

        if ($user->can('view-all-attendance')) {
            return $query;
        }

        return $query->whereIn('user_id', $user->subordinates()->pluck('id'));
    }

    #[Computed]
    public function requests()
    {
        return $this->scopeQuery(SpecialRequest::query())
            ->with(['user:id,name,jabatan', 'approver:id,name'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByRaw("status = 'pending' desc")
            ->orderByDesc('created_at')
            ->paginate(15);
    }

    #[Computed]
    public function pendingCount(): int
    {
        return $this->scopeQuery(SpecialRequest::query())
            ->where('status', RequestStatus::Pending)
            ->count();
    }

    public function approve(int $id, SpecialRequestService $service): void
    {
        $this->errorMessage = '';

        $request = SpecialRequest::findOrFail($id);
        $this->authorize('approve', $request);

        try {
            $service->approve($request, auth()->user());
        } catch (SpecialRequestException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        unset($this->requests, $this->pendingCount);

        session()->flash('status', 'Pengajuan disetujui.');
    }

    public function startReject(int $id): void
    {
        $request = SpecialRequest::findOrFail($id);
        $this->authorize('approve', $request);

        $this->rejectingId = $id;
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function confirmReject(SpecialRequestService $service): void
    {
        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejectionReason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $request = SpecialRequest::findOrFail($this->rejectingId);
        $this->authorize('approve', $request);

        $service->reject($request, auth()->user(), $this->rejectionReason);

        $this->rejectingId = null;
        $this->rejectionReason = '';
        unset($this->requests, $this->pendingCount);

        session()->flash('status', 'Pengajuan ditolak.');
    }

    public function cancelReject(): void
    {
        $this->rejectingId = null;
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function revoke(int $id, SpecialRequestService $service): void
    {
        $this->errorMessage = '';

        $request = SpecialRequest::findOrFail($id);
        $this->authorize('revoke', $request);

        try {
            $service->revoke($request);
        } catch (SpecialRequestException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        unset($this->requests, $this->pendingCount);

        session()->flash('status', 'Persetujuan ditarik.');
    }

    public function render()
    {
        return view('livewire.special-request.special-approval-list')->layout('layouts.app');
    }
}

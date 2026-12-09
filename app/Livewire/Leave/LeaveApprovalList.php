<?php

namespace App\Livewire\Leave;

use App\Enums\RequestStatus;
use App\Exceptions\LeaveException;
use App\Models\LeaveRequest;
use App\Services\LeaveBalanceService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class LeaveApprovalList extends Component
{
    use WithPagination;

    #[Url]
    public string $statusFilter = 'pending';

    public ?int $rejectingId = null;

    public string $rejectionReason = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        $this->authorize('approve-leave');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    /**
     * Yang tampil hanya pengajuan orang yang berada di bawah wewenang user.
     * Pengajuan sendiri dikecualikan — tidak ada yang boleh menyetujui cutinya
     * sendiri, jadi menampilkannya hanya menimbulkan salah paham.
     */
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
        return $this->scopeQuery(LeaveRequest::query())
            ->with(['user:id,name,jabatan', 'approver:id,name'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByRaw("status = 'pending' desc")
            ->orderByDesc('created_at')
            ->paginate(15);
    }

    #[Computed]
    public function pendingCount(): int
    {
        return $this->scopeQuery(LeaveRequest::query())
            ->where('status', RequestStatus::Pending)
            ->count();
    }

    public function approve(int $id, LeaveBalanceService $service): void
    {
        $this->errorMessage = '';

        $request = LeaveRequest::findOrFail($id);
        $this->authorize('approve', $request);

        try {
            $service->approve($request, auth()->user());
        } catch (LeaveException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        unset($this->requests, $this->pendingCount);

        session()->flash('status', 'Pengajuan disetujui.');
    }

    public function startReject(int $id): void
    {
        $request = LeaveRequest::findOrFail($id);
        $this->authorize('approve', $request);

        $this->rejectingId = $id;
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function confirmReject(LeaveBalanceService $service): void
    {
        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejectionReason.required' => 'Alasan penolakan wajib diisi.',
            'rejectionReason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $request = LeaveRequest::findOrFail($this->rejectingId);
        $this->authorize('approve', $request);

        try {
            $service->reject($request, auth()->user(), $this->rejectionReason);
        } catch (LeaveException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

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

    /**
     * Menarik kembali pengajuan yang sudah disetujui: saldo dikembalikan dan
     * baris absensi cuti dihapus.
     */
    public function revoke(int $id, LeaveBalanceService $service): void
    {
        $this->errorMessage = '';

        $request = LeaveRequest::findOrFail($id);
        $this->authorize('revoke', $request);

        try {
            $service->revoke($request);
        } catch (LeaveException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        unset($this->requests, $this->pendingCount);

        session()->flash('status', 'Persetujuan ditarik, saldo cuti dikembalikan.');
    }

    public function render()
    {
        return view('livewire.leave.leave-approval-list')->layout('layouts.app');
    }
}

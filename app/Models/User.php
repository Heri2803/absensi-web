<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasPushSubscriptions, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'nip',
        'name',
        'email',
        'password',
        'branch_id',
        'supervisor_id',
        'jabatan',
        'phone',
        'avatar_path',
        'joined_at',
        'gaji_pokok',
        'auto_finalize_payroll',
        'estimasi_gaji_visible',
        'bank_code',
        'bank_account_no',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'joined_at' => 'date',
        'gaji_pokok' => 'integer',
        'auto_finalize_payroll' => 'boolean',
        'estimasi_gaji_visible' => 'boolean',
        'is_active' => 'boolean',
    ];

    // ---------------------------------------------------------------- Relasi

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'supervisor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function specialRequests(): HasMany
    {
        return $this->hasMany(SpecialRequest::class);
    }

    public function toolActivityLogs(): HasMany
    {
        return $this->hasMany(ToolActivityLog::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    /**
     * Komponen gaji yang berlaku untuk karyawan ini (enrollment + nominal /
     * override rate per-orang).
     */
    public function payrollComponents(): BelongsToMany
    {
        return $this->belongsToMany(PayrollComponent::class)
            ->withPivot(['nominal', 'rate_override', 'aktif'])
            ->withTimestamps();
    }

    // ----------------------------------------------------------------- Scope

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Bawahan langsung user tertentu. Dipakai untuk membatasi daftar approval
     * milik Manager agar hanya melihat timnya sendiri.
     */
    public function scopeSupervisedBy(Builder $query, self $supervisor): Builder
    {
        return $query->where('supervisor_id', $supervisor->id);
    }

    // ---------------------------------------------------------------- Helper

    public function leaveBalanceFor(?int $tahun = null): ?LeaveBalance
    {
        return $this->leaveBalances()
            ->where('tahun', $tahun ?? now()->year)
            ->first();
    }

    public function todayAttendance(): ?Attendance
    {
        return $this->attendances()
            ->whereDate('tanggal', today())
            ->first();
    }

    /**
     * Jadwal kerja yang berlaku: override cabang kalau ada, jika tidak pakai
     * jadwal global (branch_id NULL).
     */
    public function workSchedule(): ?WorkSchedule
    {
        return WorkSchedule::resolveFor($this->branch_id);
    }

    public function isSupervisorOf(self $user): bool
    {
        return $user->supervisor_id === $this->id;
    }

    public function hasPushEnabled(): bool
    {
        return $this->pushSubscriptions()->exists();
    }

    // -------------------------------------------------------------- Audit log

    protected function describeActivity(string $eloquentEvent): ?array
    {
        return match ($eloquentEvent) {
            'created' => ['event' => 'user-dibuat', 'description' => "Membuat akun {$this->name}"],
            'deleted' => ['event' => 'user-dihapus', 'description' => "Menghapus akun {$this->name}"],
            'updated' => $this->describeUpdate(),
            default => null,
        };
    }

    /**
     * @return array{event: string, description: string, properties?: array<string, mixed>}|null
     */
    private function describeUpdate(): ?array
    {
        if ($this->wasChanged('is_active')) {
            $verb = $this->is_active ? 'Mengaktifkan' : 'Menonaktifkan';

            return ['event' => 'user-status', 'description' => "{$verb} akun {$this->name}"];
        }

        // Kolom teknis & rahasia tidak layak jadi jejak audit.
        $changed = array_values(array_diff(
            array_keys($this->getChanges()),
            ['updated_at', 'password', 'remember_token', 'email_verified_at']
        ));

        if ($changed === []) {
            return null;
        }

        return [
            'event' => 'user-diubah',
            'description' => "Mengubah data akun {$this->name}",
            'properties' => ['fields' => $changed],
        ];
    }
}

<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/**
 * Menyisipkan pencatatan audit otomatis pada event Eloquent. Model yang memakai
 * trait ini WAJIB mengimplementasikan describeActivity() untuk menentukan
 * kalimat log — kembalikan null agar sebuah event dilewati (mis. update yang
 * hanya menyentuh kolom teknis).
 *
 * Bentuk kembalian describeActivity():
 *   ['event' => 'slug', 'description' => 'Kalimat', 'properties' => [...]]
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($model) => $model->recordActivity('created'));
        static::updated(fn ($model) => $model->recordActivity('updated'));
        static::deleted(fn ($model) => $model->recordActivity('deleted'));
    }

    public function recordActivity(string $eloquentEvent): void
    {
        $entry = $this->describeActivity($eloquentEvent);

        if ($entry === null) {
            return;
        }

        ActivityLog::record(
            $entry['event'] ?? $eloquentEvent,
            $entry['description'],
            $this,
            $entry['properties'] ?? [],
        );
    }

    /**
     * Kolom yang benar-benar berubah, membuang kolom teknis. Berguna agar
     * update yang hanya menyentuh timestamp tidak menghasilkan log kosong.
     *
     * @param  array<int, string>  $ignore
     * @return array<int, string>
     */
    protected function changedColumns(array $ignore = ['updated_at', 'created_at']): array
    {
        return array_values(array_diff(array_keys($this->getChanges()), $ignore));
    }

    /**
     * @return array{event?: string, description: string, properties?: array<string, mixed>}|null
     */
    abstract protected function describeActivity(string $eloquentEvent): ?array;
}

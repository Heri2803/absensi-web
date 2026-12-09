<?php

namespace App\Livewire\Reports;

use Livewire\Component;

class ReportIndex extends Component
{
    public function mount(): void
    {
        $this->authorize('view-reports');
    }

    public function render()
    {
        return view('livewire.reports.report-index', [
            'canExport' => auth()->user()->can('export-reports'),
            'canViewTools' => auth()->user()->can('view-reports'),
        ])->layout('layouts.app');
    }
}

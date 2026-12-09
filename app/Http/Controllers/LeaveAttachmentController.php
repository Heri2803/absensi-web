<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class LeaveAttachmentController extends Controller
{
    public const DISK = 'local';

    /**
     * Lampiran pengajuan (surat dokter dll) berisi data kesehatan, jadi
     * disimpan di disk privat dan setiap akses diperiksa Policy.
     */
    public function show(LeaveRequest $leaveRequest): HttpResponse
    {
        $this->authorize('view', $leaveRequest);

        $path = $leaveRequest->lampiran_path;

        abort_if(blank($path) || ! Storage::disk(self::DISK)->exists($path), 404);

        return new Response(Storage::disk(self::DISK)->get($path), 200, [
            'Content-Type' => Storage::disk(self::DISK)->mimeType($path) ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=3600',
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
        ]);
    }
}

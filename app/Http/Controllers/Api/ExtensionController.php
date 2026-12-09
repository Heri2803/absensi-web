<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreActivityRequest;
use App\Models\JobToolMapping;
use App\Services\ToolActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExtensionController extends Controller
{
    public function __construct(private readonly ToolActivityService $activity) {}

    /**
     * Daftar domain yang perlu dipantau extension untuk user ini. Extension
     * hanya melacak domain yang relevan, bukan seluruh riwayat browsing —
     * membatasi pelacakan ke tool kerja yang memang dipetakan.
     */
    public function config(Request $request): JsonResponse
    {
        $domains = JobToolMapping::active()
            ->forUser($request->user())
            ->pluck('url_domain')
            ->unique()
            ->values();

        return response()->json([
            'user' => [
                'name' => $request->user()->name,
                'nip' => $request->user()->nip,
            ],
            'tracked_domains' => $domains,
            // Menit interval kirim; extension boleh memakainya sebagai acuan.
            'heartbeat_minutes' => 5,
            'min_segment_seconds' => ToolActivityService::MIN_SEGMENT_SECONDS,
        ]);
    }

    /**
     * Menerima satu batch segmen aktivitas.
     */
    public function heartbeat(StoreActivityRequest $request): JsonResponse
    {
        $result = $this->activity->ingest($request->user(), $request->validated('segments'));

        return response()->json([
            'status' => 'ok',
            'stored' => $result['stored'],
            'matched' => $result['matched'],
            'skipped' => $result['skipped'],
        ]);
    }
}

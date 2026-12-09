<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /**
     * Mendaftarkan perangkat. Satu user boleh punya banyak langganan — HP,
     * laptop kantor, laptop rumah — dan endpoint menjadi identitas uniknya.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:500'],
            'keys.p256dh' => ['required', 'string'],
            'keys.auth' => ['required', 'string'],
            'device_label' => ['nullable', 'string', 'max:255'],
        ]);

        $subscription = $request->user()->updatePushSubscription(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
        );

        $subscription->forceFill([
            'device_label' => $data['device_label'] ?? null,
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'last_used_at' => now(),
        ])->save();

        return response()->json(['status' => 'ok']);
    }

    /**
     * Dipanggil saat user mencabut perangkat tertentu dari daftar.
     */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:500'],
        ]);

        $request->user()->deletePushSubscription($data['endpoint']);

        return response()->json(['status' => 'ok']);
    }
}

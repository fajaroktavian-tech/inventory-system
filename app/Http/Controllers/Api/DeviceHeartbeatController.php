<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceHeartbeat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceHeartbeatController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $token = config('device.heartbeat_token');

        if (! $token) {
            return response()->json(['message' => 'Heartbeat belum dikonfigurasi.'], 503);
        }

        if (! hash_equals($token, (string) $request->header('X-Device-Token'))) {
            return response()->json(['message' => 'Token tidak valid.'], 401);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'in:ABSEN-01,ABSEN-02,LAYANAN-01'],
            'hostname' => ['nullable', 'string', 'max:100'],
            'meta' => ['nullable', 'array'],
        ]);

        $device = DeviceHeartbeat::where('code', $data['code'])->firstOrFail();
        $device->update([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
            'hostname' => $data['hostname'] ?? $device->hostname,
            'meta' => $data['meta'] ?? $device->meta,
        ]);

        return response()->json(['ok' => true, 'code' => $device->code, 'server_time' => now()->toIso8601String()]);
    }
}

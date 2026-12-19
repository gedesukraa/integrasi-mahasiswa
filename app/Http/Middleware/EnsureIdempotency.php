<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Runs before FormRequest so unique:mahasiswas,nim does not block replay (201) or conflict (409).
class EnsureIdempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! $key) {
            return response()->json([
                'success' => false,
                'message' => 'Header Idempotency-Key wajib diisi.',
                'data' => null,
            ], 400);
        }

        $hash = hash('sha256', json_encode($request->only(['nim', 'nama', 'angkatan', 'jurusan'])));
        $saved = IdempotencyKey::where('key', $key)->first();

        if ($saved) {
            if ($saved->request_hash !== $hash) {
                return response()->json([
                    'success' => false,
                    'message' => 'Idempotency-Key telah dipakai untuk payload berbeda.',
                    'data' => null,
                ], 409);
            }

            return response()->json($saved->response_body, $saved->status_code)
                ->header('Idempotency-Replayed', 'true');
        }

        $response = $next($request);

        if ($response->getStatusCode() === 201) {
            IdempotencyKey::create([
                'key' => $key,
                'request_hash' => $hash,
                'response_body' => json_decode($response->getContent(), true),
                'status_code' => 201,
            ]);
            $response->headers->set('Idempotency-Replayed', 'false');
        }

        return $response;
    }
}

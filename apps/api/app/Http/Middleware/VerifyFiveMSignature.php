<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class VerifyFiveMSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = (string) config('integrations.fivem.key');
        $secret = (string) config('integrations.fivem.secret');
        $key = (string) $request->header('X-PCR-Key');
        $timestamp = (string) $request->header('X-PCR-Timestamp');
        $nonce = (string) $request->header('X-PCR-Nonce');
        $signature = (string) $request->header('X-PCR-Signature');

        if (! $configuredKey || ! $secret || ! hash_equals($configuredKey, $key)) {
            return $this->unauthorized('Integration credentials are not configured or invalid.');
        }

        $tolerance = (int) config('integrations.fivem.clock_tolerance_seconds', 300);
        if (! ctype_digit($timestamp) || abs(now()->timestamp - (int) $timestamp) > $tolerance) {
            return $this->unauthorized('The request timestamp is outside the allowed window.');
        }

        if (! preg_match('/^[A-Za-z0-9_-]{16,128}$/', $nonce)) {
            return $this->unauthorized('The request nonce is invalid.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$nonce.'.'.$request->getContent(), $secret);
        if (! preg_match('/^[a-f0-9]{64}$/', $signature) || ! hash_equals($expected, $signature)) {
            return $this->unauthorized('The request signature is invalid.');
        }

        if (! Cache::add('fivem-sync-nonce:'.$nonce, true, now()->addSeconds($tolerance))) {
            return $this->unauthorized('The request nonce has already been used.');
        }

        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 401);
    }
}

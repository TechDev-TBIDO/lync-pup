<?php

namespace App\Support;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * C-02 (IAS2 report): writes security events (sign-ins, failures, lockouts,
 * denied access, exports) to the security_events table.
 *
 * Rules: never store a password, token or key. Context keys that look
 * sensitive are dropped, long URL segments (reset/verify/invitation tokens)
 * are redacted, and an unknown email is stored only as a short hash. A write
 * failure must never break the request being logged.
 */
class SecurityLog
{
    private const SENSITIVE_KEY = '/pass|token|secret|key|authorization|cookie/i';

    public static function record(string $event, array $detail = [], ?User $user = null): void
    {
        try {
            $request = request();
            $user ??= auth()->user();

            SecurityEvent::create([
                'event' => $event,
                'user_id' => $user?->id,
                'role' => $user?->role,
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
                'method' => $request?->method(),
                'path' => $request ? self::cleanPath($request->path()) : null,
                'detail' => $detail === [] ? null : self::clean($detail),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Security log write failed: '.$e->getMessage());
        }
    }

    /** Short, non reversible stand-in for an email address typed at login. */
    public static function emailHash(?string $email): ?string
    {
        return $email === null || $email === '' ? null : substr(hash('sha256', strtolower(trim($email))), 0, 12);
    }

    public static function cleanPath(string $path): string
    {
        $path = '/'.ltrim($path, '/');

        return mb_substr(preg_replace('#/[A-Za-z0-9_-]{30,}#', '/{redacted}', $path), 0, 255);
    }

    private static function clean(array $detail): array
    {
        $out = [];

        foreach ($detail as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY, $key)) {
                continue;
            }

            $out[$key] = is_array($value) ? self::clean($value) : $value;
        }

        return $out;
    }
}

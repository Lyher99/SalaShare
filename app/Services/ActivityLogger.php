<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class ActivityLogger
{
    /**
     * Keys whose values are never persisted in audit log metadata.
     *
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'bot_token',
        'token',
        'secret',
        'remember_token',
        'authorization',
        'cookie',
        'csrf',
        '_token',
    ];

    /**
     * Record a safe, append-only activity log entry without risking primary workflows.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $action,
        string $summary,
        ?string $targetType = null,
        int|string|null $targetId = null,
        array $metadata = [],
        ?User $actor = null,
        ?Request $request = null,
    ): void {
        try {
            $request ??= (! app()->runningInConsole() && app()->bound('request')) ? app('request') : null;
            $user = $actor ?? Auth::user();
            $sanitized = $this->sanitize($metadata);

            ActivityLog::create([
                'user_id' => $user?->id,
                'actor_name' => $user?->name ? Str::limit($user->name, 160, '') : (isset($sanitized['email']) && is_string($sanitized['email']) ? Str::limit($sanitized['email'], 160, '') : null),
                'actor_role' => $user?->role,
                'action' => Str::limit($action, 80, ''),
                'target_type' => $targetType !== null ? Str::limit($targetType, 40, '') : null,
                'target_id' => $targetId !== null ? Str::limit((string) $targetId, 64, '') : null,
                'summary' => Str::limit($summary, 255, '…'),
                'metadata' => $sanitized !== [] ? $sanitized : null,
                'ip_address' => $request instanceof Request ? $request->ip() : null,
                'user_agent' => $request instanceof Request && $request->userAgent() !== null
                    ? Str::limit($request->userAgent(), 255, '')
                    : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Recursively drop sensitive keys so secrets never enter the audit table.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sanitize(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(Str::lower($key), self::REDACTED_KEYS, true)) {
                $clean[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitize($value);

                continue;
            }

            if (is_string($value)) {
                $clean[$key] = Str::limit($value, 255, '…');

                continue;
            }

            if (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}

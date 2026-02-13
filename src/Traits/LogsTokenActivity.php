<?php

namespace IndieSystems\ActivityMonitor\Traits;

use Laravel\Sanctum\PersonalAccessToken;

/**
 * Trait for logging Sanctum token lifecycle events to the activity log.
 *
 * Use in controllers that manage API tokens:
 *   use LogsTokenActivity;
 *
 *   $this->logTokenCreated($token);
 *   $this->logTokenRevoked($token, 'User requested');
 */
trait LogsTokenActivity
{
    /**
     * Log token creation.
     */
    protected function logTokenCreated(PersonalAccessToken $token, $subscription = null, array $extra = []): void
    {
        activity('token')
            ->causedBy(auth()->user())
            ->performedOn($token)
            ->withProperties(array_merge([
                'token_id' => $token->id,
                'token_name' => $token->name,
                'subscription_id' => $subscription?->id ?? null,
                'expires_at' => $token->expires_at,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ], $extra))
            ->event('created')
            ->log('API token created');
    }

    /**
     * Log token renewal (old token replaced by new).
     */
    protected function logTokenRenewed(PersonalAccessToken $newToken, PersonalAccessToken $oldToken, array $extra = []): void
    {
        activity('token')
            ->causedBy(auth()->user())
            ->performedOn($newToken)
            ->withProperties(array_merge([
                'new_token_id' => $newToken->id,
                'old_token_id' => $oldToken->id,
                'token_name' => $newToken->name,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ], $extra))
            ->event('renewed')
            ->log('API token renewed');
    }

    /**
     * Log token revocation.
     */
    protected function logTokenRevoked(PersonalAccessToken $token, string $reason = '', array $extra = []): void
    {
        activity('token')
            ->causedBy(auth()->user())
            ->performedOn($token)
            ->withProperties(array_merge([
                'token_id' => $token->id,
                'token_name' => $token->name,
                'reason' => $reason,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ], $extra))
            ->event('revoked')
            ->log('API token revoked');
    }

    /**
     * Log suspicious token activity.
     */
    protected function logSuspiciousTokenActivity(PersonalAccessToken $token, string $reason, array $extra = []): void
    {
        activity('security')
            ->causedBy(auth()->user())
            ->performedOn($token)
            ->withProperties(array_merge([
                'token_id' => $token->id,
                'token_name' => $token->name,
                'reason' => $reason,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ], $extra))
            ->event('suspicious_activity')
            ->log('Suspicious token activity detected');
    }

    /**
     * Log failed token authentication attempt.
     */
    protected function logFailedTokenAuth(string $tokenFragment, string $reason = '', array $extra = []): void
    {
        activity('security')
            ->causedBy(auth()->user())
            ->withProperties(array_merge([
                'token_fragment' => substr($tokenFragment, 0, 10) . '...',
                'reason' => $reason,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'endpoint' => request()->path(),
            ], $extra))
            ->event('auth_failed')
            ->log('Token authentication failed');
    }

    /**
     * Log master/admin token usage for sensitive operations.
     */
    protected function logMasterTokenUsage(PersonalAccessToken $token, string $action, array $extra = []): void
    {
        activity('admin')
            ->causedBy(auth()->user())
            ->performedOn($token)
            ->withProperties(array_merge([
                'token_id' => $token->id,
                'action' => $action,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'endpoint' => request()->path(),
            ], $extra))
            ->event('master_token_used')
            ->log('Master token used for ' . $action);
    }
}

<?php

namespace IndieSystems\ActivityMonitor\Observers;

use Laravel\Sanctum\PersonalAccessToken;

class PersonalAccessTokenObserver
{
    public function created(PersonalAccessToken $token): void
    {
        activity('token')
            ->causedBy($token->tokenable ?? auth()->user())
            ->performedOn($token)
            ->withProperties([
                'token_id' => $token->id,
                'token_name' => $token->name,
                'abilities' => $token->abilities,
                'expires_at' => $token->expires_at,
                'ip_address' => request()->ip(),
            ])
            ->event('created')
            ->log('API token created');
    }

    public function deleted(PersonalAccessToken $token): void
    {
        activity('token')
            ->causedBy($token->tokenable ?? auth()->user())
            ->performedOn($token)
            ->withProperties([
                'token_id' => $token->id,
                'token_name' => $token->name,
                'ip_address' => request()->ip(),
            ])
            ->event('deleted')
            ->log('API token revoked');
    }
}

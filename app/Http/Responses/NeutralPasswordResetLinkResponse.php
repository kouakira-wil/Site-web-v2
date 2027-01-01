<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;

/**
 * Répond comme si le lien était parti, même quand l'adresse est inconnue :
 * un message différent dirait à un inconnu quels comptes existent.
 */
final class NeutralPasswordResetLinkResponse extends SuccessfulPasswordResetLinkRequestResponse implements FailedPasswordResetLinkRequestResponse
{
    public function __construct()
    {
        parent::__construct(Password::RESET_LINK_SENT);
    }
}

<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

class ResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function toResponse($request)
    {
        $message = 'Se o e-mail estiver cadastrado, você receberá um link para redefinir a senha.';

        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('status', $message);
    }
}

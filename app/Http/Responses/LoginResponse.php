<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        $user = $request->user();

        if ($user) {
            session()->flash('toast', [
                'message' => "Selamat datang, {$user->name}.",
                'type' => 'success',
            ]);
        }

        return redirect()->intended(route('dashboard.v2'));
    }
}

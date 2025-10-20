<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\Request;

class LoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function toResponse($request)
    {
        // Para requisições web, verificar se há URL intended primeiro
        $intended = session()->get('url.intended', config('fortify.home', '/dashboard'));
        
        // Limpar a URL intended da sessão
        session()->forget('url.intended');
        
        return redirect($intended);
    }
}
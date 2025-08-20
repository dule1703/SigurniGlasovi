<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Role
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();
        if (!$user) {
            abort(403); // nije ulogovan
        }
       
        if (in_array($user->nivo, $roles, true)) {
            return $next($request); // ima pravo pristupa
        }

        abort(403, 'Nemate dozvolu za pristup.');
    }
}

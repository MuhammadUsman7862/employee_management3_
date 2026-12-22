<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isEmployee()) {
            return to_route('portal.index')->with('error', 'Only administrators may access that area.');
        }

        abort_unless($user instanceof User && $user->isAdmin(), 403);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsOperator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isOperator() || ! $user->is_active) {
            abort(403);
        }

        if (! $user->terminal_id && ! $request->routeIs('operator.terminal.setup', 'operator.terminal.setup.store')) {
            return redirect()->route('operator.terminal.setup');
        }

        return $next($request);
    }
}

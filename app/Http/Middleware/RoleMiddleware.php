<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    use ApiResponse;

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        if (! $request->user()) {
            return $this->error('Unauthorized', 401);
        }

        $rolesArray = explode('|', $roles);

        if (! in_array($request->user()->role->value, $rolesArray)) {
            return $this->error('Forbidden: You do not have the required role to access this resource.', 403);
        }

        return $next($request);
    }
}

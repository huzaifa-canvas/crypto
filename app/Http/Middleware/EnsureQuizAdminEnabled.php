<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin quiz pages sirf tab jab config('quiz.admin_enabled') on ho; warna 404 */
class EnsureQuizAdminEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('quiz.admin_enabled'), 404);

        return $next($request);
    }
}

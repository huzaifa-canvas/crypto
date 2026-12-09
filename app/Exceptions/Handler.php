<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $exception)
    {
        // Page der tak khula raha → CSRF token / session expire. "419 Page Expired" ki jagah wapas bhejo, wajah ke saath.
        if ($exception instanceof TokenMismatchException && ! $request->is('api/*')) {
            return $this->pageExpired($request);
        }

         // Handle unauthenticated access
        if ($exception instanceof AuthenticationException) {
            // if ($request->expectsJson()) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthorized. Please login again.',
                ], 401);
            }
        }

        if ($exception instanceof ModelNotFoundException) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data not found.',
                ], 404);
            }
        }

        return parent::render($request, $exception);
    }

    /**
     * Expired form:
     *  - Logout: user ko logout karke login page.
     *  - Session khatam (user logged out ho chuka): login page, error ke saath; login ke baad usi page par wapas.
     *  - Abhi logged in: usi page par wapas, bhara hua data wapas (password ke siwa), error flash.
     */
    private function pageExpired(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['status' => false, 'message' => 'Your session expired. Please refresh the page and try again.'], 419);
        }

        $input = $request->except(['_token', '_method', ...$this->dontFlash]);

        if ($request->routeIs('logout')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'You have been signed out.');
        }

        if (! $request->user()) {
            $onLogin = $request->is('login'); // POST /login ka route name nahi hota
            $previous = url()->previous();
            if (! $onLogin && $previous && $previous !== route('login') && str_starts_with($previous, url('/'))) {
                $request->session()->put('url.intended', $previous); // login ke baad wahin wapas
            }

            return redirect()->route('login')
                ->withInput($onLogin ? $input : [])
                ->withErrors(['email' => 'Your session expired. Please sign in again.']);
        }

        return back()->withInput($input)
            ->with('error', 'This page expired, so nothing was saved. Please try again.');
    }
}

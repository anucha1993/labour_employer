<?php

namespace App\Http\Middleware;

use App\Services\EmployerSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfEmployer
{
    public function __construct(private readonly EmployerSession $employer)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->employer->loggedIn()) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}

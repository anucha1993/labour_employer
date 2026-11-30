<?php

namespace App\Http\Middleware;

use App\Services\EmployerSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployer
{
    public function __construct(private readonly EmployerSession $employer)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->employer->loggedIn()) {
            if ($this->employer->token() !== '') {
                $this->employer->logout();
            }

            return redirect()->guest(route('login'))->with('info', 'กรุณาเข้าสู่ระบบ');
        }

        return $next($request);
    }
}

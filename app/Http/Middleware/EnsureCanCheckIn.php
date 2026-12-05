<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanCheckIn
{
    // Cho phép Admin và nhân viên check-in
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user()?->canCheckIn(),
            403,
            'Bạn không có quyền check-in!'
        );

        return $next($request);
    }
}

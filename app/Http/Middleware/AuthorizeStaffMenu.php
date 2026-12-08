<?php

namespace App\Http\Middleware;

use App\Support\StaffMenuAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeStaffMenu
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(StaffMenuAccess::allows($request->user(), $request->fullUrl()), 403);

        return $next($request);
    }
}

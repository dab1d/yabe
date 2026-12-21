<?php

namespace App\Http\Middleware;

use App\Models\Auction;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CloseExpiredAuctions
{
    public function handle(Request $request, Closure $next): Response
    {
        Auction::closeExpired();

        return $next($request);
    }
}

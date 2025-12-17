<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyByRequestData as BaseMiddleware;

class InitializeTenancyByRequestData extends BaseMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // For single database multi-tenancy, we initialize tenancy based on request data
        // This could be from headers, subdomain, or request parameters
        
        return parent::handle($request, $next);
    }

    /**
     * Get tenant from request data
     */
    public static $header = 'X-Tenant-ID';
}
<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Illuminate\Http\Request;

/** Login 2 langkah wajib hanya untuk Owner & Admin; kasir, terapis, dan staf salon tidak. */
class RequireMfaForManagers extends EnsureMultiFactorAuthenticationIsEnabled
{
    public function handle(Request $request, Closure $next): mixed
    {
        return Access::full() ? parent::handle($request, $next) : $next($request);
    }
}

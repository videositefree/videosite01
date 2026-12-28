<?php

namespace App\Http\Middleware;

use App\Support\DatabaseStatus;

class OnlyBeforeInstall
{
    public function handle($request, \Closure $next)
    {
        if (!DatabaseStatus::isInstalled() && DatabaseStatus::check() === 'ok') {
            DatabaseStatus::markInstalled();
        }

        if (DatabaseStatus::isInstalled()) {
            return redirect(url('/'));
        }

        return $next($request);
    }
}

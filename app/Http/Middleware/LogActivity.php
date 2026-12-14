<?php

namespace App\Http\Middleware;

use Closure;
use App\Jobs\LogActivityJob;
use Illuminate\Support\Str;


class LogActivity
{
    public function handle($request, Closure $next)
    {
        $path = $request->path();
        $pathSlug = Str::slug($path);
        $isLivewireUpdate = $pathSlug === 'livewireupdate';
        $isSensitiveLink = $request->routeIs('password.reset') || Str::startsWith($path, 'promotion/einloesen/');

        // URLs mit Einmal-Token gehören nicht in das allgemeine Request-Log.
        if (! $isLivewireUpdate && ! $isSensitiveLink) {
            dispatch(new LogActivityJob(auth()->user(), [
                'method' => $request->method(),
                'path' => $path,
                'full_url' => $request->fullUrl(),
                'ip' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
            ]));
        }
        return $next($request);
    }
}

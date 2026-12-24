<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLibraryManager
{
    public const ATTRIBUTE = 'managed_library';

    public function handle(Request $request, Closure $next): Response
    {
        $library = $request->user()?->managedLibrary();

        if (! $library) {
            abort(403, __('messages.no_library'));
        }

        $request->attributes->set(self::ATTRIBUTE, $library);

        return $next($request);
    }
}

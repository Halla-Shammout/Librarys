<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveManagedBranch
{
    public const ATTRIBUTE = 'managed_branch';

    public function handle(Request $request, Closure $next): Response
    {
        $branch = $request->user()?->staffBranch();

        if ($branch && (! $branch->is_active || ! $branch->library()->active()->exists())) {
            $branch = null;
        }

        if (! $branch) {
            abort(403, __('messages.no_active_branch'));
        }

        $request->attributes->set(self::ATTRIBUTE, $branch);

        return $next($request);
    }
}

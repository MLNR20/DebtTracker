<?php

namespace App\Http\Middleware;

use App\Models\Permission;
use Closure;
use Illuminate\Http\Request;

/**
 * Role-based access control: `page:roles,users` allows the request when the
 * authenticated user's role has the needed permission on ANY of the listed
 * pages. The permission follows the HTTP method.
 */
class CheckPageAccess
{
    public function handle(Request $request, Closure $next, string ...$pageKeys)
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessAnyPage($pageKeys, $this->permissionFor($request))) {
            return response()->json(['message' => 'You do not have access to this resource.'], 403);
        }

        return $next($request);
    }

    private function permissionFor(Request $request): string
    {
        return match ($request->method()) {
            'POST' => Permission::CREATE,
            'PUT', 'PATCH' => Permission::UPDATE,
            'DELETE' => Permission::DELETE,
            default => Permission::VIEW,
        };
    }
}

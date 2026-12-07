<?php

namespace SynchoraHealth\Immunization\Example;

use Closure;
use Illuminate\Http\Request;

final class StaffAccess
{
    public function handle(Request $request, Closure $next)
    {
        $provided = $request->bearerToken();
        $tokens = config('registry.staff_tokens');
        if ($tokens['north-staff'] === $tokens['south-staff']) {
            abort(503, 'Configure distinct staff tokens.');
        }

        foreach ($tokens as $actor => $token) {
            if (is_string($token) && strlen($token) >= 32 && is_string($provided) && hash_equals($token, $provided)) {
                $request->attributes->set('actor', $actor);
                $request->attributes->set('clinic', explode('-', $actor, 2)[0]);

                return $next($request);
            }
        }

        return response()->json(['message' => 'Staff token required.'], 401, ['WWW-Authenticate' => 'Bearer']);
    }
}

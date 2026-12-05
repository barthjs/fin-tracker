<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MarkAsDeprecated
{
    /**
     * Mark the response as deprecated since the given date with the Deprecation header of RFC 9745
     * and announce its removal with the Sunset header of RFC 8594 when a sunset date is given.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $deprecatedAt, ?string $sunsetAt = null): Response
    {
        $response = $next($request);

        $response->headers->set('Deprecation', '@'.CarbonImmutable::parse($deprecatedAt, 'UTC')->getTimestamp());

        if ($sunsetAt !== null) {
            $response->headers->set('Sunset', CarbonImmutable::parse($sunsetAt, 'UTC')->toRfc7231String());
        }

        return $response;
    }
}

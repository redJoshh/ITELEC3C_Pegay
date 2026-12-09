<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * B12: cheap repeat polling for `useLive.jsx` (every 5 to 30 seconds).
 *
 * Gives each JSON GET response an ETag made from its content, leaving out `server_time`
 * (which changes on every response). When the browser asks again with `If-None-Match`
 * and nothing changed, the answer is `304 Not Modified` with an empty body; the browser
 * then hands the page its cached copy, so the frontend needs no change.
 *
 * `Cache-Control: private, no-cache` makes the browser keep the response for this user
 * only and always revalidate, so the data is never stale, only not re-sent.
 *
 * The hash is taken over the final JSON, so changes that come only from the clock
 * (a partners-only window ending, "expiring soon", a distance) also give a new ETag.
 * Because the ETag is the content itself, two users can never be served each other's data.
 *
 * Use it per route: `->middleware(EtagForPolling::class)` (no alias, so bootstrap/app.php stays untouched).
 */
class EtagForPolling
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodCacheable() || $response->getStatusCode() !== 200) {
            return $response;
        }

        $decoded = json_decode((string) $response->getContent(), true);

        if (! is_array($decoded)) {
            return $response;
        }

        unset($decoded['server_time']);

        $response->setEtag(hash('xxh128', (string) json_encode($decoded)), true);
        $response->headers->set('Cache-Control', 'private, no-cache');
        $response->setVary('Authorization', false);

        // Compares If-None-Match (weakly) and, on a match, turns this into an empty 304.
        $response->isNotModified($request);

        return $response;
    }
}

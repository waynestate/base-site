<?php

namespace App\Http\Middleware;

use App\Services\ApiCallCounter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContentDebugHeaders
{
    public function __construct(protected ApiCallCounter $counter)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->counter->reset();
        $startedAt = microtime(true);

        /** @var Response $response */
        $response = $next($request);

        if (config('content.debug_headers')) {
            $elapsedMs = round((microtime(true) - $startedAt) * 1000, 1);
            $response->headers->set('X-Base-Content-Source', using_local_content() ? 'local' : 'legacy');
            $response->headers->set('X-Base-Api-Calls', (string) $this->counter->count());
            $response->headers->set('X-Base-Render-Ms', (string) $elapsedMs);
        }

        return $response;
    }
}

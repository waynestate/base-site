<?php

namespace App\Http\Controllers;

use App\Jobs\SyncContentJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CmsWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('content.webhook.secret', '');
        if ($secret === '') {
            return response()->json(['error' => 'Webhook secret is not configured.'], 503);
        }

        $signature = (string) $request->header('X-Webhook-Signature', '');
        $rawBody = (string) $request->getContent();
        $expected = hash_hmac('sha256', $rawBody, $secret);
        $provided = str_starts_with($signature, 'sha256=') ? substr($signature, 7) : $signature;

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['error' => 'Invalid webhook signature.'], 401);
        }

        $payload = $request->json()->all();
        $event = (string) ($payload['event'] ?? '');

        if (! in_array($event, SyncContentJob::SUPPORTED_EVENTS, true)) {
            return response()->json(['error' => 'Unsupported event type.'], 422);
        }

        $mode = (string) config('content.webhook.mode', 'after_response');

        match ($mode) {
            'queue' => SyncContentJob::dispatch($event, $payload),
            'sync' => SyncContentJob::dispatchSync($event, $payload),
            default => SyncContentJob::dispatchAfterResponse($event, $payload),
        };

        return response()->json([
            'status' => 'accepted',
            'event' => $event,
            'mode' => $mode,
        ], 202);
    }
}

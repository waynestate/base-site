<?php

namespace Tests\Feature;

use App\Jobs\SyncContentJob;
use App\Services\ContentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CmsWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'test-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'content.webhook.secret' => $this->secret,
            'content.webhook.mode' => 'queue',
            'content.sitemap_path' => storage_path('framework/testing/sitemap.xml'),
        ]);
    }

    #[Test]
    public function it_rejects_invalid_or_missing_hmac_signature(): void
    {
        $response = $this->postJson('/_cms/sync', [
            'event' => 'page.updated',
            'id' => 54057,
        ], ['X-Webhook-Signature' => 'sha256=bad']);

        $response->assertStatus(401);
    }

    #[Test]
    public function it_rejects_unsupported_event_types(): void
    {
        $body = json_encode(['event' => 'unknown.event', 'id' => 1]);
        $sig = 'sha256='.hash_hmac('sha256', (string) $body, $this->secret);

        $response = $this->call('POST', '/_cms/sync', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], (string) $body);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_accepts_signed_webhook_and_dispatches_sync_job(): void
    {
        Queue::fake();

        $body = json_encode(['event' => 'news.updated', 'id' => 9001, 'application_id' => 128]);
        $sig = 'sha256='.hash_hmac('sha256', (string) $body, $this->secret);

        $response = $this->call('POST', '/_cms/sync', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], (string) $body);

        $response->assertStatus(202);
        $response->assertJson(['status' => 'accepted', 'event' => 'news.updated', 'mode' => 'queue']);

        Queue::assertPushed(SyncContentJob::class, function (SyncContentJob $job) {
            return $job->event === 'news.updated' && $job->payload['id'] === 9001;
        });

        // Bulk site rebuild event
        $siteBody = json_encode(['event' => 'site.updated', 'site_id' => 1696]);
        $siteSig = 'sha256='.hash_hmac('sha256', (string) $siteBody, $this->secret);

        $siteResponse = $this->call('POST', '/_cms/sync', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $siteSig,
        ], (string) $siteBody);

        $siteResponse->assertStatus(202);
        Queue::assertPushed(SyncContentJob::class, function (SyncContentJob $job) {
            return $job->event === 'site.updated' && $job->payload['site_id'] === 1696;
        });
    }

    #[Test]
    public function it_deletes_page_and_regenerates_sitemap_in_sync_mode(): void
    {
        config(['content.webhook.mode' => 'sync']);

        $store = app(ContentStore::class);
        $store->upsertPage(54057, 1696, '/', 'HomepageController', 'Welcome', true, true, [
            'site' => ['id' => 1696],
            'page' => ['id' => 54057],
        ]);
        $this->assertNotNull($store->findPageByPath('/'));

        $body = json_encode(['event' => 'page.deleted', 'id' => 54057, 'site_id' => 1696]);
        $sig = 'sha256='.hash_hmac('sha256', (string) $body, $this->secret);

        $response = $this->call('POST', '/_cms/sync', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], (string) $body);

        $response->assertStatus(202);
        $this->assertNull($store->findPageByPath('/'));
        $this->assertFileExists(config('content.sitemap_path'));
    }

    #[Test]
    public function it_returns_503_when_secret_is_unconfigured_and_supports_after_response_mode(): void
    {
        config(['content.webhook.secret' => '']);
        $this->postJson('/_cms/sync', ['event' => 'page.updated', 'id' => 1])->assertStatus(503);

        config([
            'content.webhook.secret' => $this->secret,
            'content.webhook.mode' => 'after_response',
        ]);

        $body = json_encode(['event' => 'page.deleted', 'id' => 999999]);
        $sig = 'sha256='.hash_hmac('sha256', (string) $body, $this->secret);

        $response = $this->call('POST', '/_cms/sync', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], (string) $body);

        $response->assertStatus(202);
        $response->assertJson(['status' => 'accepted', 'mode' => 'after_response']);
    }
}

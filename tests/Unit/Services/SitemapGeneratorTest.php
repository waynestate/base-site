<?php

namespace Tests\Unit\Services;

use App\Services\ContentStore;
use App\Services\SitemapGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SitemapGeneratorTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_renders_and_writes_sitemap_xml_creating_missing_directories(): void
    {
        $store = app(ContentStore::class);
        $store->upsertPage(1, 1696, '/', 'HomepageController', 'Home', true, true, ['page' => ['id' => 1]], '2026-11-20 16:00:00');
        $store->upsertPage(2, 1696, 'about', 'ChildpageController', 'About', true, true, ['page' => ['id' => 2]], null);

        $generator = app(SitemapGenerator::class);
        $xml = $generator->render('https://iog.wayne.localhost');

        $this->assertStringContainsString('<loc>https://iog.wayne.localhost/</loc>', $xml);
        $this->assertStringContainsString('<lastmod>', $xml);
        $this->assertStringContainsString('<loc>https://iog.wayne.localhost/about</loc>', $xml);

        $dir = storage_path('framework/testing/sitemap-nested-'.uniqid());
        $path = $dir.'/sitemap.xml';

        try {
            $result = $generator->write($path, 'https://iog.wayne.localhost');
            $this->assertSame($path, $result['path']);
            $this->assertSame(2, $result['urls']);
            $this->assertFileExists($path);
            $this->assertStringContainsString('<urlset', (string) file_get_contents($path));
        } finally {
            @unlink($path);
            @rmdir($dir);
        }
    }
}

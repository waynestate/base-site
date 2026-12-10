<?php

namespace App\Services;

class SitemapGenerator
{
    public function __construct(protected ContentStore $store)
    {
    }

    /**
     * Generate sitemap XML string from the local content store.
     */
    public function render(?string $baseUrl = null, ?string $newsRoutePath = null): string
    {
        $baseUrl ??= (string) config('app.url', 'https://wayne.edu');
        $entries = $this->store->getSitemapEntries($baseUrl, $newsRoutePath);

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($entries as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$loc.'</loc>';
            if (! empty($entry['lastmod'])) {
                $lastmod = htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $lines[] = '    <lastmod>'.$lastmod.'</lastmod>';
            }
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    /**
     * Atomically write the static sitemap.xml file to disk.
     *
     * @return array{path: string, urls: int}
     */
    public function write(?string $path = null, ?string $baseUrl = null, ?string $newsRoutePath = null): array
    {
        $target = $path ?? (string) config('content.sitemap_path', public_path('sitemap.xml'));
        $baseUrl ??= (string) config('app.url', 'https://wayne.edu');
        $entries = $this->store->getSitemapEntries($baseUrl, $newsRoutePath);

        $xml = $this->render($baseUrl, $newsRoutePath);
        $dir = dirname($target);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $tmp = $target.'.tmp';
        file_put_contents($tmp, $xml);
        rename($tmp, $target);

        return [
            'path' => $target,
            'urls' => count($entries),
        ];
    }
}

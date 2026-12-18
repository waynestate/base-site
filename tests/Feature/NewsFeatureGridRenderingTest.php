<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class NewsFeatureGridRenderingTest extends TestCase
{
    #[Test]
    public function news_templates_use_configured_fallbacks_without_replacing_article_images(): void
    {
        config([
            'base.meta_image' => '/site-default.jpg',
            'base.meta_image_alt' => 'Site default image',
        ]);
        $articles = $this->articles(3);
        $articles[1]['featured'] = [];
        $articles[2]['featured'] = ['url' => '', 'alt_text' => 'Stale image text'];

        foreach (['news-feature-grid', 'news-row'] as $template) {
            $html = $this->renderComponent($template, $articles);
            $images = $this->xpath($html)->query('//img');
            $this->assertSame('/story-1.jpg', $images->item(0)->getAttribute('data-src'));
            $this->assertSame('Story 1 image', $images->item(0)->getAttribute('alt'));
            foreach ([1, 2] as $index) {
                $this->assertSame('/site-default.jpg', $images->item($index)->getAttribute('data-src'));
                $this->assertSame('Site default image', $images->item($index)->getAttribute('alt'));
            }

            // The lead story has its own fallback, independently of the smaller stories.
            $articles[0]['featured'] = null;
            $fallbackHtml = $this->renderComponent($template, $articles);
            $lead = $this->xpath($fallbackHtml)->query('//img')->item(0);
            $this->assertSame('/site-default.jpg', $lead->getAttribute('data-src'));
            $this->assertSame('Site default image', $lead->getAttribute('alt'));
            $articles = $this->articles(3);
            $articles[1]['featured'] = [];
            $articles[2]['featured'] = ['url' => '', 'alt_text' => 'Stale image text'];
        }
    }

    #[Test]
    #[DataProvider('listPositions')]
    public function optional_lists_continue_after_the_featured_stories(string $position, int $expectedStories): void
    {
        $html = $this->renderGrid(['list_position' => $position]);
        $xpath = $this->xpath($html);
        $this->assertCount(3, $xpath->query('//img'));
        for ($i = 1; $i <= 8; $i++) {
            $this->assertSame($i <= $expectedStories ? 1 : 0, $xpath->query('//a[@href="/story-'.$i.'"]')->length);
        }
        $this->assertSame($position === 'left', str_contains($html, 'news-feature-grid--list-left'));
        $this->assertSame($expectedStories > 3, str_contains($html, 'news-feature-grid--with-list'));
        $this->assertCount(1, $xpath->query('//a[@class="button"]'));
    }

    public static function listPositions(): array
    {
        return [['off', 3], ['right', 8], ['left', 8], ['invalid', 3]];
    }

    #[Test]
    public function short_feeds_and_hidden_buttons_work_in_each_layout(): void
    {
        foreach (['off', 'left', 'right'] as $position) {
            foreach ([0, 1, 2, 3, 8] as $count) {
                foreach ([true, false] as $showMore) {
                    $html = $this->renderGrid(['list_position' => $position, 'show_more' => $showMore], $count);
                    $xpath = $this->xpath($html);
                    $this->assertSame($showMore && $count > 0 ? 1 : 0, $xpath->query('//a[@class="button"]')->length);
                    if ($count <= 3) {
                        $this->assertStringNotContainsString('news-feature-grid--with-list', $html);
                    }
                }
            }
        }
    }

    #[Test]
    public function repeated_grids_keep_unique_accessible_link_labels(): void
    {
        $xpath = $this->xpath($this->renderGrid().$this->renderGrid());
        $ids = [];
        foreach ($xpath->query('//*[@id]') as $element) {
            $ids[] = $element->getAttribute('id');
        }
        $this->assertCount(count($ids), array_unique($ids));
        foreach ($xpath->query('//a[@aria-labelledby]') as $link) {
            $this->assertSame(1, $xpath->query('//*[@id="'.$link->getAttribute('aria-labelledby').'"]')->length);
        }
    }

    #[Test]
    public function existing_news_columns_keep_their_default_button_and_support_custom_link_settings(): void
    {
        $html = view('components.news-column', ['data' => $this->articles(1), 'component' => [], 'base' => []])->render();
        $this->assertCount(1, $this->xpath($html)->query('//a[@class="button"]'));

        $html = $this->renderGrid(['news_route' => 'stories', 'link_text' => 'All stories']);
        $button = $this->xpath($html)->query('//a[@class="button"]')->item(0);
        $this->assertSame('/stories', $button->getAttribute('href'));
        $this->assertSame('All stories', $button->textContent);
    }

    /**
     * Renders a component the way component-loop does: through its class when it has one.
     */
    private function renderComponent(string $name, array $data): string
    {
        $values = ['data' => $data, 'component' => [], 'base' => []];
        $class = component_class($name);

        return $class ? Blade::renderComponent(app($class, $values)) : view('components.'.$name, $values)->render();
    }

    private function renderGrid(array $options = [], int $count = 8): string
    {
        return view('components.news-feature-grid', [
            'data' => $this->articles($count), 'component' => $options, 'base' => [],
        ])->render();
    }

    private function articles(int $count): array
    {
        $articles = [];
        for ($i = 1; $i <= $count; $i++) {
            $articles[] = [
                'id' => $i, 'title' => 'Story '.$i, 'link' => '/story-'.$i,
                'featured' => ['url' => '/story-'.$i.'.jpg', 'alt_text' => 'Story '.$i.' image'],
            ];
        }
        return $articles;
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        @$document->loadHTML('<!doctype html><html><body>'.$html.'</body></html>');
        return new DOMXPath($document);
    }
}

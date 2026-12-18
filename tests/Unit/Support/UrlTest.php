<?php

namespace Tests\Unit\Support;

use App\Support\Url;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UrlTest extends TestCase
{
    #[Test]
    public function qualify_preserves_anchors_and_scheme_urls(): void
    {
        $this->assertEquals('#apply', Url::qualify('#apply', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('#', Url::qualify('#', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('https://wayne.edu/apply', Url::qualify('https://wayne.edu/apply', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('//wayne.edu/apply', Url::qualify('//wayne.edu/apply', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('//', Url::qualify('//', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('mailto:test@wayne.edu', Url::qualify('mailto:test@wayne.edu', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('tel:1-800-222-1222', Url::qualify('tel:1-800-222-1222', 'https://base.wayne.edu', 'https://site.wayne.edu'));
    }

    #[Test]
    public function qualify_adds_https_to_bare_domains_and_resolves_relative_paths(): void
    {
        $this->assertEquals('https://wayne.edu/summer/', Url::qualify('wayne.edu/summer/', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('https://150.wayne.edu', Url::qualify('150.wayne.edu', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('https://www.linkedin.com/in/example', Url::qualify('www.linkedin.com/in/example', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('https://wayne.edu/apply', Url::qualify('/apply', 'wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('https://base.wayne.edu/', Url::qualify('/', 'https://base.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('/apply', Url::qualify('/apply', '', 'https://site.wayne.edu'));
    }

    #[Test]
    public function qualify_relativizes_same_site_urls_and_preserves_query_and_fragment(): void
    {
        $this->assertEquals('/apply', Url::qualify('https://site.wayne.edu/apply', 'https://site.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('/apply', Url::qualify('www.site.wayne.edu/apply', 'https://site.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('/apply?term=fall#form', Url::qualify('https://site.wayne.edu/apply?term=fall#form', 'https://site.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('/apply', Url::qualify('/apply', 'https://site.wayne.edu', 'https://site.wayne.edu'));
        $this->assertEquals('https://wayne.edu/apply', Url::qualify('https://wayne.edu/apply', 'https://site.wayne.edu', 'https://site.wayne.edu'));
    }
}

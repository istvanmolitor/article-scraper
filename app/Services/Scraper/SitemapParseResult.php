<?php

namespace App\Services\Scraper;

readonly class SitemapParseResult
{
    /**
     * @param  'index'|'urlset'  $type
     * @param  array<int, string>  $urls
     */
    public function __construct(
        public string $type,
        public array $urls,
    ) {}
}

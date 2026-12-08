<?php

use App\Services\Scraper\SitemapParser;

test('parses a sitemap index into child sitemap urls', function () {
    $xml = file_get_contents(__DIR__.'/../../../Fixtures/scraper/sitemap-index.xml');

    $result = (new SitemapParser)->parse($xml);

    expect($result->type)->toBe('index')
        ->and($result->urls)->toBe([
            'https://example.hu/sitemap-2024.xml',
            'https://example.hu/sitemap-2025.xml',
        ]);
});

test('parses a urlset into article urls', function () {
    $xml = file_get_contents(__DIR__.'/../../../Fixtures/scraper/sitemap-urlset.xml');

    $result = (new SitemapParser)->parse($xml);

    expect($result->type)->toBe('urlset')
        ->and($result->urls)->toBe([
            'https://example.hu/cikk-egy',
            'https://example.hu/cikk-ketto',
        ]);
});

test('decodes a gzip-compressed sitemap body with no Content-Encoding header', function () {
    $gzipped = file_get_contents(__DIR__.'/../../../Fixtures/scraper/sitemap.xml.gz');

    $result = (new SitemapParser)->parse($gzipped);

    expect($result->type)->toBe('urlset')
        ->and($result->urls)->toBe([
            'https://example.hu/cikk-egy',
            'https://example.hu/cikk-ketto',
        ]);
});

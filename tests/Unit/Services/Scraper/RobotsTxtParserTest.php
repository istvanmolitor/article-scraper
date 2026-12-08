<?php

use App\Services\Scraper\RobotsTxtParser;

test('extracts sitemap urls from a robots.txt body', function () {
    $body = file_get_contents(__DIR__.'/../../../Fixtures/scraper/robots.txt');

    $urls = (new RobotsTxtParser)->extractSitemapUrls($body);

    expect($urls)->toBe([
        'https://example.hu/sitemap-index.xml',
        'https://example.hu/sitemap-news.xml',
    ]);
});

test('returns an empty array when there is no sitemap directive', function () {
    $urls = (new RobotsTxtParser)->extractSitemapUrls("User-agent: *\nDisallow: /admin/\n");

    expect($urls)->toBe([]);
});

test('deduplicates repeated sitemap urls', function () {
    $urls = (new RobotsTxtParser)->extractSitemapUrls(
        "Sitemap: https://example.hu/sitemap.xml\nSitemap: https://example.hu/sitemap.xml\n"
    );

    expect($urls)->toBe(['https://example.hu/sitemap.xml']);
});

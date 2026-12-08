<?php

use App\Services\Scraper\HtmlSanitizer;

test('strips script tags and their contents from html', function () {
    $html = file_get_contents(__DIR__.'/../../../Fixtures/scraper/article.html');

    $sanitized = (new HtmlSanitizer)->stripScripts($html);

    expect($sanitized)
        ->not->toContain('<script')
        ->not->toContain('tracker.js')
        ->not->toContain('inline tracker')
        ->toContain('<h1>Cikk cím</h1>')
        ->toContain('Ez a cikk tartalma.');
});

test('leaves html without script tags untouched', function () {
    $html = '<html><body><p>Nincs script.</p></body></html>';

    expect((new HtmlSanitizer)->stripScripts($html))->toBe($html);
});

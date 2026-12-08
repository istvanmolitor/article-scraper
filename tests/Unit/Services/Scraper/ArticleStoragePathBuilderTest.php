<?php

use App\Models\Domain;
use App\Services\Scraper\ArticleStoragePathBuilder;

test('builds a sharded path from the domain host and url hash', function () {
    $domain = new Domain;
    $domain->host = 'telex.hu';
    $hash = hash('sha256', 'https://telex.hu/cikk');

    $path = (new ArticleStoragePathBuilder)->build($domain, $hash);

    expect($path)->toBe("telex.hu/{$hash[0]}{$hash[1]}/{$hash[2]}{$hash[3]}/{$hash}.html");
});

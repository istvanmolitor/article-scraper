<?php

use App\Models\Domain;
use App\Services\Scraper\ImageStoragePathBuilder;

test('builds a sharded path from the domain host, url hash, and extension', function () {
    $domain = new Domain;
    $domain->host = 'telex.hu';
    $hash = hash('sha256', 'https://telex.hu/kep.jpg');

    $path = (new ImageStoragePathBuilder)->build($domain, $hash, 'jpg');

    expect($path)->toBe("telex.hu/{$hash[0]}{$hash[1]}/{$hash[2]}{$hash[3]}/{$hash}.jpg");
});

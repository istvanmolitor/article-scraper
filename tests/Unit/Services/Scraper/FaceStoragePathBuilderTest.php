<?php

use App\Models\Domain;
use App\Services\Scraper\FaceStoragePathBuilder;

test('builds a sharded path from the domain host, url hash, and face index', function () {
    $domain = new Domain;
    $domain->host = 'telex.hu';
    $hash = hash('sha256', 'https://telex.hu/kep.jpg');

    $path = (new FaceStoragePathBuilder)->build($domain, $hash, 2);

    expect($path)->toBe("telex.hu/{$hash[0]}{$hash[1]}/{$hash[2]}{$hash[3]}/{$hash}-2.jpg");
});

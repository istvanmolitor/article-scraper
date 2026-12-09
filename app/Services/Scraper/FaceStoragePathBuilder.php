<?php

namespace App\Services\Scraper;

use App\Models\Domain;

class FaceStoragePathBuilder
{
    /**
     * Build a sharded storage path for a cropped face image. The index
     * distinguishes multiple faces cropped from the same source image.
     */
    public function build(Domain $domain, string $urlHash, int $index): string
    {
        return sprintf(
            '%s/%s/%s/%s-%d.jpg',
            $domain->host,
            substr($urlHash, 0, 2),
            substr($urlHash, 2, 2),
            $urlHash,
            $index,
        );
    }
}

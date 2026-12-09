<?php

namespace App\Services\Scraper;

use App\Models\Domain;

class ImageStoragePathBuilder
{
    /**
     * Build a sharded storage path for a downloaded article image, so that
     * millions of files per domain stay spread across many small
     * directories instead of one flat, unmanageable folder.
     */
    public function build(Domain $domain, string $urlHash, string $extension): string
    {
        return sprintf(
            '%s/%s/%s/%s.%s',
            $domain->host,
            substr($urlHash, 0, 2),
            substr($urlHash, 2, 2),
            $urlHash,
            $extension,
        );
    }
}

<?php

namespace App\Services\Scraper;

use App\Models\Domain;

class ArticleStoragePathBuilder
{
    /**
     * Build a sharded storage path for an article HTML file, so that
     * millions of files per domain stay spread across many small
     * directories instead of one flat, unmanageable folder.
     */
    public function build(Domain $domain, string $urlHash): string
    {
        return sprintf(
            '%s/%s/%s/%s.html',
            $domain->host,
            substr($urlHash, 0, 2),
            substr($urlHash, 2, 2),
            $urlHash,
        );
    }
}

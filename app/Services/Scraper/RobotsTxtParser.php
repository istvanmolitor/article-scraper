<?php

namespace App\Services\Scraper;

class RobotsTxtParser
{
    /**
     * Extract every `Sitemap:` directive URL from a robots.txt body.
     *
     * @return array<int, string>
     */
    public function extractSitemapUrls(string $body): array
    {
        preg_match_all('/^sitemap:\s*(\S+)/im', $body, $matches);

        return array_values(array_unique(array_map('trim', $matches[1])));
    }
}

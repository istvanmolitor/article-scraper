<?php

namespace App\Services\Scraper;

class HtmlSanitizer
{
    /**
     * Strip `<script>` tags (and their contents) from HTML before it is
     * persisted to disk, leaving the rest of the markup byte-for-byte
     * untouched.
     */
    public function stripScripts(string $html): string
    {
        return preg_replace('/<script\b[^>]*>.*?<\/script\s*>/is', '', $html) ?? $html;
    }
}

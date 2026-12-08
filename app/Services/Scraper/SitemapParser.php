<?php

namespace App\Services\Scraper;

use SimpleXMLElement;

class SitemapParser
{
    /**
     * Parse a sitemap body, which may be a plain `sitemapindex` or `urlset`
     * document, and may be gzip-compressed without a Content-Encoding
     * header (static pre-built `.xml.gz` files are common on news sites).
     */
    public function parse(string $body): SitemapParseResult
    {
        $xml = $this->loadXml($this->decompress($body));

        $urls = array_values(array_filter(array_map(
            static fn (SimpleXMLElement $node): string => trim((string) $node->loc),
            iterator_to_array($xml->sitemap ?: $xml->url ?: new \ArrayIterator([]), false)
        )));

        $type = $xml->getName() === 'sitemapindex' ? 'index' : 'urlset';

        return new SitemapParseResult($type, $urls);
    }

    private function decompress(string $body): string
    {
        if (str_starts_with($body, "\x1f\x8b")) {
            $decoded = @gzdecode($body);

            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $body;
    }

    private function loadXml(string $xml): SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $element = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if ($element === false) {
            throw new \RuntimeException('Unable to parse sitemap XML.');
        }

        return $element;
    }
}

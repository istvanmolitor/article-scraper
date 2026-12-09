<?php

namespace App\Services\Scraper\ArticleParsing;

use DOMDocument;
use DOMNode;
use DOMXPath;

/**
 * Common ancestor for every domain-specific article parser. A downloaded
 * HTML file is not necessarily an article (it may be a listing, consent
 * wall, or error page), so implementations return null when the page
 * does not look like one.
 */
abstract class ArticleParser
{
    abstract public function parse(string $html, string $url): ?ParsedArticle;

    protected function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;

        $previousErrorHandling = libxml_use_internal_errors(true);

        try {
            // Without an explicit encoding hint, DOMDocument assumes
            // ISO-8859-1 and mangles non-ASCII characters; this is the
            // standard workaround to force UTF-8 interpretation.
            $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorHandling);
        }

        return new DOMXPath($document);
    }

    /**
     * Try each XPath query in order and return the first non-empty match.
     *
     * @param  array<int, string>  $queries
     */
    protected function firstMatch(DOMXPath $xpath, array $queries): ?string
    {
        foreach ($queries as $query) {
            $nodes = $xpath->query($query);

            if ($nodes === false || $nodes->length === 0) {
                continue;
            }

            $node = $nodes->item(0);
            $value = $node instanceof DOMNode ? trim($node->textContent) : '';

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Try each XPath query in order and return the first matching node,
     * without reducing it to text (used when the caller needs to query
     * further inside the matched node, e.g. for nested <img> elements).
     *
     * @param  array<int, string>  $queries
     */
    protected function firstMatchNode(DOMXPath $xpath, array $queries): ?DOMNode
    {
        foreach ($queries as $query) {
            $nodes = $xpath->query($query);

            if ($nodes === false || $nodes->length === 0) {
                continue;
            }

            $node = $nodes->item(0);

            if ($node instanceof DOMNode) {
                return $node;
            }
        }

        return null;
    }
}

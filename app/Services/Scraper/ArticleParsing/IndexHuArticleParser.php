<?php

namespace App\Services\Scraper\ArticleParsing;

use DOMXPath;

/**
 * index.hu has no <article> or <main> landmark, so the generic parser's
 * fallback chain lands on //body and returns the entire page. The real
 * article text lives in .cikk-torzs, but that container also nests inline
 * ads, a related-articles aside, and a Facebook follow box, so this reads
 * only its direct <p> and <blockquote> children instead of the whole node.
 */
class IndexHuArticleParser extends GenericArticleParser
{
    private const CONTAINER_XPATH = "//div[contains(concat(' ', normalize-space(@class), ' '), ' cikk-torzs ')]";

    protected function content(DOMXPath $xpath): ?string
    {
        $nodes = $xpath->query(self::CONTAINER_XPATH.'/*[self::p or self::blockquote]');

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $paragraphs = [];

        foreach ($nodes as $node) {
            $text = trim($node->textContent);

            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }

        return $paragraphs === [] ? null : implode("\n\n", $paragraphs);
    }

    /**
     * @return array<int, string>
     */
    protected function imageContainerQueries(): array
    {
        return [self::CONTAINER_XPATH];
    }
}

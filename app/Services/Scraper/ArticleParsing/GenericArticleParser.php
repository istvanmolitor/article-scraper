<?php

namespace App\Services\Scraper\ArticleParsing;

use DOMElement;
use DOMXPath;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Default parser used for domains without a dedicated class. Relies on
 * Open Graph meta tags and generic HTML landmarks, which most news sites
 * provide, but it cannot reliably tell an article apart from any other
 * page on the same markup alone. Domain-specific subclasses override the
 * query methods below with selectors known to only exist on real
 * articles for that site.
 */
class GenericArticleParser extends ArticleParser
{
    public function parse(string $html, string $url): ?ParsedArticle
    {
        $xpath = $this->xpath($html);

        $title = $this->firstMatch($xpath, $this->titleQueries());

        if ($title === null) {
            return null;
        }

        $content = $this->content($xpath);

        if ($content === null) {
            return null;
        }

        return new ParsedArticle(
            title: $title,
            content: $content,
            excerpt: $this->firstMatch($xpath, $this->excerptQueries()),
            author: $this->firstMatch($xpath, $this->authorQueries()),
            imageUrl: $this->firstMatch($xpath, $this->imageQueries()),
            publishedAt: $this->parseDate($this->firstMatch($xpath, $this->publishedAtQueries())),
            imageUrls: $this->contentImageUrls($xpath, $url),
        );
    }

    /**
     * @return array<int, string>
     */
    protected function titleQueries(): array
    {
        return [
            "//meta[@property='og:title']/@content",
            '//h1',
            '//title',
        ];
    }

    /**
     * Extracts the article body. Overridden by domains whose markup needs
     * more than "take the first matching node's textContent" (e.g. to
     * exclude ads or related-article widgets nested inside the content
     * container).
     */
    protected function content(DOMXPath $xpath): ?string
    {
        return $this->firstMatch($xpath, $this->contentQueries());
    }

    /**
     * @return array<int, string>
     */
    protected function contentQueries(): array
    {
        return [
            '//article',
            '//main',
            '//body',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function excerptQueries(): array
    {
        return [
            "//meta[@property='og:description']/@content",
            "//meta[@name='description']/@content",
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function authorQueries(): array
    {
        return [
            "//meta[@name='author']/@content",
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function imageQueries(): array
    {
        return [
            "//meta[@property='og:image']/@content",
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function publishedAtQueries(): array
    {
        return [
            "//meta[@property='article:published_time']/@content",
        ];
    }

    /**
     * XPath queries locating the node that wraps the article's images.
     * Defaults to the same container as the body text; overridden by
     * domains whose {@see content()} narrows to a sub-selection (e.g.
     * specific child tags) that would otherwise miss sibling images.
     *
     * @return array<int, string>
     */
    protected function imageContainerQueries(): array
    {
        return $this->contentQueries();
    }

    /**
     * Collects every <img> inside the image container, resolved to
     * absolute URLs against the article's own URL and deduplicated.
     * Lazy-loaded images often keep the real URL in data-src and a
     * placeholder in src, so data-src takes priority; inline data: URIs
     * are skipped since they aren't a link to store.
     *
     * @return array<int, string>
     */
    protected function contentImageUrls(DOMXPath $xpath, string $url): array
    {
        $container = $this->firstMatchNode($xpath, $this->imageContainerQueries());

        if ($container === null) {
            return [];
        }

        $nodes = $xpath->query('.//img', $container);

        if ($nodes === false) {
            return [];
        }

        $urls = [];

        foreach ($nodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $src = $node->getAttribute('data-src') ?: $node->getAttribute('src');
            $resolved = $this->resolveUrl($url, $src);

            if ($resolved !== null && ! in_array($resolved, $urls, true)) {
                $urls[] = $resolved;
            }
        }

        return $urls;
    }

    private function resolveUrl(string $baseUrl, string $relative): ?string
    {
        $relative = trim($relative);

        if ($relative === '' || str_starts_with($relative, 'data:')) {
            return null;
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $relative) === 1) {
            return $relative;
        }

        $base = parse_url($baseUrl);

        if ($base === false || ! isset($base['scheme'], $base['host'])) {
            return null;
        }

        $scheme = $base['scheme'];
        $host = $base['host'];
        $port = isset($base['port']) ? ':'.$base['port'] : '';

        if (str_starts_with($relative, '//')) {
            return "{$scheme}:{$relative}";
        }

        if (str_starts_with($relative, '/')) {
            return "{$scheme}://{$host}{$port}{$relative}";
        }

        $basePath = $base['path'] ?? '/';
        $baseDir = rtrim(substr($basePath, 0, (int) strrpos($basePath, '/')), '/');

        return "{$scheme}://{$host}{$port}{$baseDir}/{$relative}";
    }

    private function parseDate(?string $value): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}

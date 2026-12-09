<?php

namespace App\Services\Scraper\ArticleParsing;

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

        $content = $this->firstMatch($xpath, $this->contentQueries());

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

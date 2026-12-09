<?php

namespace App\Services\Scraper\ArticleParsing;

use App\Models\Domain;
use Illuminate\Contracts\Container\Container;

/**
 * Picks the parser for a domain: its dedicated class when one is
 * registered in {@see map()}, otherwise the generic fallback.
 */
class ArticleParserResolver
{
    public function __construct(private readonly Container $container) {}

    public function resolve(Domain $domain): ArticleParser
    {
        $class = $this->map()[$domain->host] ?? GenericArticleParser::class;

        return $this->container->make($class);
    }

    /**
     * Add an entry here once a domain's article markup is known well
     * enough to warrant bespoke selectors.
     *
     * @return array<string, class-string<ArticleParser>>
     */
    protected function map(): array
    {
        return [
            'index.hu' => IndexHuArticleParser::class,
        ];
    }
}

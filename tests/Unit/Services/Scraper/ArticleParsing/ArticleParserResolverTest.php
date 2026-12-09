<?php

use App\Models\Domain;
use App\Services\Scraper\ArticleParsing\ArticleParser;
use App\Services\Scraper\ArticleParsing\ArticleParserResolver;
use App\Services\Scraper\ArticleParsing\GenericArticleParser;
use App\Services\Scraper\ArticleParsing\IndexHuArticleParser;
use App\Services\Scraper\ArticleParsing\ParsedArticle;

class FakeDomainArticleParser extends ArticleParser
{
    public function parse(string $html, string $url): ?ParsedArticle
    {
        return null;
    }
}

class FakeArticleParserResolver extends ArticleParserResolver
{
    protected function map(): array
    {
        return [
            'telex.hu' => FakeDomainArticleParser::class,
        ];
    }
}

test('resolves the dedicated parser registered for a domain', function () {
    $domain = new Domain;
    $domain->host = 'telex.hu';

    $resolver = new FakeArticleParserResolver(app());

    expect($resolver->resolve($domain))->toBeInstanceOf(FakeDomainArticleParser::class);
});

test('falls back to the generic parser for an unregistered domain', function () {
    $domain = new Domain;
    $domain->host = 'unknown.hu';

    $resolver = new FakeArticleParserResolver(app());

    expect($resolver->resolve($domain))->toBeInstanceOf(GenericArticleParser::class);
});

test('the default resolver falls back to the generic parser for an unregistered domain', function () {
    $domain = new Domain;
    $domain->host = 'telex.hu';

    $resolver = new ArticleParserResolver(app());

    expect($resolver->resolve($domain))->toBeInstanceOf(GenericArticleParser::class);
});

test('the default resolver resolves index.hu to its dedicated parser', function () {
    $domain = new Domain;
    $domain->host = 'index.hu';

    $resolver = new ArticleParserResolver(app());

    expect($resolver->resolve($domain))->toBeInstanceOf(IndexHuArticleParser::class);
});

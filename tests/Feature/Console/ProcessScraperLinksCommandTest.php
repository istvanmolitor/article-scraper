<?php

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use App\Models\Domain;
use App\Models\Link;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function scraperFixture(string $name): string
{
    return file_get_contents(base_path("tests/Fixtures/scraper/{$name}"));
}

test('seeds a robots.txt link for every active domain missing one', function () {
    $active = Domain::factory()->create(['base_url' => 'https://active.hu', 'is_active' => true, 'fetch_robots_txt' => true]);
    $inactive = Domain::factory()->create(['base_url' => 'https://inactive.hu', 'is_active' => false, 'fetch_robots_txt' => true]);

    $this->artisan('scraper:process-links', ['--limit' => 0])->assertSuccessful();

    $this->assertDatabaseHas('links', [
        'domain_id' => $active->id,
        'type' => LinkType::RobotsTxt->value,
        'url' => 'https://active.hu/robots.txt',
    ]);

    $this->assertDatabaseMissing('links', [
        'domain_id' => $inactive->id,
    ]);
});

test('seeding a second time does not duplicate the robots.txt link', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://active.hu', 'fetch_robots_txt' => true]);

    $this->artisan('scraper:process-links', ['--limit' => 0])->assertSuccessful();
    $this->artisan('scraper:process-links', ['--limit' => 0])->assertSuccessful();

    expect(Link::where('domain_id', $domain->id)->where('type', LinkType::RobotsTxt)->count())->toBe(1);
});

test('limit caps how many pending links are processed in one run', function () {
    $domain = Domain::factory()->create();

    Link::factory()->for($domain)->count(5)->create([
        'type' => LinkType::Article,
    ]);

    Http::fake(fn () => Http::response('<html><body>ok</body></html>', 200));

    $this->artisan('scraper:process-links', ['--limit' => 2])->assertSuccessful();

    expect(Link::where('domain_id', $domain->id)->where('type', LinkType::Article)->where('status', LinkStatus::Downloaded)->count())->toBe(2)
        ->and(Link::where('domain_id', $domain->id)->where('type', LinkType::Article)->where('status', LinkStatus::Pending)->count())->toBe(3);
});

test('parses robots.txt into sitemap child links', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->robotsTxt()->create(['url' => 'https://example.hu/robots.txt']);

    Http::fake([
        'https://example.hu/robots.txt' => Http::response(scraperFixture('robots.txt'), 200),
    ]);

    Storage::fake('articles');

    $this->artisan('scraper:process-links', ['--limit' => 10])->assertSuccessful();

    expect($link->refresh()->status)->toBe(LinkStatus::Downloaded);

    $this->assertDatabaseHas('links', [
        'domain_id' => $domain->id,
        'parent_link_id' => $link->id,
        'type' => LinkType::Sitemap->value,
        'url' => 'https://example.hu/sitemap-index.xml',
    ]);

    $this->assertDatabaseHas('links', [
        'domain_id' => $domain->id,
        'parent_link_id' => $link->id,
        'type' => LinkType::Sitemap->value,
        'url' => 'https://example.hu/sitemap-news.xml',
    ]);

    expect(Storage::disk('articles')->allFiles())->toBe([]);
});

test('parses a sitemap index into nested sitemap child links', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->sitemap()->create(['url' => 'https://example.hu/sitemap-index.xml']);

    Http::fake([
        'https://example.hu/sitemap-index.xml' => Http::response(scraperFixture('sitemap-index.xml'), 200),
    ]);

    Storage::fake('articles');

    $this->artisan('scraper:process-links', ['--limit' => 10])->assertSuccessful();

    expect($link->refresh()->status)->toBe(LinkStatus::Downloaded)
        ->and(Link::where('parent_link_id', $link->id)->where('type', LinkType::Sitemap)->count())->toBe(2);

    expect(Storage::disk('articles')->allFiles())->toBe([]);
});

test('parses a sitemap urlset into article child links', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->sitemap()->create(['url' => 'https://example.hu/sitemap-urlset.xml']);

    Http::fake([
        'https://example.hu/sitemap-urlset.xml' => Http::response(scraperFixture('sitemap-urlset.xml'), 200),
    ]);

    Storage::fake('articles');

    $this->artisan('scraper:process-links', ['--limit' => 10])->assertSuccessful();

    expect(Link::where('parent_link_id', $link->id)->where('type', LinkType::Article)->count())->toBe(2);

    expect(Storage::disk('articles')->allFiles())->toBe([]);
});

test('decodes a gzip sitemap served without a Content-Encoding header', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->sitemap()->create(['url' => 'https://example.hu/sitemap.xml.gz']);

    Http::fake([
        'https://example.hu/sitemap.xml.gz' => Http::response(scraperFixture('sitemap.xml.gz'), 200),
    ]);

    $this->artisan('scraper:process-links', ['--limit' => 10])->assertSuccessful();

    expect($link->refresh()->status)->toBe(LinkStatus::Downloaded)
        ->and(Link::where('parent_link_id', $link->id)->where('type', LinkType::Article)->count())->toBe(2);
});

test('strips script tags from the saved article html', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
    ]);

    Http::fake([
        'https://example.hu/cikk' => Http::response(scraperFixture('article.html'), 200),
    ]);

    Storage::fake('articles');

    $this->artisan('scraper:process-links', ['--limit' => 10])->assertSuccessful();

    $link->refresh();

    expect($link->status)->toBe(LinkStatus::Downloaded)
        ->and($link->html_path)->not->toBeNull();

    $saved = Storage::disk('articles')->get($link->html_path);

    expect($saved)->not->toContain('<script')
        ->and($saved)->toContain('Ez a cikk tartalma.');
});

test('does not create duplicate links for the same url within a domain', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);

    $sitemapA = Link::factory()->for($domain)->sitemap()->create(['url' => 'https://example.hu/sitemap-a.xml']);
    $sitemapB = Link::factory()->for($domain)->sitemap()->create(['url' => 'https://example.hu/sitemap-b.xml']);

    $sharedUrlset = <<<'XML'
    <?xml version="1.0" encoding="UTF-8"?>
    <urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
        <url><loc>https://example.hu/shared-cikk</loc></url>
    </urlset>
    XML;

    Http::fake([
        'https://example.hu/sitemap-a.xml' => Http::response($sharedUrlset, 200),
        'https://example.hu/sitemap-b.xml' => Http::response($sharedUrlset, 200),
    ]);

    $this->artisan('scraper:process-links', ['--limit' => 10])->assertSuccessful();

    expect(Link::where('domain_id', $domain->id)->where('url', 'https://example.hu/shared-cikk')->count())->toBe(1);
});

test('records the error and http status on a failed download', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
    ]);

    Http::fake([
        'https://example.hu/cikk' => Http::response('Server Error', 500),
    ]);

    $this->artisan('scraper:process-links', ['--limit' => 10, '--max-attempts' => 3])->assertSuccessful();

    $link->refresh();

    expect($link->status)->toBe(LinkStatus::Pending)
        ->and($link->attempts)->toBe(1)
        ->and($link->http_status)->toBe(500)
        ->and($link->error)->not->toBeNull();
});

test('marks a link failed once max-attempts is reached', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
        'attempts' => 2,
    ]);

    Http::fake([
        'https://example.hu/cikk' => Http::response('Server Error', 500),
    ]);

    $this->artisan('scraper:process-links', ['--limit' => 10, '--max-attempts' => 3])->assertSuccessful();

    $link->refresh();

    expect($link->status)->toBe(LinkStatus::Failed)
        ->and($link->attempts)->toBe(3);
});

test('retries a failed link that has not exhausted max-attempts', function () {
    $domain = Domain::factory()->create(['base_url' => 'https://example.hu']);
    $link = Link::factory()->for($domain)->failed()->create([
        'type' => LinkType::Article,
        'url' => 'https://example.hu/cikk',
        'attempts' => 1,
    ]);

    Http::fake([
        'https://example.hu/cikk' => Http::response('<html><body>ok</body></html>', 200),
    ]);

    $this->artisan('scraper:process-links', ['--limit' => 10, '--max-attempts' => 3])->assertSuccessful();

    expect($link->refresh()->status)->toBe(LinkStatus::Downloaded);
});

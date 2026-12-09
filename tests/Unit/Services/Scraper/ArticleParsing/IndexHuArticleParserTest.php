<?php

use App\Services\Scraper\ArticleParsing\IndexHuArticleParser;

test('extracts only the article paragraphs from the cikk-torzs container', function () {
    $html = <<<'HTML'
    <html>
    <head>
        <meta property="og:title" content="Megint letartóztatták a Viking Sigyn kapitányát">
        <meta property="og:description" content="Rövid leírás.">
        <meta property="og:image" content="https://kep.cdn.index.hu/kep.jpg">
        <meta property="article:published_time" content="2019-07-31T15:42:00+02:00">
        <meta name="author" content="Pintér Luca">
    </head>
    <body>
        <div class="cikk-torzs">
            <p>Első bekezdés a cikk tartalmából.</p>
            <blockquote><p>Egy idézet a cikkben.</p></blockquote>
            <div class="cikk-inline-ad halfpage">Hirdetés</div>
            <p>Második bekezdés a cikk tartalmából.</p>
            <aside class="m-automatic-file-snippet">
                <div class="m-automatic-file-snippet_list_item_content">
                    <p class="m-automatic-file-snippet_list_item_content_lead">Kapcsolódó cikk leírása.</p>
                </div>
            </aside>
            <div class="social-stripe cikk-bottom-box">
                <p>Kövesse az Indexet Facebookon is!</p>
            </div>
        </div>
    </body>
    </html>
    HTML;

    $article = (new IndexHuArticleParser)->parse($html, 'https://index.hu/belfold/cikk/');

    expect($article)->not->toBeNull()
        ->and($article->title)->toBe('Megint letartóztatták a Viking Sigyn kapitányát')
        ->and($article->content)->toBe("Első bekezdés a cikk tartalmából.\n\nEgy idézet a cikkben.\n\nMásodik bekezdés a cikk tartalmából.")
        ->and($article->content)->not->toContain('Hirdetés')
        ->and($article->content)->not->toContain('Kapcsolódó cikk leírása.')
        ->and($article->content)->not->toContain('Kövesse az Indexet Facebookon is!')
        ->and($article->author)->toBe('Pintér Luca')
        ->and($article->publishedAt?->toDateString())->toBe('2019-07-31');
});

test('extracts images from inside the cikk-torzs container', function () {
    $html = <<<'HTML'
    <html>
    <head><meta property="og:title" content="Cím"></head>
    <body>
        <div class="cikk-torzs">
            <p>Első bekezdés.</p>
            <figure><img src="/kepek/kep1.jpg"></figure>
            <p>Második bekezdés.</p>
        </div>
    </body>
    </html>
    HTML;

    $article = (new IndexHuArticleParser)->parse($html, 'https://index.hu/belfold/cikk/');

    expect($article)->not->toBeNull()
        ->and($article->imageUrls)->toBe(['https://index.hu/kepek/kep1.jpg']);
});

test('returns null when the page has no cikk-torzs container', function () {
    $html = '<html><head><meta property="og:title" content="Cím"></head><body><p>Nem cikk oldal.</p></body></html>';

    expect((new IndexHuArticleParser)->parse($html, 'https://index.hu/nem-cikk'))->toBeNull();
});

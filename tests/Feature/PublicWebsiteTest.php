<?php

use Dom\HTMLDocument;

it('publishes canonical and social URLs on the official domain', function (string $page, string $url) {
    $document = HTMLDocument::createFromString(file_get_contents(base_path('docs/'.$page)));

    expect($document->querySelector('link[rel="canonical"]')->getAttribute('href'))->toBe($url);
    expect($document->querySelector('meta[property="og:url"]')->getAttribute('content'))->toBe($url);

    foreach (['meta[property="og:image"]', 'meta[name="twitter:image"]'] as $selector) {
        expect($document->querySelector($selector)->getAttribute('content'))
            ->toBe('https://desperta.momotombo.dev/assets/desperta-social.jpg');
    }

    $structuredData = $document->querySelector('script[type="application/ld+json"]');

    if ($structuredData === null) {
        return;
    }

    $metadata = json_decode($structuredData->textContent, true, flags: JSON_THROW_ON_ERROR);
    $webPage = array_find($metadata['@graph'] ?? [$metadata], fn (array $item): bool => $item['@type'] === 'WebPage');

    expect($webPage['url'])->toBe($url);
    expect($webPage['publisher']['@id'])->toBe('https://desperta.momotombo.dev/#organization');
})->with([
    ['index.html', 'https://desperta.momotombo.dev/'],
    ['privacy.html', 'https://desperta.momotombo.dev/privacy'],
    ['terms.html', 'https://desperta.momotombo.dev/terms'],
    ['support.html', 'https://desperta.momotombo.dev/support'],
]);

it('links the accessible Google Play badge and application metadata to the Android listing', function () {
    $document = HTMLDocument::createFromString(file_get_contents(base_path('docs/index.html')));
    $link = $document->querySelector('a.play-store-link[href="https://play.google.com/store/apps/details?id=dev.momotombo.desperta"]');

    expect($link)->not->toBeNull();
    expect($link->getAttribute('target'))->toBe('_blank');
    expect($link->getAttribute('rel'))->toContain('noopener', 'noreferrer');

    $badge = $link->querySelector('img');

    expect($badge->getAttribute('alt'))->toBe('Descargá Despertá en Google Play');
    expect($badge->getAttribute('src'))->toBe('assets/google-play-2.svg');
    expect(is_file(base_path('docs/'.$badge->getAttribute('src'))))->toBeTrue();

    $metadata = json_decode($document->querySelector('script[type="application/ld+json"]')->textContent, true, flags: JSON_THROW_ON_ERROR);
    $application = array_find($metadata['@graph'], fn (array $item): bool => $item['@type'] === 'MobileApplication');

    expect($application['downloadUrl'])->toBe($link->getAttribute('href'));
});

it('discloses the camera and the purchase provider in the privacy policy', function () {
    $privacyPolicy = preg_replace('/\s+/', ' ', file_get_contents(base_path('docs/privacy.html')));

    expect($privacyPolicy)->toContain('cámara', 'RevenueCat', 'revenuecat.com/privacy');
});

it('discloses the weather provider and what the app sends to it', function () {
    $privacyPolicy = preg_replace('/\s+/', ' ', file_get_contents(base_path('docs/privacy.html')));

    expect($privacyPolicy)
        ->toContain('MET Norway', 'api.met.no/doc/TermsOfService', 'Nominatim', 'osmfoundation.org/wiki/Privacy_Policy', 'redondeadas a dos decimales')
        ->not->toContain('Open-Meteo');
});

it('discloses the usage statistics provider and how to turn them off', function () {
    $privacyPolicy = preg_replace('/\s+/', ' ', file_get_contents(base_path('docs/privacy.html')));

    expect($privacyPolicy)
        ->toContain('Expo Observe', '650 Industries', 'expo.dev/privacy', 'Compartir uso anónimo')
        ->not->toContain('No usamos analítica');
});

it('states the auto-renewing subscription terms App Review requires', function () {
    $terms = preg_replace('/\s+/', ' ', file_get_contents(base_path('docs/terms.html')));

    expect($terms)->toContain('US$19.99', 'US$2.99', '7 días', '24 horas');
});

it('links the support page from every page footer', function (string $page) {
    $document = HTMLDocument::createFromString(file_get_contents(base_path('docs/'.$page)));

    expect($document->querySelector('footer a[href="support.html"]'))->not->toBeNull();
})->with(['index.html', 'privacy.html', 'terms.html', 'support.html']);

it('publishes a support email on the support page', function () {
    $document = HTMLDocument::createFromString(file_get_contents(base_path('docs/support.html')));

    expect($document->querySelector('a[href^="mailto:soporte@momotombo.dev"]'))->not->toBeNull();
});

it('keeps local page and asset references relative and resolvable', function (string $page) {
    $document = HTMLDocument::createFromString(file_get_contents(base_path('docs/'.$page)));

    foreach ($document->querySelectorAll('[href], [src], [poster]') as $element) {
        $attribute = match (true) {
            $element->hasAttribute('href') => 'href',
            $element->hasAttribute('src') => 'src',
            default => 'poster',
        };
        $reference = $element->getAttribute($attribute);

        if (str_starts_with($reference, '#') || parse_url($reference, PHP_URL_SCHEME) !== null) {
            continue;
        }

        expect($reference)->not->toStartWith('/');

        $path = parse_url($reference, PHP_URL_PATH);

        if (str_ends_with($path, '/')) {
            $path .= 'index.html';
        }

        expect(is_file(base_path('docs/'.$path)))->toBeTrue();
    }
})->with(['index.html', 'privacy.html', 'terms.html', 'support.html']);

it('lists only the official website pages in the sitemap', function () {
    $sitemap = simplexml_load_file(base_path('docs/sitemap.xml'));
    $urls = array_map(fn (SimpleXMLElement $url): string => (string) $url->loc, iterator_to_array($sitemap->url, false));

    expect($urls)->toBe([
        'https://desperta.momotombo.dev/',
        'https://desperta.momotombo.dev/privacy',
        'https://desperta.momotombo.dev/terms',
        'https://desperta.momotombo.dev/support',
    ]);
    expect(file_get_contents(base_path('docs/robots.txt')))->toContain('Sitemap: https://desperta.momotombo.dev/sitemap.xml');
});

it('resolves manifest icons relative to the published site', function () {
    $manifest = json_decode(file_get_contents(base_path('docs/site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($manifest['icons'] as $icon) {
        expect($icon['src'])->not->toStartWith('/');
        expect(is_file(base_path('docs/'.$icon['src'])))->toBeTrue();
    }
});

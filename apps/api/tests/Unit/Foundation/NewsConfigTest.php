<?php

it('defaults content to Bengali with English as the second locale', function () {
    expect(config('news.locales'))->toBe(['bn', 'en'])
        ->and(config('news.default_locale'))->toBe('bn');
});

it('defines every image variant with a width and height', function () {
    foreach (config('news.media.variants') as $size) {
        expect($size)->toHaveCount(2)->each->toBeInt();
    }
});

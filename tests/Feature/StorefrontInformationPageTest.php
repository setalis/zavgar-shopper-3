<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('information pages support both storefront languages', function (string $path, string $component): void {
    foreach (['uk' => $path, 'en' => '/en'.$path] as $locale => $url) {
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page
            ->component($component)
            ->where('locale', $locale)
            ->where('locale_urls.uk', $path)
            ->where('locale_urls.en', '/en'.$path));
    }
})->with([['/delivery', 'shop/delivery'], ['/opt', 'shop/wholesale']]);

test('contact topic is preselected', function (string $query, string $topic): void {
    $this->get('/contact'.$query)->assertOk()
        ->assertInertia(fn ($page) => $page->component('shop/contact')->where('initialTopic', $topic));
})->with([['?topic=trade', 'trade'], ['?topic=returns', 'returns'], ['?topic=invalid', 'order'], ['?topic[]=trade', 'order'], ['', 'order']]);

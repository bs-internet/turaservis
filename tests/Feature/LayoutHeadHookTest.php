<?php

declare(strict_types=1);

test('modules add to <head> after the app styles through the layout.head filter', function () {
    $this->withoutVite();
    hooks()->filter('layout.head', fn (string $html): string => $html.'<style>:root{--primary:#d4211c}</style>');

    $html = $this->get(route('login'))->assertOk()->getContent();

    expect($html)->toContain('<style>:root{--primary:#d4211c}</style>')
        ->and(strpos($html, '--primary:#d4211c'))->toBeLessThan(strpos($html, '</head>'));
});

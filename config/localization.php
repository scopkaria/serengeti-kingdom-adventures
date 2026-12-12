<?php

return [

    /*
    | The site's languages, in switcher order. The first is the default: the site root
    | and every old, un-prefixed address redirect to it. Each entry is
    | code => [native name, Open Graph / hreflang locale].
    */
    'locales' => [
        'en' => ['name' => 'English', 'og' => 'en_US'],
        'fr' => ['name' => 'Français', 'og' => 'fr_FR'],
        'de' => ['name' => 'Deutsch', 'og' => 'de_DE'],
        'es' => ['name' => 'Español', 'og' => 'es_ES'],
    ],

    /*
    | First path segments that are never language-prefixed (admin, assets, feeds…).
    */
    'unprefixed' => [
        'admin', 'livewire', 'filament', 'storage', 'build', 'css', 'js', 'fonts', 'vendor',
        'sitemap.xml', 'sitemap.xsl', 'robots.txt', 'inquiries', 'up', 'favicon.ico', 'admin-bar', 'login', 'scopz-login',
    ],

];

<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Icons Sets
    |--------------------------------------------------------------------------
    |
    | Installed icon packages (heroicons, lucide, phosphor, solar) register
    | their own icon sets automatically via their service providers. Add a
    | custom 'default' set here only when loading local app SVGs.
    |
    */

    'sets' => [

        // 'default' => [
        //     'path' => 'resources/svg',
        //     'disk' => '',
        //     'prefix' => 'icon',
        //     'fallback' => '',
        //     'class' => '',
        //     'attributes' => [
        //         // 'width' => 24,
        //         // 'height' => 24,
        //     ],
        // ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global Default Classes
    |--------------------------------------------------------------------------
    */

    'class' => '',

    /*
    |--------------------------------------------------------------------------
    | Global Default Attributes
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        // 'width' => 24,
        // 'height' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Global Fallback Icon
    |--------------------------------------------------------------------------
    */

    'fallback' => '',

    /*
    |--------------------------------------------------------------------------
    | Components
    |--------------------------------------------------------------------------
    |
    | Globally disable Blade component alias registration (<x-lucide-*>,
    | <x-phosphor-*>, <x-solar-*>, <x-heroicon-*>). Under Octane
    | (defaultServicesToWarm) and Laravel Pulse, ViewFactory is resolved early
    | before Filament's DisableBladeIconComponents middleware runs, which
    | would otherwise register thousands of icon components per worker.
    |
    | FilamentIcon, svg('lucide-*'), and <x-icon name="lucide-*" /> bypass
    | component aliases and remain O(1) lookups (especially with icons:cache).
    |
    */

    'components' => [
        'disabled' => true,
        'default' => 'icon',
    ],

];

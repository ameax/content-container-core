<?php

use Ameax\ContentContainerCore\Models\Container;
use Ameax\ContentContainerCore\Models\ContainerReference;

// config for Ameax/ContentContainerCore
return [
    /*
    |--------------------------------------------------------------------------
    | Model Classes
    |--------------------------------------------------------------------------
    |
    | Specify the model classes to use for containers. Projects should extend
    | the base models and provide their own implementations here.
    |
    */
    'models' => [
        'container' => Container::class,
        'container_reference' => ContainerReference::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Contract Implementations (Resolvers)
    |--------------------------------------------------------------------------
    |
    | Register your project-specific implementations of the contracts.
    | Set to null to disable the contract.
    |
    */
    'resolvers' => [
        // ViewResolverContract implementation
        'view' => null,

        // UrlResolverContract implementation
        'url' => null,

        // ContextFilterContract implementation
        'context_filter' => null,

        // LinkResolverContract implementation
        'link' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Settings
    |--------------------------------------------------------------------------
    |
    | Configure the database table names used by the package.
    |
    */
    'tables' => [
        'containers' => 'containers',
        'container_references' => 'container_references',
    ],
];

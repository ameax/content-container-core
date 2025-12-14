<?php

namespace Ameax\ContentContainerCore\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Ameax\ContentContainerCore\ContentContainerCore
 */
class ContentContainerCore extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Ameax\ContentContainerCore\ContentContainerCore::class;
    }
}

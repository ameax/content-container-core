<?php

namespace Ameax\ContentContainerCore\Tests\Fixtures;

use Ameax\ContentContainerCore\Contracts\ContainerLayoutContract;

enum TestContainerLayout: string implements ContainerLayoutContract
{
    case DEFAULT = 'default';
    case OVERLAY = 'overlay';

    public function getValue(): string
    {
        return $this->value;
    }

    public function getViewDirectory(): string
    {
        return $this->value;
    }

    public function hasImageAlignment(): bool
    {
        return $this === self::DEFAULT;
    }

    public function getIcon(): string
    {
        return '/icons/layout-'.$this->value.'.svg';
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::DEFAULT => 'Default',
            self::OVERLAY => 'Overlay',
        };
    }
}

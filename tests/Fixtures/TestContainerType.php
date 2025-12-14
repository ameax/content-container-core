<?php

namespace Ameax\ContentContainerCore\Tests\Fixtures;

use Ameax\ContentContainerCore\Contracts\ContainerLayoutContract;
use Ameax\ContentContainerCore\Contracts\ContainerTypeContract;

enum TestContainerType: string implements ContainerTypeContract
{
    case TEXT = 'text';
    case IMAGE = 'image';
    case COLLECTION = 'collection';

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefaults(): array
    {
        return match ($this) {
            self::TEXT => ['content' => ''],
            self::IMAGE => ['alt' => '', 'caption' => ''],
            self::COLLECTION => ['container_references' => []],
        };
    }

    /**
     * @return array<ContainerLayoutContract>
     */
    public function getAvailableLayouts(): array
    {
        return TestContainerLayout::cases();
    }

    public function getView(ContainerLayoutContract $layout): string
    {
        return 'containers.'.$this->value.'.'.$layout->getViewDirectory();
    }

    public function supports(string $feature): bool
    {
        return match ($feature) {
            'collections' => $this === self::COLLECTION,
            default => false,
        };
    }

    public function getIcon(): string
    {
        return '/icons/'.$this->value.'.svg';
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::TEXT => 'Text',
            self::IMAGE => 'Image',
            self::COLLECTION => 'Collection',
        };
    }
}

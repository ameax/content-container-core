<?php

namespace Ameax\ContentContainerCore\Tests\Fixtures;

use Ameax\ContentContainerCore\Models\ContainerReference;

class TestContainerReference extends ContainerReference
{
    protected $table = 'container_references';

    /**
     * @return class-string<TestContainer>
     */
    protected function getContainerClass(): string
    {
        return TestContainer::class;
    }
}

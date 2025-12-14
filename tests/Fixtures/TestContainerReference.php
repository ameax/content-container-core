<?php

namespace Ameax\ContentContainerCore\Tests\Fixtures;

use Ameax\ContentContainerCore\Models\BaseContainerReference;

class TestContainerReference extends BaseContainerReference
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

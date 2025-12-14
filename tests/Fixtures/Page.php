<?php

namespace Ameax\ContentContainerCore\Tests\Fixtures;

use Ameax\ContentContainerCore\Traits\HasContainers;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasContainers;

    protected $table = 'pages';

    protected $fillable = ['title', 'slug'];

    protected function getContainerClass(): string
    {
        return TestContainer::class;
    }
}

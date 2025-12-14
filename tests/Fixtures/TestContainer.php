<?php

namespace Ameax\ContentContainerCore\Tests\Fixtures;

use Ameax\ContentContainerCore\Models\BaseContainer;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestContainer extends BaseContainer
{
    protected $table = 'containers';

    protected $casts = [
        'type' => TestContainerType::class,
        'layout' => TestContainerLayout::class,
        'display_from' => 'datetime',
        'display_to' => 'datetime',
        'data' => 'array',
        'recurring_settings' => 'array',
        'is_active' => 'boolean',
    ];

    public function isContainerCollection(): bool
    {
        return $this->type === TestContainerType::COLLECTION;
    }

    /**
     * @return HasMany<TestContainerReference, $this>
     */
    public function containerReferences(): HasMany
    {
        return $this->hasMany(TestContainerReference::class, 'collection_container_id')
            ->orderBy('sort', 'asc');
    }
}

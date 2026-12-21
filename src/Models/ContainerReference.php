<?php

namespace Ameax\ContentContainerCore\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Container reference model for container collections.
 *
 * This model links collection containers to their referenced containers.
 *
 * @property int $id
 * @property int $collection_container_id
 * @property int $referenced_container_id
 * @property int $sort
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Container $collection
 * @property-read Container $referencedContainer
 *
 * @method static Builder<static> newModelQuery()
 * @method static Builder<static> newQuery()
 * @method static Builder<static> query()
 */
class ContainerReference extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'container_references';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'collection_container_id',
        'referenced_container_id',
        'sort',
    ];

    /**
     * Get the container model class to use for relationships.
     * Override in project to return a custom Container class.
     *
     * @return class-string<Container>
     */
    protected function getContainerClass(): string
    {
        $configuredClass = config('content-container-core.models.container');

        if (is_string($configuredClass) && class_exists($configuredClass)) {
            if (! is_a($configuredClass, Container::class, true)) {
                throw new InvalidArgumentException(
                    "Configured container model [{$configuredClass}] must extend ".Container::class.'.'
                );
            }

            return $configuredClass;
        }

        return Container::class;
    }

    /**
     * Get the collection container that this reference belongs to.
     *
     * @return BelongsTo<Container, $this>
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo($this->getContainerClass(), 'collection_container_id');
    }

    /**
     * Get the referenced container.
     *
     * @return BelongsTo<Container, $this>
     */
    public function referencedContainer(): BelongsTo
    {
        return $this->belongsTo($this->getContainerClass(), 'referenced_container_id');
    }
}

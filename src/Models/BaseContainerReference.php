<?php

namespace Ameax\ContentContainerCore\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Base container reference model for container collections.
 *
 * This model links collection containers to their referenced containers.
 * Projects should extend this to specify their concrete Container model.
 *
 * @property int $id
 * @property int $collection_container_id
 * @property int $referenced_container_id
 * @property int $sort
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read BaseContainer $collection
 * @property-read BaseContainer $referencedContainer
 *
 * @method static Builder<static> newModelQuery()
 * @method static Builder<static> newQuery()
 * @method static Builder<static> query()
 */
abstract class BaseContainerReference extends Model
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
     * Override in project to return the concrete Container class.
     *
     * @return class-string<BaseContainer>
     */
    abstract protected function getContainerClass(): string;

    /**
     * Get the collection container that this reference belongs to.
     *
     * @return BelongsTo<BaseContainer, $this>
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo($this->getContainerClass(), 'collection_container_id');
    }

    /**
     * Get the referenced container.
     *
     * @return BelongsTo<BaseContainer, $this>
     */
    public function referencedContainer(): BelongsTo
    {
        return $this->belongsTo($this->getContainerClass(), 'referenced_container_id');
    }
}

<?php

namespace Ameax\ContentContainerCore\Traits;

use Ameax\ContentContainerCore\Contracts\ContextFilterContract;
use Ameax\ContentContainerCore\Models\Container;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

/**
 * Trait for models that can have containers attached.
 *
 * Add this trait to models like Page, Manufacturer, Brand, etc.
 * to enable container functionality.
 *
 * Projects must implement the getContainerClass() method to return
 * their concrete Container model class.
 */
trait HasContainers
{
    /**
     * Get the Container model class to use.
     * Override in project to return the concrete Container class.
     */
    protected function getContainerClass(): string
    {
        return config('content-container-core.models.container', Container::class);
    }

    /**
     * Get all containers for this model.
     */
    public function containers(): MorphMany
    {
        return $this->morphMany($this->getContainerClass(), 'containerable')
            ->orderBy('sort');
    }

    /**
     * Get visible containers for this model.
     * Applies scheduling and context filtering.
     */
    public function visibleContainers(?string $slot = null): Collection
    {
        $query = $this->containers()
            ->currentlyVisible();

        // Apply context filter if registered
        if (app()->bound(ContextFilterContract::class)) {
            /** @var ContextFilterContract $contextFilter */
            $contextFilter = app(ContextFilterContract::class);

            if ($contextFilter->isEnabled()) {
                $contextFilter->applyScope($query);
            }
        }

        // Filter by slot if specified
        if ($slot !== null) {
            $query->where('slot', $slot);
        } else {
            $query->whereNull('slot');
        }

        // Get containers and filter recurring ones
        $containers = $query->get();

        return $containers->filter(function ($container) {
            return $container->isInRecurringSchedule();
        });
    }

    /**
     * Get containers for a specific slot.
     */
    public function containersForSlot(string $slot): Collection
    {
        return $this->visibleContainers($slot);
    }

    /**
     * Get main content containers (no slot).
     */
    public function mainContainers(): Collection
    {
        return $this->visibleContainers(null);
    }

    /**
     * Check if this model has any visible containers.
     */
    public function hasVisibleContainers(): bool
    {
        return $this->visibleContainers()->isNotEmpty();
    }
}

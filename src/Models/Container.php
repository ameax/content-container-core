<?php

namespace Ameax\ContentContainerCore\Models;

use Ameax\ContentContainerCore\Contracts\ContainerLayoutContract;
use Ameax\ContentContainerCore\Contracts\ContainerTypeContract;
use Ameax\ContentContainerCore\Contracts\LinkResolverContract;
use Ameax\ContentContainerCore\Contracts\ViewResolverContract;
use Ameax\ContentContainerCore\Enums\ScheduleType;
use Ameax\ContentContainerCore\Helpers\YouTubeHelper;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Container model providing complete container functionality.
 *
 * This model can be used standalone or extended for project-specific needs.
 * It includes:
 * - Spatie Media Library integration
 * - Polymorphic containerable relationships
 * - Visibility scheduling (none, fixed, recurring)
 * - Container collections with references
 * - Circular reference detection
 *
 * When extending this model, you may want to:
 * - Add project-specific casts for type/layout enums
 * - Add context relationships (e.g., tenant, team)
 * - Override registerMediaCollections() for custom collections
 * - Override registerMediaConversions() for custom conversions
 *
 * @property int $id
 * @property string $containerable_type
 * @property int $containerable_id
 * @property ContainerTypeContract $type
 * @property ContainerLayoutContract $layout
 * @property string|null $slot
 * @property string|null $label
 * @property array<string, mixed> $data
 * @property int $sort
 * @property bool $is_active
 * @property ScheduleType|string $schedule_type
 * @property Carbon|null $display_from
 * @property Carbon|null $display_to
 * @property array<string, mixed>|null $recurring_settings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Container> $referencedContainers
 * @property-read Collection<int, Container> $referencingCollections
 *
 * @method static Builder<static> newModelQuery()
 * @method static Builder<static> newQuery()
 * @method static Builder<static> query()
 * @method static Builder<static> currentlyVisible()
 */
class Container extends Model implements HasMedia, Htmlable
{
    use InteractsWithMedia;

    /**
     * The table associated with the model.
     */
    protected $table = 'containers';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'containerable_type',
        'containerable_id',
        'type',
        'layout',
        'slot',
        'label',
        'data',
        'sort',
        'is_active',
        'schedule_type',
        'display_from',
        'display_to',
        'recurring_settings',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'display_from' => 'datetime',
        'display_to' => 'datetime',
        'label' => 'string',
        'data' => 'array',
        'recurring_settings' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Tracks which containers have been rendered to prevent circular references.
     *
     * @var array<int, int>
     */
    private static array $renderingStack = [];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::saved(function (Container $container) {
            if (! $container->isContainerCollection()) {
                return;
            }

            $containerReferences = $container->data['container_references'] ?? [];

            ContainerReference::where('collection_container_id', $container->id)->delete();

            if (is_array($containerReferences)) {
                foreach ($containerReferences as $index => $reference) {
                    if (empty($reference['referenced_container_id'])) {
                        continue;
                    }

                    $sort = $reference['sort'] ?? $index;

                    ContainerReference::create([
                        'collection_container_id' => $container->id,
                        'referenced_container_id' => $reference['referenced_container_id'],
                        'sort' => $sort,
                    ]);
                }
            }
        });
    }

    /**
     * Register the media collections for this model.
     * Override in extending classes for project-specific collections.
     */
    public function registerMediaCollections(): void
    {
        $publicDisk = config('filesystems.public_disk', 'public');

        // Default media collection
        $this->addMediaCollection('default')
            ->useDisk($publicDisk);

        // Image gallery collection
        $this->addMediaCollection('imageGallery')
            ->useDisk($publicDisk);
    }

    /**
     * Register the conversions that should be performed.
     * Override in extending classes for project-specific conversions.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $backgroundColor = config('media-library.background_color', '#FFFFFF');

        $this->addMediaConversion('responsive')
            ->withResponsiveImages()
            ->nonQueued();

        // nonQueued() comes before the image manipulations: those are forwarded to
        // the image driver and typed as returning it, not the Conversion.
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->width(400)
            ->height(300)
            ->fit(Fit::Crop, 400, 300)
            ->background($backgroundColor);
    }

    /**
     * Get the parent containerable model (Page, Product, Category, etc.).
     *
     * @return MorphTo<Model, $this>
     */
    public function containerable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get container references for container collections.
     *
     * @return HasMany<ContainerReference, $this>
     */
    public function containerReferences(): HasMany
    {
        return $this->hasMany(ContainerReference::class, 'collection_container_id')
            ->orderBy('sort', 'asc');
    }

    /**
     * Get containers referenced by this container collection.
     *
     * @return \Illuminate\Support\Collection<int, Container>
     */
    public function getReferencedContainersAttribute(): \Illuminate\Support\Collection
    {
        $containerIds = $this->containerReferences()
            ->orderBy('sort', 'asc')
            ->pluck('referenced_container_id')
            ->toArray();

        if (empty($containerIds)) {
            return collect([]);
        }

        return static::whereIn('id', $containerIds)
            ->get()
            ->sortBy(function ($container) use ($containerIds) {
                return array_search($container->id, $containerIds);
            });
    }

    /**
     * Get collections that reference this container.
     *
     * @return BelongsToMany<static, $this>
     */
    public function referencingCollections(): BelongsToMany
    {
        return $this->belongsToMany(
            static::class,
            'container_references',
            'referenced_container_id',
            'collection_container_id'
        )
            ->select('containers.*')
            ->orderBy('container_references.id', 'asc');
    }

    /**
     * Get the view path for rendering this container.
     */
    protected function getViewPath(): string
    {
        if (app()->bound(ViewResolverContract::class)) {
            /** @var ViewResolverContract $viewResolver */
            $viewResolver = app(ViewResolverContract::class);

            return $viewResolver->resolve($this->type, $this->layout);
        }

        // Fallback to default view path
        return 'content-container::containers.'.$this->type->getValue().'.'.$this->layout->getViewDirectory();
    }

    /**
     * Convert the container to HTML.
     */
    public function toHtml(): string
    {
        // Prevent circular references when rendering container collections
        if (in_array($this->id, self::$renderingStack)) {
            return '<!-- Circular reference detected for Container #'.$this->id.' -->';
        }

        // Add this container to the rendering stack
        self::$renderingStack[] = $this->id;

        // Eager load media for container collections
        if ($this->isContainerCollection()) {
            $this->loadMissing('media.model');

            foreach ($this->referencedContainers as $container) {
                $container->loadMissing('media.model');
            }
        } else {
            $this->loadMissing('media.model');
        }

        $containerView = $this->getViewPath();

        $result = '';
        if (view()->exists($containerView)) {
            $result = view($containerView, [
                'container' => $this,
            ])->render();
        } else {
            $result = 'View does not exist: '.$containerView;
        }

        // Remove this container from the rendering stack
        array_pop(self::$renderingStack);

        return $result;
    }

    /**
     * Get a unique display name for the container.
     */
    public function getDisplayName(): string
    {
        return ($this->label ?: 'Container').' #'.$this->id;
    }

    /**
     * Check if this container is a container collection type.
     * Override in extending classes to check against specific enum.
     */
    public function isContainerCollection(): bool
    {
        // The base model does not cast "type"; extending models usually cast it to
        // an enum implementing ContainerTypeContract, so handle both raw forms.
        $type = $this->getAttribute('type');

        if ($type instanceof ContainerTypeContract) {
            return $type->getValue() === 'container_collection';
        }

        return $type === 'container_collection';
    }

    /**
     * Check if this container is part of a circular reference.
     *
     * @param  array<int, int>  $visitedIds  Array of container IDs that have been visited
     */
    public function hasCircularReference(array $visitedIds = []): bool
    {
        if (! $this->isContainerCollection()) {
            return false;
        }

        $visitedIds[] = $this->id;

        foreach ($this->referencedContainers as $container) {
            if (in_array($container->id, $visitedIds)) {
                return true;
            }

            if ($container->isContainerCollection()) {
                if ($container->hasCircularReference($visitedIds)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Scope for containers that are currently visible based on scheduling.
     * Converts current time to UTC for database comparison.
     *
     * @param  Builder<static>  $query
     */
    public function scopeCurrentlyVisible(Builder $query): void
    {
        // Get current time in app timezone, then convert to UTC for DB comparison
        $nowInAppTimezone = now();
        $nowInUtc = $nowInAppTimezone->copy()->setTimezone('UTC');

        $query->where('is_active', 1)
            ->where(function ($q) use ($nowInUtc) {
                // NONE: Always visible
                $q->where('schedule_type', ScheduleType::NONE->value)
                    // FIXED: Check date/time range (compare UTC timestamps)
                    ->orWhere(function ($q) use ($nowInUtc) {
                        $q->where('schedule_type', ScheduleType::FIXED->value)
                            ->where(function ($q) use ($nowInUtc) {
                                $q->whereNull('display_from')
                                    ->orWhere('display_from', '<=', $nowInUtc);
                            })
                            ->where(function ($q) use ($nowInUtc) {
                                $q->whereNull('display_to')
                                    ->orWhere('display_to', '>=', $nowInUtc);
                            });
                    })
                    // RECURRING: Load all, filter in collection
                    ->orWhere('schedule_type', ScheduleType::RECURRING->value);
            });
    }

    /**
     * Check if container is visible based on recurring settings.
     * Supports year-spanning ranges like 27/12 - 03/01.
     *
     * @param  Carbon|null  $checkDate
     */
    public function isInRecurringSchedule($checkDate = null): bool
    {
        $scheduleType = $this->schedule_type instanceof ScheduleType
            ? $this->schedule_type
            : ScheduleType::tryFrom($this->schedule_type);

        if ($scheduleType !== ScheduleType::RECURRING) {
            return true;
        }

        if (empty($this->recurring_settings)) {
            return false;
        }

        $checkDate = $checkDate ?? now();
        $settings = $this->recurring_settings;

        if (! isset($settings['start_month_day']) || ! isset($settings['end_month_day'])) {
            return false;
        }

        // Convert DD/MM format to MM-DD for comparison
        $start = $this->convertToMonthDay($settings['start_month_day']);
        $end = $this->convertToMonthDay($settings['end_month_day']);

        if (! $start || ! $end) {
            return false;
        }

        // Format: "m-d" (month-day) for comparison
        $checkMonthDay = $checkDate->format('m-d');

        // Handle year-spanning ranges (e.g., 12-27 to 01-03)
        if ($start <= $end) {
            // Normal range within same year (e.g., 01-15 to 02-14)
            return $checkMonthDay >= $start && $checkMonthDay <= $end;
        } else {
            // Year-spanning range (e.g., 12-27 to 01-03)
            return $checkMonthDay >= $start || $checkMonthDay <= $end;
        }
    }

    /**
     * Convert DD/MM format to MM-DD format for comparison.
     *
     * @param  string  $dayMonth  Format: "15/01" (day/month)
     * @return string|null Format: "01-15" (month-day) or null if invalid
     */
    private function convertToMonthDay(string $dayMonth): ?string
    {
        // Handle both DD/MM and MM-DD formats for backwards compatibility
        if (str_contains($dayMonth, '/')) {
            // New format: DD/MM (e.g., "15/01")
            [$day, $month] = explode('/', $dayMonth);
        } else {
            // Old format: MM-DD (e.g., "01-15") - already in correct format
            return $dayMonth;
        }

        // Validate and return MM-DD format
        $day = str_pad($day, 2, '0', STR_PAD_LEFT);
        $month = str_pad($month, 2, '0', STR_PAD_LEFT);

        if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return null;
        }

        return $month.'-'.$day;
    }

    /**
     * Get YouTube video ID from URL stored in container data.
     *
     * @param  string  $key  The data key containing the YouTube URL
     */
    public function getYoutubeId(string $key = 'youtube_url'): ?string
    {
        $url = $this->data[$key] ?? '';

        return YouTubeHelper::extractId($url);
    }

    /**
     * Get resolved link URL from container data.
     * Uses the registered LinkResolverContract if available.
     *
     * @param  string  $key  The data key containing the link
     */
    public function getLink(string $key = 'button_link'): string
    {
        $link = $this->data[$key] ?? '';

        if (empty($link)) {
            return '';
        }

        if (app()->bound(LinkResolverContract::class)) {
            /** @var LinkResolverContract $linkResolver */
            $linkResolver = app(LinkResolverContract::class);

            return $linkResolver->resolve($link) ?? '';
        }

        return $link;
    }

    /**
     * Get the full resolved URL for a link.
     * Alias for getLink() with support for arbitrary strings.
     */
    public function getFullLink(?string $link): string
    {
        if (empty($link)) {
            return '';
        }

        if (app()->bound(LinkResolverContract::class)) {
            /** @var LinkResolverContract $linkResolver */
            $linkResolver = app(LinkResolverContract::class);

            return $linkResolver->resolve($link) ?? '';
        }

        return $link;
    }
}

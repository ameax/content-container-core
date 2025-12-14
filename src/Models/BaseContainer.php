<?php

namespace Ameax\ContentContainerCore\Models;

use Ameax\ContentContainerCore\Contracts\ContainerLayoutContract;
use Ameax\ContentContainerCore\Contracts\ContainerTypeContract;
use Ameax\ContentContainerCore\Contracts\ViewResolverContract;
use Ameax\ContentContainerCore\Enums\ScheduleType;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Base container model providing core container functionality.
 *
 * Projects should extend this model and:
 * - Add project-specific casts for type/layout enums
 * - Add context relationships (e.g., tenant, team)
 * - Add media library integration if needed
 * - Override getView() for custom view resolution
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
 * @property string $schedule_type
 * @property \Illuminate\Support\Carbon|null $display_from
 * @property \Illuminate\Support\Carbon|null $display_to
 * @property array<string, mixed>|null $recurring_settings
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static Builder<static> newModelQuery()
 * @method static Builder<static> newQuery()
 * @method static Builder<static> query()
 * @method static Builder<static> currentlyVisible()
 */
abstract class BaseContainer extends Model implements Htmlable
{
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
     * Get the parent containerable model (Page, Manufacturer, etc.).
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
     * @return HasMany<BaseContainerReference, $this>
     */
    public function containerReferences(): HasMany
    {
        return $this->hasMany(BaseContainerReference::class, 'collection_container_id')
            ->orderBy('sort', 'asc');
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
     * @param  \Illuminate\Support\Carbon|null  $checkDate
     */
    public function isInRecurringSchedule($checkDate = null): bool
    {
        if ($this->schedule_type !== ScheduleType::RECURRING->value) {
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
     * Check if this container is a container collection type.
     * Override in project model to check against specific enum.
     */
    abstract public function isContainerCollection(): bool;
}

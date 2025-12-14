<?php

use Ameax\ContentContainerCore\Enums\ScheduleType;
use Ameax\ContentContainerCore\Tests\Fixtures\Page;
use Ameax\ContentContainerCore\Tests\Fixtures\TestContainer;
use Ameax\ContentContainerCore\Tests\Fixtures\TestContainerLayout;
use Ameax\ContentContainerCore\Tests\Fixtures\TestContainerType;

beforeEach(function () {
    $this->page = Page::create([
        'title' => 'Test Page',
        'slug' => 'test-page',
    ]);
});

describe('BaseContainer', function () {
    it('can be created with basic attributes', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'data' => ['content' => 'Hello World'],
            'sort' => 1,
            'is_active' => true,
        ]);

        expect($container)->toBeInstanceOf(TestContainer::class)
            ->and($container->type)->toBe(TestContainerType::TEXT)
            ->and($container->layout)->toBe(TestContainerLayout::DEFAULT)
            ->and($container->data)->toBe(['content' => 'Hello World'])
            ->and($container->is_active)->toBeTrue();
    });

    it('belongs to a containerable model via morphTo', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        expect($container->containerable)->toBeInstanceOf(Page::class)
            ->and($container->containerable->id)->toBe($this->page->id);
    });

    it('returns a display name with label', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'label' => 'Hero Section',
        ]);

        expect($container->getDisplayName())->toBe('Hero Section #'.$container->id);
    });

    it('returns a display name without label', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        expect($container->getDisplayName())->toBe('Container #'.$container->id);
    });

    it('identifies container collections correctly', function () {
        $textContainer = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        $collectionContainer = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::COLLECTION,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        expect($textContainer->isContainerCollection())->toBeFalse()
            ->and($collectionContainer->isContainerCollection())->toBeTrue();
    });
});

describe('Container Scheduling', function () {
    it('includes containers with schedule_type NONE', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        $visible = TestContainer::currentlyVisible()->get();

        expect($visible)->toHaveCount(1);
    });

    it('excludes inactive containers', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => false,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        $visible = TestContainer::currentlyVisible()->get();

        expect($visible)->toHaveCount(0);
    });

    it('includes containers within FIXED schedule range', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::FIXED->value,
            'display_from' => now()->subDay(),
            'display_to' => now()->addDay(),
        ]);

        $visible = TestContainer::currentlyVisible()->get();

        expect($visible)->toHaveCount(1);
    });

    it('excludes containers outside FIXED schedule range (future)', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::FIXED->value,
            'display_from' => now()->addDay(),
            'display_to' => now()->addWeek(),
        ]);

        $visible = TestContainer::currentlyVisible()->get();

        expect($visible)->toHaveCount(0);
    });

    it('excludes containers outside FIXED schedule range (past)', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::FIXED->value,
            'display_from' => now()->subWeek(),
            'display_to' => now()->subDay(),
        ]);

        $visible = TestContainer::currentlyVisible()->get();

        expect($visible)->toHaveCount(0);
    });

    it('includes containers with null display_from in FIXED schedule', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::FIXED->value,
            'display_from' => null,
            'display_to' => now()->addDay(),
        ]);

        $visible = TestContainer::currentlyVisible()->get();

        expect($visible)->toHaveCount(1);
    });

    it('includes containers with null display_to in FIXED schedule', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::FIXED->value,
            'display_from' => now()->subDay(),
            'display_to' => null,
        ]);

        $visible = TestContainer::currentlyVisible()->get();

        expect($visible)->toHaveCount(1);
    });
});

describe('Recurring Schedule', function () {
    it('returns true for non-recurring containers', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        expect($container->isInRecurringSchedule())->toBeTrue();
    });

    it('returns false for recurring containers with empty settings', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'schedule_type' => ScheduleType::RECURRING->value,
            'recurring_settings' => [],
        ]);

        expect($container->isInRecurringSchedule())->toBeFalse();
    });

    it('returns false for recurring containers with missing settings', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'schedule_type' => ScheduleType::RECURRING->value,
            'recurring_settings' => ['start_month_day' => '01/01'],
        ]);

        expect($container->isInRecurringSchedule())->toBeFalse();
    });

    it('correctly identifies date within same-year recurring range', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'schedule_type' => ScheduleType::RECURRING->value,
            'recurring_settings' => [
                'start_month_day' => '01/06',
                'end_month_day' => '30/06',
            ],
        ]);

        $inRange = $container->isInRecurringSchedule(now()->setMonth(6)->setDay(15));
        $outOfRange = $container->isInRecurringSchedule(now()->setMonth(7)->setDay(15));

        expect($inRange)->toBeTrue()
            ->and($outOfRange)->toBeFalse();
    });

    it('correctly handles year-spanning recurring range', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'schedule_type' => ScheduleType::RECURRING->value,
            'recurring_settings' => [
                'start_month_day' => '15/12',
                'end_month_day' => '06/01',
            ],
        ]);

        $inRangeDecember = $container->isInRecurringSchedule(now()->setMonth(12)->setDay(25));
        $inRangeJanuary = $container->isInRecurringSchedule(now()->setMonth(1)->setDay(3));
        $outOfRange = $container->isInRecurringSchedule(now()->setMonth(6)->setDay(15));

        expect($inRangeDecember)->toBeTrue()
            ->and($inRangeJanuary)->toBeTrue()
            ->and($outOfRange)->toBeFalse();
    });

    it('returns false for invalid date format', function () {
        $container = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'schedule_type' => ScheduleType::RECURRING->value,
            'recurring_settings' => [
                'start_month_day' => '99/99',
                'end_month_day' => '01/01',
            ],
        ]);

        expect($container->isInRecurringSchedule())->toBeFalse();
    });
});

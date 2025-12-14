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

describe('HasContainers Trait', function () {
    it('can retrieve all containers for a model', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'sort' => 1,
        ]);

        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::IMAGE,
            'layout' => TestContainerLayout::DEFAULT,
            'sort' => 2,
        ]);

        expect($this->page->containers)->toHaveCount(2);
    });

    it('orders containers by sort', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'sort' => 2,
        ]);

        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::IMAGE,
            'layout' => TestContainerLayout::DEFAULT,
            'sort' => 1,
        ]);

        $containers = $this->page->containers;

        expect($containers->first()->type)->toBe(TestContainerType::IMAGE)
            ->and($containers->last()->type)->toBe(TestContainerType::TEXT);
    });

    it('retrieves only visible containers', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::IMAGE,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => false,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        $visible = $this->page->visibleContainers();

        expect($visible)->toHaveCount(1)
            ->and($visible->first()->type)->toBe(TestContainerType::TEXT);
    });

    it('filters visible containers by slot', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'slot' => 'header',
            'is_active' => true,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::IMAGE,
            'layout' => TestContainerLayout::DEFAULT,
            'slot' => 'sidebar',
            'is_active' => true,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        $headerContainers = $this->page->visibleContainers('header');
        $sidebarContainers = $this->page->visibleContainers('sidebar');

        expect($headerContainers)->toHaveCount(1)
            ->and($headerContainers->first()->type)->toBe(TestContainerType::TEXT)
            ->and($sidebarContainers)->toHaveCount(1)
            ->and($sidebarContainers->first()->type)->toBe(TestContainerType::IMAGE);
    });

    it('retrieves main containers (null slot)', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'slot' => null,
            'is_active' => true,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::IMAGE,
            'layout' => TestContainerLayout::DEFAULT,
            'slot' => 'header',
            'is_active' => true,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        $mainContainers = $this->page->mainContainers();

        expect($mainContainers)->toHaveCount(1)
            ->and($mainContainers->first()->type)->toBe(TestContainerType::TEXT);
    });

    it('checks if model has visible containers', function () {
        expect($this->page->hasVisibleContainers())->toBeFalse();

        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        expect($this->page->hasVisibleContainers())->toBeTrue();
    });

    it('filters out recurring containers not in schedule', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'is_active' => true,
            'schedule_type' => ScheduleType::RECURRING->value,
            'recurring_settings' => [
                'start_month_day' => '01/01',
                'end_month_day' => '01/01',
            ],
        ]);

        $visible = $this->page->visibleContainers();

        $today = now();
        if ($today->month === 1 && $today->day === 1) {
            expect($visible)->toHaveCount(1);
        } else {
            expect($visible)->toHaveCount(0);
        }
    });

    it('containersForSlot is an alias for visibleContainers with slot', function () {
        TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
            'slot' => 'footer',
            'is_active' => true,
            'schedule_type' => ScheduleType::NONE->value,
        ]);

        $footerContainers = $this->page->containersForSlot('footer');

        expect($footerContainers)->toHaveCount(1);
    });
});

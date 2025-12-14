<?php

use Ameax\ContentContainerCore\Tests\Fixtures\Page;
use Ameax\ContentContainerCore\Tests\Fixtures\TestContainer;
use Ameax\ContentContainerCore\Tests\Fixtures\TestContainerLayout;
use Ameax\ContentContainerCore\Tests\Fixtures\TestContainerReference;
use Ameax\ContentContainerCore\Tests\Fixtures\TestContainerType;

beforeEach(function () {
    $this->page = Page::create([
        'title' => 'Test Page',
        'slug' => 'test-page',
    ]);
});

describe('ContainerReference', function () {
    it('can link containers in a collection', function () {
        $collectionContainer = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::COLLECTION,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        $textContainer = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        $reference = TestContainerReference::create([
            'collection_container_id' => $collectionContainer->id,
            'referenced_container_id' => $textContainer->id,
            'sort' => 1,
        ]);

        expect($reference->collection->id)->toBe($collectionContainer->id)
            ->and($reference->referencedContainer->id)->toBe($textContainer->id);
    });

    it('can retrieve references from collection container', function () {
        $collectionContainer = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::COLLECTION,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        $textContainer1 = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::TEXT,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        $textContainer2 = TestContainer::create([
            'containerable_type' => Page::class,
            'containerable_id' => $this->page->id,
            'type' => TestContainerType::IMAGE,
            'layout' => TestContainerLayout::DEFAULT,
        ]);

        TestContainerReference::create([
            'collection_container_id' => $collectionContainer->id,
            'referenced_container_id' => $textContainer1->id,
            'sort' => 2,
        ]);

        TestContainerReference::create([
            'collection_container_id' => $collectionContainer->id,
            'referenced_container_id' => $textContainer2->id,
            'sort' => 1,
        ]);

        $references = $collectionContainer->containerReferences;

        expect($references)->toHaveCount(2)
            ->and($references->first()->referenced_container_id)->toBe($textContainer2->id)
            ->and($references->last()->referenced_container_id)->toBe($textContainer1->id);
    });
});

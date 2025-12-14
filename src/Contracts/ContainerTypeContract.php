<?php

namespace Ameax\ContentContainerCore\Contracts;

/**
 * Contract for container type definitions.
 *
 * Container types define what kind of content a container holds (e.g., image, text, video).
 * This contract allows for project-specific container types without modifying core code.
 */
interface ContainerTypeContract
{
    /**
     * Get the enum value/identifier for this type.
     */
    public function getValue(): string;

    /**
     * Get the default data structure for this type.
     *
     * @return array<string, mixed> Default values for the container's data field
     */
    public function getDefaults(): array;

    /**
     * Get available layouts for this container type.
     *
     * @return array<ContainerLayoutContract> Array of available layouts
     */
    public function getAvailableLayouts(): array;

    /**
     * Get the view path for rendering this container type.
     *
     * @param  ContainerLayoutContract  $layout  The layout to use for rendering
     */
    public function getView(ContainerLayoutContract $layout): string;

    /**
     * Check if this type supports a specific feature.
     *
     * Common features:
     * - 'image_alignment': Type supports left/right image positioning
     * - 'responsive_images': Type uses responsive image variants
     * - 'scheduling': Type supports visibility scheduling
     * - 'collections': Type can contain references to other containers
     *
     * @param  string  $feature  The feature name to check
     */
    public function supports(string $feature): bool;

    /**
     * Get the icon URL for this container type.
     */
    public function getIcon(): string;

    /**
     * Get the human-readable label for this type.
     */
    public function getLabel(): ?string;
}

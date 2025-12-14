<?php

namespace Ameax\ContentContainerCore\Contracts;

/**
 * Contract for container layout definitions.
 *
 * Layouts define how a container type is visually presented (e.g., classic, overlay, centered).
 * Different container types may support different subsets of layouts.
 */
interface ContainerLayoutContract
{
    /**
     * Get the enum value/identifier for this layout.
     */
    public function getValue(): string;

    /**
     * Get the view directory name for this layout.
     * Used to construct the view path (e.g., 'classic' → 'frontend.{theme}.container.classic.{type}').
     */
    public function getViewDirectory(): string;

    /**
     * Check if this layout supports image alignment (left/right positioning).
     */
    public function hasImageAlignment(): bool;

    /**
     * Get the icon URL for this layout.
     */
    public function getIcon(): string;

    /**
     * Get the human-readable label for this layout.
     */
    public function getLabel(): ?string;
}

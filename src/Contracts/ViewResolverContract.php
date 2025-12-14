<?php

namespace Ameax\ContentContainerCore\Contracts;

/**
 * Contract for resolving view paths for container rendering.
 *
 * The view resolver abstracts the theme-aware view resolution logic,
 * allowing different projects to implement their own view lookup strategies.
 */
interface ViewResolverContract
{
    /**
     * Resolve the view path for a container type and layout.
     *
     * The implementation should handle:
     * - Theme-specific view lookup
     * - Fallback to default theme
     * - Layout-specific view directories
     *
     * @param  ContainerTypeContract  $type  The container type
     * @param  ContainerLayoutContract  $layout  The layout to use
     * @return string The resolved Blade view path
     */
    public function resolve(ContainerTypeContract $type, ContainerLayoutContract $layout): string;
}

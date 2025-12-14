<?php

namespace Ameax\ContentContainerCore\Contracts;

/**
 * Contract for resolving URLs from reference strings.
 *
 * The URL resolver handles conversion of reference strings (like "sku:ABC123")
 * to actual URLs. This abstraction allows project-specific URL resolution logic.
 */
interface UrlResolverContract
{
    /**
     * Resolve a URL from a reference string.
     *
     * Supported reference formats may include:
     * - "sku:ABC123" → Product URL by SKU
     * - "category:5" → Category URL by ID
     * - "/path/to/page" → Direct path (returned as-is)
     * - "https://..." → External URL (returned as-is)
     *
     * @param  string|null  $reference  The reference string to resolve
     * @return string|null The resolved URL, or null if resolution fails
     */
    public function resolve(?string $reference): ?string;
}

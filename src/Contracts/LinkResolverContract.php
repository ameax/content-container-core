<?php

namespace Ameax\ContentContainerCore\Contracts;

/**
 * Contract for resolving link references to full URLs.
 *
 * Implementations can resolve various link formats:
 * - Reference strings (e.g., 'sku:PRODUCT-123', 'category:electronics')
 * - Relative URLs (e.g., '/products/item')
 * - Named routes (e.g., 'route:product.show:id=5')
 * - Absolute URLs (returned as-is)
 *
 * Example implementation:
 *
 * ```php
 * class ShopLinkResolver implements LinkResolverContract
 * {
 *     public function resolve(string $link): ?string
 *     {
 *         // Handle SKU references
 *         if (str_starts_with($link, 'sku:')) {
 *             $sku = substr($link, 4);
 *             $product = Product::where('sku', $sku)->first();
 *             return $product?->url;
 *         }
 *
 *         // Handle absolute URLs
 *         if (filter_var($link, FILTER_VALIDATE_URL)) {
 *             return $link;
 *         }
 *
 *         // Handle relative URLs
 *         if (str_starts_with($link, '/')) {
 *             return url($link);
 *         }
 *
 *         return null;
 *     }
 *
 *     public function isExternal(string $link): bool
 *     {
 *         if (!filter_var($link, FILTER_VALIDATE_URL)) {
 *             return false;
 *         }
 *
 *         $linkHost = parse_url($link, PHP_URL_HOST);
 *         $appHost = parse_url(config('app.url'), PHP_URL_HOST);
 *
 *         return $linkHost !== $appHost;
 *     }
 * }
 * ```
 */
interface LinkResolverContract
{
    /**
     * Resolve a link reference to a full URL.
     *
     * @param  string  $link  The link to resolve (reference string, relative URL, or absolute URL)
     * @return string|null The resolved URL or null if unresolvable
     */
    public function resolve(string $link): ?string;

    /**
     * Check if a link points to an external domain.
     *
     * @param  string  $link  The link to check
     */
    public function isExternal(string $link): bool;
}

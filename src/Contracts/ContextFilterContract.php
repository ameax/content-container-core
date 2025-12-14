<?php

namespace Ameax\ContentContainerCore\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Contract for context-based container filtering.
 *
 * Context filters allow containers to be scoped to specific contexts
 * (e.g., tenants, teams, organizations). This abstraction enables the
 * content container package to remain agnostic of project-specific
 * context requirements.
 *
 * Examples of context implementations:
 * - TenantContextFilter: Filter containers by tenant (multi-tenancy)
 * - TeamContextFilter: Filter containers by team
 * - OrganizationContextFilter: Filter containers by organization
 */
interface ContextFilterContract
{
    /**
     * Get the database column name for context filtering.
     *
     * This column should exist in the containers table and be indexed
     * for optimal query performance.
     *
     * @return string Column name (e.g., 'tenant_id', 'team_id')
     */
    public function getContextColumn(): string;

    /**
     * Get the Eloquent relationship name on the Container model.
     *
     * Return null if no relationship is defined (e.g., for simple ID references).
     *
     * @return string|null Relationship method name (e.g., 'tenant', 'team')
     */
    public function getContextRelationship(): ?string;

    /**
     * Get the default context value for new containers.
     *
     * This value is used when creating new containers to pre-populate
     * the context field.
     *
     * @return mixed The default value (typically an ID or null)
     */
    public function getDefaultValue(): mixed;

    /**
     * Apply context filter to a query.
     *
     * This method should filter the query to only return containers
     * that match the current context (e.g., current tenant).
     *
     * @param  Builder<Model>|Relation<Model, Model, mixed>  $query  The query builder or relation to filter
     */
    public function applyScope(Builder|Relation $query): void;

    /**
     * Get the current context value for filtering.
     *
     * This is used by applyScope() to determine the active context.
     * Returns null if no context filtering should be applied.
     *
     * @return mixed The current context value or null
     */
    public function getCurrentContextValue(): mixed;

    /**
     * Check if context filtering is enabled.
     *
     * Some scenarios (e.g., admin panel) may want to disable context
     * filtering to show all containers regardless of context.
     */
    public function isEnabled(): bool;
}

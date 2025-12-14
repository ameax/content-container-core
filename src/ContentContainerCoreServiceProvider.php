<?php

namespace Ameax\ContentContainerCore;

use Ameax\ContentContainerCore\Contracts\ContextFilterContract;
use Ameax\ContentContainerCore\Contracts\LinkResolverContract;
use Ameax\ContentContainerCore\Contracts\UrlResolverContract;
use Ameax\ContentContainerCore\Contracts\ViewResolverContract;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class ContentContainerCoreServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('content-container-core')
            ->hasConfigFile()
            ->hasViews();

        // Note: Migrations are provided as stubs in database/migrations/*.stub
        // Projects should use their own migrations or copy the stubs
    }

    public function packageRegistered(): void
    {
        // Register contract bindings from config
        $this->registerContractBindings();
    }

    /**
     * Register contract bindings from configuration.
     */
    protected function registerContractBindings(): void
    {
        // ViewResolver binding
        $viewResolverClass = config('content-container-core.resolvers.view');
        if ($viewResolverClass && class_exists($viewResolverClass)) {
            $this->app->singleton(ViewResolverContract::class, $viewResolverClass);
        }

        // UrlResolver binding
        $urlResolverClass = config('content-container-core.resolvers.url');
        if ($urlResolverClass && class_exists($urlResolverClass)) {
            $this->app->singleton(UrlResolverContract::class, $urlResolverClass);
        }

        // ContextFilter binding
        $contextFilterClass = config('content-container-core.resolvers.context_filter');
        if ($contextFilterClass && class_exists($contextFilterClass)) {
            $this->app->singleton(ContextFilterContract::class, $contextFilterClass);
        }

        // LinkResolver binding
        $linkResolverClass = config('content-container-core.resolvers.link');
        if ($linkResolverClass && class_exists($linkResolverClass)) {
            $this->app->singleton(LinkResolverContract::class, $linkResolverClass);
        }
    }
}

<?php

namespace Webkul\Product\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\ElasticSearch;
use Webkul\Product\Console\Commands\Indexer;
use Webkul\Product\Console\Commands\PruneSearchImages;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Models\ProductProxy;
use Webkul\Product\Observers\ProductObserver;
use Webkul\Product\Services\Search\Connections\ElasticConnection;
use Webkul\Product\Services\Search\Engines\DatabaseEngine;
use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
use Webkul\Product\Services\Search\Indexers\ElasticSearchIndexer;
use Webkul\Product\Services\Search\SearchEngineAvailability;
use Webkul\Product\Services\Search\SearchEngineConfigurator;
use Webkul\Product\Services\Search\SearchEngineManager;

class ProductServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        include __DIR__.'/../Http/helpers.php';

        $this->registerConfig();

        $this->registerCommands();

        $this->registerSearchBindings();
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'product');

        $this->configureSearchEngines();

        ProductProxy::observe(ProductObserver::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('indexer:index --type=price')->dailyAt('00:01');

            $schedule->command('search-images:prune')->dailyAt('00:05');
        });

        $this->app->register(EventServiceProvider::class);
    }

    /**
     * Apply the recorded search engine settings once any engine's connection or the Elasticsearch
     * client is first resolved, so a request or command that never searches does not read them.
     */
    protected function configureSearchEngines(): void
    {
        $abstracts = array_map(
            fn (SearchEngineEnum $engine) => sprintf(SearchEngineAvailability::CONNECTION_BINDING, $engine->value),
            SearchEngineEnum::cases(),
        );

        foreach ([...$abstracts, ElasticSearch::class] as $abstract) {
            $this->callAfterResolving($abstract, fn () => app(SearchEngineConfigurator::class)->configure());
        }
    }

    /**
     * Register configuration.
     */
    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/product_types.php', 'product_types');
    }

    /**
     * Register the console commands of this package.
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([Indexer::class, PruneSearchImages::class]);
        }
    }

    /**
     * Register search engine bindings.
     */
    protected function registerSearchBindings(): void
    {
        $this->app->singleton(SearchEngineManager::class);

        $this->app->scoped(SearchEngineConfigurator::class);

        $this->app->singleton('product.search.connection.elastic', ElasticConnection::class);

        $this->app->singleton('product.search.engine.database', DatabaseEngine::class);

        $this->app->singleton('product.search.engine.elastic', ElasticSearchEngine::class);

        $this->app->singleton('product.search.indexer.elastic', ElasticSearchIndexer::class);
    }
}

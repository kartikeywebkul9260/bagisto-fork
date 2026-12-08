<?php

use Webkul\Core\ElasticSearch;
use Webkul\Product\Enums\SearchEngineEnum;
use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
use Webkul\Product\Services\Search\SearchEngineAvailability;
use Webkul\Product\Services\Search\SearchEngineConfigurator;

/**
 * Record Elasticsearch settings for a cluster reached without credentials.
 */
function recordElasticSettings(): void
{
    test()->setConfig([
        'search_engines.elastic.settings.auth_type' => 'none',
        'search_engines.elastic.settings.hosts' => 'http://recorded-host:9200',
        'search_engines.elastic.settings.index_prefix' => 'lazy_',
    ]);
}

/**
 * Drop the applied settings and the resolved connection, so the next use of search applies them afresh.
 */
function forgetSearchConfiguration(): void
{
    app()->forgetInstance(SearchEngineConfigurator::class);

    app()->forgetInstance('product.search.connection.elastic');

    config([
        'elasticsearch.connection' => 'default',
        'elasticsearch.connections.default.hosts' => ['http://env-host:9200'],
        'elasticsearch.index_prefix' => '',
    ]);
}

// ============================================================================
// Applying The Recorded Settings Lazily
// ============================================================================

it('should leave the Elasticsearch configuration alone until search is first used', function () {
    recordElasticSettings();

    forgetSearchConfiguration();

    expect(config('elasticsearch.connections.default.hosts'))->toBe(['http://env-host:9200'])
        ->and(config('elasticsearch.index_prefix'))->toBe('');
});

it('should apply the recorded settings once the Elasticsearch client is first resolved', function () {
    recordElasticSettings();

    forgetSearchConfiguration();

    app(ElasticSearch::class);

    expect(config('elasticsearch.connections.default.hosts'))->toBe(['http://recorded-host:9200'])
        ->and(config('elasticsearch.index_prefix'))->toBe('lazy_');
});

it('should apply the recorded settings once the Elasticsearch connection is first resolved', function () {
    recordElasticSettings();

    forgetSearchConfiguration();

    app('product.search.connection.elastic');

    expect(config('elasticsearch.connections.default.hosts'))->toBe(['http://recorded-host:9200']);
});

it('should apply the recorded index prefix before an index name is built', function () {
    recordElasticSettings();

    forgetSearchConfiguration();

    expect(ElasticSearchEngine::formatIndexName('default', 'en'))->toBe('lazy_products_default_en_index');
});

it('should keep settings under test when the client is resolved after them', function () {
    recordElasticSettings();

    forgetSearchConfiguration();

    app('product.search.connection.elastic')->configure(['hosts' => 'http://unsaved-host:9200']);

    app(ElasticSearch::class);

    expect(config('elasticsearch.connections.default.hosts'))->toBe(['http://unsaved-host:9200']);
});

it('should apply the recorded settings once any search engine connection is first resolved', function (SearchEngineEnum $engine) {
    $binding = sprintf(SearchEngineAvailability::CONNECTION_BINDING, $engine->value);

    app()->bind($binding, fn () => new stdClass);

    $this->mock(SearchEngineConfigurator::class)
        ->shouldReceive('configure')
        ->once();

    app($binding);
})->with(SearchEngineEnum::cases());

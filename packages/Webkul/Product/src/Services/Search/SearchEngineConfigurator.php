<?php

namespace Webkul\Product\Services\Search;

use Webkul\Product\Enums\SearchEngineEnum;

class SearchEngineConfigurator
{
    /**
     * Whether the recorded settings have already been applied.
     */
    protected bool $configured = false;

    /**
     * Create a new instance.
     */
    public function __construct(
        protected SearchEngineAvailability $availability,
    ) {}

    /**
     * Point every connectable engine at the settings the admin recorded.
     */
    public function configure(): void
    {
        if ($this->configured) {
            return;
        }

        $this->configured = true;

        foreach (SearchEngineEnum::cases() as $engine) {
            if (! $this->availability->isConnectable($engine)) {
                continue;
            }

            $this->availability->connection($engine)->configure();
        }
    }
}

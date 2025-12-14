<?php

namespace Ameax\ContentContainerCore\Commands;

use Illuminate\Console\Command;

class ContentContainerCoreCommand extends Command
{
    public $signature = 'content-container-core';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}

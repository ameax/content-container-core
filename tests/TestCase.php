<?php

namespace Ameax\ContentContainerCore\Tests;

use Ameax\ContentContainerCore\ContentContainerCoreServiceProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'Ameax\\ContentContainerCore\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );

        $this->setUpDatabase();
    }

    protected function getPackageProviders($app): array
    {
        return [
            ContentContainerCoreServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app): void
    {
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function setUpDatabase(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug');
            $table->timestamps();
        });

        $this->runMigrationStub('create_containers_table.php.stub');
        $this->runMigrationStub('create_container_references_table.php.stub');
    }

    protected function runMigrationStub(string $stubName): void
    {
        $stubPath = __DIR__.'/../database/migrations/'.$stubName;
        $migration = include $stubPath;
        $migration->up();
    }
}

<?php

namespace Faruque5698\SolidRepository;

use Illuminate\Support\ServiceProvider;
use Faruque5698\SolidRepository\Console\MakeModuleCommand;

class LaravelScaffoldServiceProvider extends ServiceProvider
{
    public function register()
    {

    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeModuleCommand::class,
            ]);
        }
    }
}

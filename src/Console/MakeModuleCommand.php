<?php

namespace Faruque5698\SolidRepository\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeModuleCommand extends Command
{
    protected $signature = 'make:module {name} {--only=}';
    protected $description = 'Create model, repository, service, and filter (filter only created, not used)';

    public function handle()
    {
        $name = Str::studly($this->argument('name'));
        $camel = Str::camel($name);
        $option = $this->option('only');

        $this->newLine();
        $this->info("🚀 Generating module: {$name}");
        if ($option) {
            $this->warn("👉 Only generating: {$option}");
        }

        switch ($option) {
            case 'model':
                $this->createModel($name);
                break;
            case 'repository':
                $this->createRepository($name);
                break;
            case 'service':
                $this->createService($name);
                break;
            case 'filter':
                $this->createFilter($name);
                break;
            default:
                $this->createModel($name);
                $this->createRepository($name);
                $this->createService($name);
                $this->createFilter($name);
        }

        $this->newLine();
        $this->info("🎉 Done! {$name} module files created successfully.");
    }

    // ---------- Model ----------
    protected function createModel($name)
    {
        $this->callSilent('make:model', ['name' => $name, '-m' => true]);
        $this->info('✅ Model & Migration created');
    }

    // ---------- Repository ----------
    protected function createRepository($name)
    {
        // 1️⃣ Base RepositoryInterface
        $baseInterfacePath = app_path("Repositories/Contracts/RepositoryInterface.php");

        if (!File::exists($baseInterfacePath)) {
            $this->createFileIfNotExists($baseInterfacePath, <<<PHP
<?php

namespace App\Repositories\Contracts;

interface RepositoryInterface
{
    public function all(array \$data = []);
    public function find(\$id);
    public function create(array \$data);
    public function update(array \$data, \$id);
    public function delete(\$id);
}
PHP
            );
            $this->info('✅ Base RepositoryInterface created');
        }

        // 2️⃣ Module-specific Repository Interface
        $repoInterfacePath = app_path("Repositories/Contracts/{$name}RepositoryInterface.php");
        $repoPath = app_path("Repositories/Eloquent/{$name}Repository.php");

        // Interface
        $this->createFileIfNotExists($repoInterfacePath, <<<PHP
<?php

namespace App\Repositories\Contracts;

interface {$name}RepositoryInterface extends RepositoryInterface
{
    //
}
PHP
        );

        // Implementation
        $this->createFileIfNotExists($repoPath, <<<PHP
<?php

namespace App\Repositories\Eloquent;

use App\Models\\{$name};
use App\Repositories\Contracts\\{$name}RepositoryInterface;

class {$name}Repository implements {$name}RepositoryInterface
{
    protected \$model;

    public function __construct({$name} \$model)
    {
        \$this->model = \$model;
    }

    public function all(array \$data = [])
    {
        return \$this->model->query()->get();
    }

    public function find(\$id)
    {
        return \$this->model->findOrFail(\$id);
    }

    public function create(\$data)
    {
        return \$this->model->create(\$data);
    }

    public function update(\$data, \$id)
    {
        \$item = \$this->model->findOrFail(\$id);
        \$item->update(\$data);
        return \$item;
    }

    public function delete(\$id)
    {
        return \$this->model->destroy(\$id);
    }
}
PHP
        );

        $this->info('✅ Repository created');
    }

    // ---------- Service ----------
    protected function createService($name)
    {
        $camel = Str::camel($name);
        $serviceInterfacePath = app_path("Services/{$name}/{$name}ServiceInterface.php");
        $servicePath = app_path("Services/{$name}/{$name}Service.php");

        $this->createFileIfNotExists($serviceInterfacePath, <<<PHP
<?php

namespace App\Services\\{$name};

interface {$name}ServiceInterface
{
    public function all(\$data = []);
    public function find(\$id);
    public function create(\$request);
    public function update(\$request, \$id);
    public function delete(\$id);
}
PHP
        );

        $this->createFileIfNotExists($servicePath, <<<PHP
<?php

namespace App\Services\\{$name};

use App\Repositories\Contracts\\{$name}RepositoryInterface;

class {$name}Service implements {$name}ServiceInterface
{
    protected \${$camel}Repository;

    public function __construct({$name}RepositoryInterface \${$camel}Repository)
    {
        \$this->{$camel}Repository = \${$camel}Repository;
    }

    public function all(\$data = [])
    {
        return \$this->{$camel}Repository->all(\$data);
    }

    public function find(\$id)
    {
        return \$this->{$camel}Repository->find(\$id);
    }

    public function create(\$request)
    {
        return \$this->{$camel}Repository->create(\$request->all());
    }

    public function update(\$request, \$id)
    {
        return \$this->{$camel}Repository->update(\$request->all(), \$id);
    }

    public function delete(\$id)
    {
        return \$this->{$camel}Repository->delete(\$id);
    }
}
PHP
        );

        $this->info('✅ Service created');
    }

    // ---------- Filter ----------
    protected function createFilter($name)
    {
        $filterPath = app_path("Helpers/Filter/{$name}Filter.php");
        $this->createFileIfNotExists($filterPath, <<<PHP
<?php

namespace App\Helpers\Filter;

class {$name}Filter
{
    public static function filter(\$query, array \$filters = [])
    {
        return \$query;
    }
}
PHP
        );

        $this->info('✅ Filter created');
    }

    // ---------- Helper ----------
    protected function createFileIfNotExists(string $path, string $content)
    {
        if (File::exists($path)) {
            $this->warn('⚠️ Skipped (already exists): ' . str_replace(base_path(), '', $path));
            return;
        }

        if (!File::exists(dirname($path))) {
            File::makeDirectory(dirname($path), 0755, true);
        }

        File::put($path, $content);
        $this->info('📄 Created: ' . str_replace(base_path(), '', $path));
    }
}

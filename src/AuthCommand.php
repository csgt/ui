<?php
namespace Laravel\Ui;

use InvalidArgumentException;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'ui:auth')]
class AuthCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ui:auth
                    { type=bootstrap : The preset type (bootstrap, sidebar) }
                    {--views : Only scaffold the authentication views}
                    {--force : Overwrite existing views by default}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scaffold basic login and registration views and routes';

    /**
     * The views that need to be exported.
     *
     * @var array
     */
    protected $views = [
        'auth/login.stub'             => 'auth/login.blade.php',
        'auth/passwords/confirm.stub' => 'auth/passwords/confirm.blade.php',
        'auth/passwords/email.stub'   => 'auth/passwords/email.blade.php',
        'auth/passwords/reset.stub'   => 'auth/passwords/reset.blade.php',
        'auth/register.stub'          => 'auth/register.blade.php',
        'auth/verify.stub'            => 'auth/verify.blade.php',
        'home.stub'                   => 'home.blade.php',
        'layouts/app.stub'            => 'layouts/app.blade.php',
        'component.stub'              => 'component.blade.php',
    ];

    protected $trans = [
        'es/auth.stub'       => 'es/auth.php',
        'es/login.stub'      => 'es/login.php',
        'es/pagination.stub' => 'es/pagination.php',
        'es/passwords.stub'  => 'es/passwords.php',
        'es/validation.stub' => 'es/validation.php',
        'es.json'            => 'es.json',
        'en.json'            => 'en.json',
    ];

    protected $seeders = [
        'DatabaseSeeder.stub'          => 'DatabaseSeeder.php',
        'GodSeeder.stub'               => 'GodSeeder.php',
        'InitialSeeder.stub'           => 'InitialSeeder.php',
        'MenuSeeder.stub'              => 'MenuSeeder.php',
        'ModulePermissionsSeeder.stub' => 'ModulePermissionsSeeder.php',
        'ModulesSeeder.stub'           => 'ModulesSeeder.php',
        'PermissionsSeeder.stub'       => 'PermissionsSeeder.php',
        'Sections.stub'                => 'Sections.php',
    ];

    /**
     * Execute the console command.
     *
     * @return void
     *
     * @throws \InvalidArgumentException
     */
    public function handle()
    {
        if (static::hasMacro($this->argument('type'))) {
            return call_user_func(static::$macros[$this->argument('type')], $this);
        }

        if (!in_array($this->argument('type'), ['bootstrap', 'sidebar'])) {
            throw new InvalidArgumentException('Invalid preset.');
        }

        $this->ensureDirectoriesExist();
        $this->exportViews();
        $this->exportLangs();
        $this->exportSeeders();

        if (!$this->option('views')) {
            $this->exportBackend();
        }

        $this->components->info('Authentication scaffolding generated successfully.');
    }

    /**
     * Create the directories for the files.
     *
     * @return void
     */
    protected function ensureDirectoriesExist()
    {
        if (!is_dir($directory = $this->getViewPath('layouts'))) {
            mkdir($directory, 0755, true);
        }

        if (!is_dir($directory = $this->getViewPath('auth/passwords'))) {
            mkdir($directory, 0755, true);
        }

        if (!is_dir($directory = app_path('Http/Controllers/Catalogs'))) {
            mkdir($directory, 0755, true);
        }

        if (!is_dir($directory = app()->langPath() . '/es')) {
            mkdir($directory, 0755, true);
        }
    }

    /**
     * The views to export. The sidebar preset renders its Vue auth screens through the
     * shared `component` view from the auth controllers, so it has no auth/* views.
     *
     * @return array
     */
    protected function viewsForPreset()
    {
        if ($this->argument('type') !== 'sidebar') {
            return $this->views;
        }

        return array_filter($this->views, fn ($key) => strpos($key, 'auth/') !== 0, ARRAY_FILTER_USE_KEY);
    }

    /**
     * Export the authentication views.
     *
     * @return void
     */
    protected function exportViews()
    {
        foreach ($this->viewsForPreset() as $key => $value) {
            if (file_exists($view = $this->getViewPath($value)) && !$this->option('force')) {
                if (!$this->components->confirm("The [$value] view already exists. Do you want to replace it?")) {
                    continue;
                }
            }

            $preset = ($key === 'layouts/app.stub' || strpos($key, 'auth/') === 0) ? $this->argument('type') : 'bootstrap';

            copy(__DIR__ . '/Auth/' . $preset . '-stubs/' . $key, $view);
        }
    }

    /**
     * Export the authentication langs.
     *
     * @return void
     */
    protected function exportLangs()
    {
        foreach ($this->trans as $key => $value) {
            if (file_exists($lang = app()->langPath() . '/' . $value) && !$this->option('force')) {
                if (!$this->confirm("The [{$value}] lang already exists. Do you want to replace it?")) {
                    continue;
                }
            }

            copy(
                __DIR__ . '/Auth/stubs/langs/' . $key,
                $lang
            );
        }
    }

    /**
     * Export the authentication seeders
     *
     * @return void
     */
    protected function exportSeeders()
    {
        foreach ($this->seeders as $key => $value) {
            if (file_exists($seed = database_path('seeders/' . $value)) && !$this->option('force')) {
                if (!$this->confirm("The [{$value}] seed already exists. Do you want to replace it?")) {
                    continue;
                }
            }

            copy(
                __DIR__ . '/Auth/stubs/seeders/' . $key,
                $seed
            );
        }
    }

    /**
     * Replace the auth controllers with the ones that render the Vue screens through the
     * `component` view (they add `RendersAuthComponent` and override the `show*` methods).
     *
     * @return void
     */
    protected function exportSidebarAuthControllers()
    {
        $source = __DIR__ . '/Auth/sidebar-stubs/controllers/Auth';

        foreach (glob($source . '/*.stub') as $stub) {
            copy($stub, app_path('Http/Controllers/Auth/' . basename($stub, '.stub') . '.php'));
        }
    }

    /**
     * Export the authentication backend.
     *
     * @return void
     */
    protected function exportBackend()
    {
        $this->callSilent('ui:controllers');

        if ($this->argument('type') === 'sidebar') {
            $this->exportSidebarAuthControllers();
        }

        $stubs = [
            'Controller',
            'HomeController',
            'Catalogs/RolesController',
            'Catalogs/UsersController',
            'ProfileController',
        ];

        foreach ($stubs as $stub) {
            $controller = app_path('Http/Controllers/' . $stub . '.php');

            if (file_exists($controller) && !$this->option('force')) {
                if ($this->components->confirm("The [" . $stub . ".php] file already exists. Do you want to replace it?", true)) {
                    file_put_contents($controller, $this->compileStub('controllers/' . $stub));
                }
            } else {
                file_put_contents($controller, $this->compileStub('controllers/' . $stub));
            }
        }

        if (!file_exists(database_path('migrations/0001_01_01_000000_create_users_table.php'))) {
            copy(
                __DIR__ . '/../stubs/migrations/2014_10_12_100000_create_password_resets_table.php',
                base_path('database/migrations/2014_10_12_100000_create_password_resets_table.php')
            );
        }

        file_put_contents(
            base_path('routes/web.php'),
            file_get_contents(__DIR__ . '/Auth/stubs/routes.stub')
        );
    }

    /**
     * Compiles the given stub.
     *
     * @param  string  $stub
     * @return string
     */
    protected function compileStub($stub)
    {
        return str_replace(
            '{{namespace}}',
            $this->laravel->getNamespace(),
            file_get_contents(__DIR__ . '/Auth/stubs/' . $stub . '.stub')
        );
    }

    /**
     * Get full view path relative to the application's configured view path.
     *
     * @param  string  $path
     * @return string
     */
    protected function getViewPath($path)
    {
        return implode(DIRECTORY_SEPARATOR, [
            config('view.paths')[0] ?? resource_path('views'), $path,
        ]);
    }
}

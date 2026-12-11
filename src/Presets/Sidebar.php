<?php

namespace Laravel\Ui\Presets;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;

class Sidebar extends Preset
{
    public static function install()
    {
        static::updatePackages();

        $files = new Filesystem;

        foreach ([
            'app.css' => resource_path('css/app.css'),
            'app.js' => resource_path('js/app.js'),
            'bootstrap.js' => resource_path('js/bootstrap.js'),
            'vite.config.js' => base_path('vite.config.js'),
        ] as $stub => $target) {
            $files->ensureDirectoryExists(dirname($target));
            $files->copy(__DIR__ . '/sidebar-stubs/' . $stub, $target);
        }
    }

    protected static function updatePackageArray(array $packages)
    {
        return [
            '@csgt/sidebar' => '^0.1.0',
            '@fortawesome/fontawesome-svg-core' => '^7.3.0',
            '@fortawesome/free-regular-svg-icons' => '^7.3.0',
            '@fortawesome/free-solid-svg-icons' => '^7.3.0',
            '@vitejs/plugin-vue' => '^6.0.5',
            'axios' => '^1.18.1',
            'chokidar' => '^5.0.0',
            'datatables.net-bs5' => '^2.0',
            'datatables.net-responsive-bs5' => '^3.0',
            'jquery' => '^4.1.0',
            'laravel-vite-plugin' => '^3.1',
            'moment' => '^2.30.1',
            'toastr' => '^2.1',
            'vite' => '^8.0.0',
            'vue' => '^3.3.0',
        ] + Arr::except($packages, ['@tailwindcss/vite', 'admin-lte', 'tailwindcss']);
    }
}

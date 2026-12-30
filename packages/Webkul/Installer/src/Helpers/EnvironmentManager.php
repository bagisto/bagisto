<?php

namespace Webkul\Installer\Helpers;

use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class EnvironmentManager
{
    /**
     * Generate `.env` file for installation.
     */
    public function generateEnv(array $data): bool|Exception
    {
        $envExamplePath = base_path('.env.example');

        $envPath = base_path('.env');

        if (! file_exists($envPath)) {
            if (file_exists($envExamplePath)) {
                copy($envExamplePath, $envPath);
            } else {
                touch($envPath);
            }
        }

        return $this->updateEnvVariables($data);
    }

    /**
     * Get environment variable value from `.env` file.
     *
     * @param  mixed  $default
     */
    public function getEnvVariable(string $key, $default = null): string|bool
    {
        $lines = file(base_path('.env'));

        if ($lines === false) {
            return $default;
        }

        return $this->resolveEnvVariable($lines, $key, $default);
    }

    /**
     * Resolve an environment variable value from the given `.env` file lines.
     *
     * @param  array<int, string>  $lines
     * @param  mixed  $default
     */
    protected function resolveEnvVariable(array $lines, string $key, $default = null): string|bool
    {
        foreach ($lines as $line) {
            $line = trim($line);

            /**
             * Skip blank lines and comments.
             */
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            /**
             * Split on the first `=` only, so values that themselves contain
             * `=` (e.g. passwords or tokens) are preserved intact instead of
             * being truncated at the first `=`.
             */
            $rowValues = explode('=', $line, 2);

            if (count($rowValues) !== 2) {
                continue;
            }

            if (trim($rowValues[0]) === $key) {
                return trim(trim($rowValues[1]), '"');
            }
        }

        return $default;
    }

    /**
     * Update a single environment variable in `.env` file.
     *
     * A carriage return or newline in the value would let it write further `.env` lines of its own,
     * so they are stripped before the value is placed. The key is quoted into the pattern and the
     * value is substituted through a callback, so neither can be read as a regular expression.
     */
    public function updateEnvVariable(string $key, string $value, bool $addQuotes = false): void
    {
        $data = file_get_contents(base_path('.env'));

        $value = str_replace(["\r", "\n"], '', $value);

        if ($addQuotes || preg_match('/\s/', $value)) {
            $value = '"'.$value.'"';
        }

        $data = preg_replace_callback(
            '/^'.preg_quote($key, '/').'=.*/m',
            fn (): string => $key.'='.$value,
            $data
        );

        file_put_contents(base_path('.env'), $data);
    }

    /**
     * Update multiple environment variables in `.env` file.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEnvVariables(array $data): bool
    {
        $envParams = [];

        if (isset($data['app_name'])) {
            $envParams['APP_NAME'] = $data['app_name'] ?? null;
            $envParams['APP_URL'] = $data['app_url'];
            $envParams['APP_CURRENCY'] = $data['app_currency'];
            $envParams['APP_LOCALE'] = $data['app_locale'];
            $envParams['APP_TIMEZONE'] = $data['app_timezone'];
        }

        if (isset($data['db_hostname'])) {
            $envParams['DB_HOST'] = $data['db_hostname'];
            $envParams['DB_DATABASE'] = $data['db_name'];
            $envParams['DB_PREFIX'] = $data['db_prefix'] ?? '';
            $envParams['DB_USERNAME'] = $data['db_username'];
            $envParams['DB_PASSWORD'] = $data['db_password'];
            $envParams['DB_CONNECTION'] = $data['db_connection'];
            $envParams['DB_PORT'] = (int) $data['db_port'];
        }

        try {
            foreach ($envParams as $key => $value) {
                $this->updateEnvVariable($key, (string) $value);
            }

            return true;
        } catch (Exception $e) {
            report($e);

            return false;
        }
    }

    /**
     * Load temporary environment configurations and set up database connection for installation.
     */
    public function loadEnvConfigs(): void
    {
        /**
         * Setting application environment.
         */
        app()['env'] = $this->getEnvVariable('APP_ENV');

        /**
         * Setting application configuration.
         */
        config([
            'app.env' => $this->getEnvVariable('APP_ENV'),
            'app.name' => $this->getEnvVariable('APP_NAME'),
            'app.url' => $this->getEnvVariable('APP_URL'),
            'app.timezone' => $this->getEnvVariable('APP_TIMEZONE'),
            'app.locale' => $this->getEnvVariable('APP_LOCALE'),
            'app.currency' => $this->getEnvVariable('APP_CURRENCY'),
        ]);

        /**
         * Setting database configurations.
         */
        $databaseConnection = $this->getEnvVariable('DB_CONNECTION');

        DB::purge();

        config([
            'database.default' => $databaseConnection,
            "database.connections.{$databaseConnection}.host" => $this->getEnvVariable('DB_HOST'),
            "database.connections.{$databaseConnection}.port" => $this->getEnvVariable('DB_PORT'),
            "database.connections.{$databaseConnection}.database" => $this->getEnvVariable('DB_DATABASE'),
            "database.connections.{$databaseConnection}.username" => $this->getEnvVariable('DB_USERNAME'),
            "database.connections.{$databaseConnection}.password" => $this->getEnvVariable('DB_PASSWORD'),
            "database.connections.{$databaseConnection}.prefix" => $this->getEnvVariable('DB_PREFIX'),
        ]);

        DB::reconnect($databaseConnection);

        $this->forgetResolvedCacheStores();
    }

    /**
     * Drop the cache stores resolved before the database was chosen, so they bind to the
     * connection just configured.
     *
     * The default cache store is the database one, and it keeps the connection it resolved on
     * first use — which is `mysql`, the configuration default, whatever the installer goes on to
     * select. Left alone, every cache write during installation is sent to a connection the
     * installer never configures, and installing on anything but MySQL fails.
     */
    protected function forgetResolvedCacheStores(): void
    {
        app()->forgetInstance('cache');

        app()->forgetInstance('cache.store');

        Cache::clearResolvedInstances();
    }

    /**
     * Generate application key.
     */
    public function generateKey()
    {
        Artisan::call('key:generate');
    }

    /**
     * Storage link.
     */
    public function storageLink(): void
    {
        Artisan::call('storage:link');
    }

    /**
     * Optimize clear.
     */
    public function optimizeClear(): void
    {
        Artisan::call('optimize:clear');
    }
}

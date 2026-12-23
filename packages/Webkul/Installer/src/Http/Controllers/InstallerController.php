<?php

namespace Webkul\Installer\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Webkul\Installer\Helpers\DatabaseManager;
use Webkul\Installer\Helpers\EnvironmentManager;
use Webkul\Installer\Helpers\ServerRequirements;

class InstallerController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ServerRequirements $serverRequirements,
        protected EnvironmentManager $environmentManager,
        protected DatabaseManager $databaseManager,
    ) {}

    /**
     * Display the installer welcome page.
     *
     * @return View|RedirectResponse
     */
    public function index()
    {
        $phpVersion = $this->serverRequirements->checkPHPversion();

        $requirements = $this->serverRequirements->validate();

        if (request()->has('locale')) {
            return redirect()->route('installer.index');
        }

        return view('installer::installer.index', compact('requirements', 'phpVersion'));
    }

    /**
     * Run migration.
     *
     * @return JsonResponse
     */
    public function runMigration(Request $request)
    {
        $this->abortIfInstalled();

        $this->environmentManager->generateEnv($request->all());

        $this->environmentManager->loadEnvConfigs();

        $isDatabaseConnected = $this->databaseManager->checkDatabaseConnection();

        if (! $isDatabaseConnected) {
            return response()->json([
                'migrated' => false,
            ], 500);
        }

        return $this->databaseManager->migrateFresh()
            ? response()->json(['migrated' => true])
            : response()->json(['migrated' => false], 500);
    }

    /**
     * Run seeder.
     *
     * @return JsonResponse
     */
    public function runSeeder()
    {
        $this->abortIfInstalled();

        $selectedParameters = request('selectedParameters');

        $allParameters = request('allParameters');

        $appLocale = $allParameters['app_locale'] ?? null;

        $appCurrency = $allParameters['app_currency'] ?? null;

        $allowedLocales = array_unique(
            array_merge(
                [($appLocale ?? 'en')],
                $selectedParameters['allowed_locales']
            )
        );

        $allowedCurrencies = array_unique(
            array_merge(
                [($appCurrency ?? 'USD')],
                $selectedParameters['allowed_currencies']
            )
        );

        $isEnvVariablesUpdated = $this->environmentManager->updateEnvVariables($allParameters);

        if ($isEnvVariablesUpdated) {
            $isSeeded = $this->databaseManager->seed([
                'default_locales' => $appLocale,
                'default_currency' => $appCurrency,
                'allowed_locales' => $allowedLocales,
                'allowed_currencies' => $allowedCurrencies,
                'skip_admin_creation' => true,
            ]);

            $this->environmentManager->storageLink();

            $this->environmentManager->optimizeClear();

            return $isSeeded
                ? response()->json(['seeded' => true])
                : response()->json(['seeded' => false], 500);
        }

        return response()->json(['seeded' => false], 500);
    }

    /**
     * Seed sample products.
     *
     * @return JsonResponse
     */
    public function seedSampleProducts()
    {
        $this->abortIfInstalled();

        $defaultLocale = config('app.locale');

        $allowedLocales = array_values(array_unique(array_merge(
            [$defaultLocale],
            (array) request()->input('selectedLocales', [])
        )));

        $defaultCurrency = config('app.currency');

        $allowedCurrencies = array_values(array_unique(array_merge(
            [$defaultCurrency],
            (array) request()->input('selectedCurrencies', [])
        )));

        $isSeeded = $this->databaseManager->seedSampleProducts([
            'default_locale' => $defaultLocale,
            'allowed_locales' => $allowedLocales,
            'default_currency' => $defaultCurrency,
            'allowed_currencies' => $allowedCurrencies,
        ]);

        return $isSeeded
            ? response()->json(['sample_products_seeded' => true])
            : response()->json(['sample_products_seeded' => false], 500);
    }

    /**
     * Create admin user.
     *
     * @return JsonResponse
     */
    public function createAdminUser(Request $request)
    {
        $this->abortIfInstalled();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $data = $request->only(['name', 'email', 'password']);

        return $this->databaseManager->createAdminUser($data)
            ? response()->json(['admin_user_created' => true])
            : response()->json(['admin_user_created' => false], 500);
    }

    /**
     * Refuse an installer action once the application is already installed.
     *
     * The install routes stay registered for the life of the application, so every action that
     * writes state re-checks the install flag itself rather than relying on the middleware alone.
     */
    protected function abortIfInstalled(): void
    {
        abort_if($this->databaseManager->isInstalled(), 403);
    }
}

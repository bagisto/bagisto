<?php

use Illuminate\Support\Facades\Storage;
use Pest\Repositories\DatasetsRepository;
use Webkul\Admin\Tests\AdminTestCase;
use Webkul\Category\Tests\CategoryTestCase;
use Webkul\Checkout\Tests\CheckoutTestCase;
use Webkul\Core\Tests\CoreTestCase;
use Webkul\Customer\Tests\CustomerTestCase;
use Webkul\DataGrid\Tests\DataGridTestCase;
use Webkul\EUWithdrawal\Tests\EUWithdrawalTestCase;
use Webkul\FPC\Tests\FPCTestCase;
use Webkul\Installer\Tests\InstallerTestCase;
use Webkul\Marketing\Tests\MarketingTestCase;
use Webkul\Omnibus\Tests\OmnibusTestCase;
use Webkul\PayGlocal\Tests\PayGlocalTestCase;
use Webkul\Payment\Tests\PaymentTestCase;
use Webkul\Paypal\Tests\PaypalTestCase;
use Webkul\PayU\Tests\PayUTestCase;
use Webkul\PhonePe\Tests\PhonePeTestCase;
use Webkul\Product\Tests\ProductTestCase;
use Webkul\Razorpay\Tests\RazorpayTestCase;
use Webkul\Rule\Tests\RuleTestCase;
use Webkul\Sales\Tests\SalesTestCase;
use Webkul\Shipping\Tests\ShippingTestCase;
use Webkul\Shop\Tests\ShopTestCase;
use Webkul\Stripe\Tests\StripeTestCase;
use Webkul\Tax\Tests\TaxTestCase;
use Webkul\Theme\Tests\ThemeTestCase;

ini_set('memory_limit', getenv('PEST_MEMORY_LIMIT') ?: '1024M');

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

uses(AdminTestCase::class)->in('../packages/Webkul/Admin/tests');
uses(CategoryTestCase::class)->in('../packages/Webkul/Category/tests');
uses(CheckoutTestCase::class)->in('../packages/Webkul/Checkout/tests');
uses(CoreTestCase::class)->in('../packages/Webkul/Core/tests');
uses(CustomerTestCase::class)->in('../packages/Webkul/Customer/tests');
uses(DataGridTestCase::class)->in('../packages/Webkul/DataGrid/tests');
uses(EUWithdrawalTestCase::class)->in('../packages/Webkul/EUWithdrawal/tests');
uses(FPCTestCase::class)->in('../packages/Webkul/FPC/tests');
uses(InstallerTestCase::class)->in('../packages/Webkul/Installer/tests');
uses(OmnibusTestCase::class)->in('../packages/Webkul/Omnibus/tests');
uses(PayGlocalTestCase::class)->in('../packages/Webkul/PayGlocal/tests');
uses(PaymentTestCase::class)->in('../packages/Webkul/Payment/tests');
uses(PaypalTestCase::class)->in('../packages/Webkul/Paypal/tests');
uses(PayUTestCase::class)->in('../packages/Webkul/PayU/tests');
uses(PhonePeTestCase::class)->in('../packages/Webkul/PhonePe/tests');
uses(ProductTestCase::class)->in('../packages/Webkul/Product/tests');
uses(RazorpayTestCase::class)->in('../packages/Webkul/Razorpay/tests');
uses(RuleTestCase::class)->in('../packages/Webkul/Rule/tests');
uses(MarketingTestCase::class)->in('../packages/Webkul/Marketing/tests');
uses(SalesTestCase::class)->in('../packages/Webkul/Sales/tests');
uses(ShippingTestCase::class)->in('../packages/Webkul/Shipping/tests');
uses(ShopTestCase::class)->in('../packages/Webkul/Shop/tests');
uses(StripeTestCase::class)->in('../packages/Webkul/Stripe/tests');
uses(TaxTestCase::class)->in('../packages/Webkul/Tax/tests');
uses(ThemeTestCase::class)->in('../packages/Webkul/Theme/tests');

/*
|--------------------------------------------------------------------------
| Storage Isolation
|--------------------------------------------------------------------------
|
| Tests upload, write and delete files on the default and private disks, and a rolled back
| transaction neither removes a written file nor puts a deleted one back. Every test works on
| temporary disks, so a run against a developer's own store leaves that store's files alone.
|
*/

uses()->beforeEach(function (): void {
    foreach ([Storage::getDefaultDriver(), 'private'] as $disk) {
        Storage::fake($disk, config("filesystems.disks.{$disk}", []));
    }
})->in('../packages/Webkul');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| Custom expectations shared by every package suite. Prices are compared within half of the
| current currency's smallest unit, so a test never fails on a floating point tail the customer
| would never see — including one that falls either side of a rounding boundary, which comparing
| the formatted strings turns into a whole unit of difference.
|
*/

expect()->extend('toBePrice', function (float $expected, ?int $decimal = null): object {
    $decimal ??= core()->getCurrentCurrency()->decimal;

    $actual = (float) $this->value;

    if (abs($actual - $expected) <= 0.5 / 10 ** $decimal) {
        $actual = $expected;
    }

    expect(number_format($actual, $decimal))->toBe(number_format($expected, $decimal));

    return $this;
});

/*
|--------------------------------------------------------------------------
| Datasets
|--------------------------------------------------------------------------
|
| Datasets shared by every package suite live in tests/Datasets and are loaded by Pest on
| boot. Pest scopes a dataset to the directory it is declared in, which would hide one
| declared here from the package suites, so they are registered against the repository
| root instead. Package-specific datasets belong next to the tests that use them.
|
*/

/**
 * Register a dataset every test in the repository can use, whichever package it lives in.
 */
function sharedDataset(string $name, Closure|iterable $dataset): void
{
    DatasetsRepository::set($name, $dataset, dirname(__DIR__));
}

<?php

declare(strict_types=1);

namespace Webkul\Checkout\Tests;

use Tests\TestCase;
use Webkul\Core\Tests\Concerns\CoreAssertions;
use Webkul\Product\Tests\Concerns\ProductTestBench;

class CheckoutTestCase extends TestCase
{
    use CoreAssertions, ProductTestBench;
}

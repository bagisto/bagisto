<?php

declare(strict_types=1);

namespace Webkul\Shipping\Tests;

use Tests\TestCase;
use Webkul\Core\Tests\Concerns\CoreAssertions;
use Webkul\Product\Tests\Concerns\ProductTestBench;

class ShippingTestCase extends TestCase
{
    use CoreAssertions, ProductTestBench;
}

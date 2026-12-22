<?php

declare(strict_types=1);

namespace Webkul\EUWithdrawal\Tests;

use Tests\TestCase;
use Webkul\Core\Tests\Concerns\CoreAssertions;
use Webkul\Shop\Tests\Concerns\ShopTestBench;

class EUWithdrawalTestCase extends TestCase
{
    use CoreAssertions, ShopTestBench;
}

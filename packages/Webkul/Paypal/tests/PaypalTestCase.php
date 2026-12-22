<?php

declare(strict_types=1);

namespace Webkul\Paypal\Tests;

use Tests\TestCase;
use Webkul\Payment\Tests\Concerns\ProvidePaymentHelpers;

class PaypalTestCase extends TestCase
{
    use ProvidePaymentHelpers;
}

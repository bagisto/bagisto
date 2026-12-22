<?php

declare(strict_types=1);

namespace Webkul\Omnibus\Tests;

use Webkul\Omnibus\Tests\Concerns\OmnibusEnablement;
use Webkul\Shop\Tests\ShopTestCase;

class OmnibusTestCase extends ShopTestCase
{
    use OmnibusEnablement;
}

<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Task\Cron;

use Infrangible\Task\Cron\Base;
use Infrangible\CatalogProductBought\Traits\Task;

/**
 * The cron job task_catalog_product_bought, which collects the products bought together.
 */
class Collect extends Base
{
    use Task;
}

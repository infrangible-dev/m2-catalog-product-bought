<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Traits;

use Infrangible\CatalogProductBought\Task\Collect;

/**
 * Name and class of the task, for its cron job and console command.
 */
trait Task
{
    /**
     * Returns the name of the task.
     *
     * @return string
     */
    protected function getTaskName(): string
    {
        return 'catalog_product_bought';
    }

    /**
     * Returns the class of the task.
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return Collect::class;
    }
}

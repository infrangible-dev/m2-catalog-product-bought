<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Helper;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;

/**
 * Settings of the products bought together.
 */
class Data
{
    private const CONFIG_PATH = 'infrangible_catalogproductbought/';

    private const DEFAULT_DAYS = 365;

    private const DEFAULT_MINIMUM_ORDERS = 2;

    private const DEFAULT_PRODUCT_COUNT = 4;

    /**
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(protected Stores $storeHelper, protected Variables $variables)
    {
    }

    /**
     * Tells whether the products are collected and shown in the store.
     *
     * @param int|null $storeId null for the current store
     *
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'general/enabled', false, $storeId);
    }

    /**
     * Returns the age of the orders in days.
     *
     * @param int $storeId
     *
     * @return int
     */
    public function getDays(int $storeId): int
    {
        return $this->getNumber('general/days', self::DEFAULT_DAYS, $storeId);
    }

    /**
     * Returns the number of orders that have to contain both products.
     *
     * @param int $storeId
     *
     * @return int
     */
    public function getMinimumOrders(int $storeId): int
    {
        return $this->getNumber('general/minimum_orders', self::DEFAULT_MINIMUM_ORDERS, $storeId);
    }

    /**
     * Tells whether the products are shown in an area of the current store.
     *
     * @param string $area group of the settings: product_page or cart
     *
     * @return bool
     */
    public function isShown(string $area): bool
    {
        return $this->isEnabled() &&
            $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . $area . '/enabled');
    }

    /**
     * Returns the highest number of products in an area of the current store.
     *
     * @param string $area group of the settings: product_page or cart
     *
     * @return int
     */
    public function getProductCount(string $area): int
    {
        return $this->getNumber($area . '/product_count', self::DEFAULT_PRODUCT_COUNT);
    }

    /**
     * Returns a setting as positive number, or the default without a valid one.
     *
     * @param string $field
     * @param int $defaultValue
     * @param int|null $storeId
     *
     * @return int
     */
    private function getNumber(string $field, int $defaultValue, ?int $storeId = null): int
    {
        $value = trim(
            $this->variables->stringValueOrDefault(
                $this->storeHelper->getStoreConfig(self::CONFIG_PATH . $field, '', false, $storeId)
            )
        );

        return ctype_digit($value) && (int)$value > 0 ? (int)$value : $defaultValue;
    }
}

<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Generator;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Sales\Model\Order;
use Zend_Db_Statement_Exception;

/**
 * Counts the orders that contain two products and stores the result per store.
 */
class Bought
{
    private const TABLE = 'infrangible_catalog_product_bought';

    private const SECONDS_PER_DAY = 86400;

    /** Products per product that are stored, more than shown, because some may be sold out or disabled. */
    private const PRODUCTS_PER_PRODUCT = 30;

    /** Orders with more items say little about products that fit together, but take most of the time. */
    private const MAXIMUM_ITEMS = 50;

    private const ROWS_PER_INSERT = 1000;

    /** Orders that were not paid or not delivered. */
    private const IGNORED_STATES = [Order::STATE_CANCELED, Order::STATE_PENDING_PAYMENT];

    /**
     * @param ResourceConnection $resourceConnection
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the products that were bought together, the most frequent ones of each product first.
     *
     * The rows are read without locking the orders, so customers can place orders in the meantime.
     *
     * @param int $storeId
     * @param int $days age of the orders
     * @param int $minimumOrders number of orders that have to contain both products
     *
     * @return Generator
     * @phpstan-return Generator<int, array{store_id: int, product_id: int, bought_product_id: int, order_count: int}>
     * @throws Zend_Db_Statement_Exception
     */
    public function getPairs(int $storeId, int $days, int $minimumOrders): Generator
    {
        $statement = $this->getSalesConnection()->query($this->getPairsSelect($storeId, $days, $minimumOrders));

        $currentProductId = 0;
        $count = 0;

        while (true) {
            $row = $statement->fetch();

            if (! is_array($row)) {
                break;
            }

            $productId = $this->variables->intValue($row[ 'product_id' ] ?? 0);

            if ($productId !== $currentProductId) {
                $currentProductId = $productId;
                $count = 0;
            }

            $count++;

            if ($count > self::PRODUCTS_PER_PRODUCT) {
                continue;
            }

            yield [
                'store_id'          => $storeId,
                'product_id'        => $productId,
                'bought_product_id' => $this->variables->intValue($row[ 'bought_product_id' ] ?? 0),
                'order_count'       => $this->variables->intValue($row[ 'order_count' ] ?? 0)
            ];
        }
    }

    /**
     * Replaces the products of a store. Until the end, customers see the previous ones.
     *
     * @param int $storeId
     * @param iterable $pairs
     *
     * @phpstan-param iterable<array{store_id: int, product_id: int, bought_product_id: int, order_count: int}> $pairs
     *
     * @return int number of pairs
     * @throws Exception
     */
    public function replacePairs(int $storeId, iterable $pairs): int
    {
        $connection = $this->getConnection();
        $count = 0;
        $rows = [];

        $connection->beginTransaction();

        try {
            $connection->delete($this->getTable(), ['store_id = ?' => $storeId]);

            foreach ($pairs as $pair) {
                $rows[] = $pair;
                $count++;

                if (count($rows) === self::ROWS_PER_INSERT) {
                    $connection->insertMultiple($this->getTable(), $rows);

                    $rows = [];
                }
            }

            if ($rows !== []) {
                $connection->insertMultiple($this->getTable(), $rows);
            }

            $connection->commit();
        } catch (Exception $exception) {
            $connection->rollBack();

            throw $exception;
        }

        return $count;
    }

    /**
     * Returns the IDs of the products that were bought together with the products, the most frequent ones first.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @param int $limit
     *
     * @return int[]
     */
    public function getBoughtProductIds(int $storeId, array $productIds, int $limit): array
    {
        if ($productIds === []) {
            return [];
        }

        $connection = $this->getConnection();

        $select = $connection->select();

        $select->from(['bought' => $this->getTable()], ['bought_product_id']);
        $select->where('bought.store_id = ?', $storeId);
        $select->where('bought.product_id IN (?)', $productIds);
        $select->where('bought.bought_product_id NOT IN (?)', $productIds);
        $select->group('bought.bought_product_id');
        $select->order(['SUM(bought.order_count) DESC', 'bought.bought_product_id DESC']);
        $select->limit($limit);

        return array_map(
            fn (mixed $productId): int => $this->variables->intValue($productId),
            array_values($connection->fetchCol($select))
        );
    }

    /**
     * Returns the query of the products in the same orders.
     *
     * Items of configurable products and bundles count as the product that was added to the cart.
     *
     * @param int $storeId
     * @param int $days
     * @param int $minimumOrders
     *
     * @return Select
     */
    private function getPairsSelect(int $storeId, int $days, int $minimumOrders): Select
    {
        $itemTable = $this->resourceConnection->getTableName('sales_order_item', 'sales');

        $select = $this->getSalesConnection()->select();

        $select->from(
            ['sales_order' => $this->resourceConnection->getTableName('sales_order', 'sales')],
            ['order_count' => 'COUNT(DISTINCT sales_order.entity_id)']
        );
        $select->join(
            ['item' => $itemTable],
            'item.order_id = sales_order.entity_id AND item.parent_item_id IS NULL',
            ['product_id']
        );
        $select->join(
            ['bought_item' => $itemTable],
            'bought_item.order_id = sales_order.entity_id AND bought_item.parent_item_id IS NULL' .
            ' AND bought_item.product_id <> item.product_id',
            ['bought_product_id' => 'product_id']
        );
        $select->where('sales_order.store_id = ?', $storeId);
        $select->where('sales_order.created_at >= ?', gmdate('Y-m-d H:i:s', time() - $days * self::SECONDS_PER_DAY));
        $select->where('sales_order.state NOT IN (?)', self::IGNORED_STATES);
        $select->where('sales_order.total_item_count BETWEEN 2 AND ?', self::MAXIMUM_ITEMS);
        $select->group(['item.product_id', 'bought_item.product_id']);
        $select->having('COUNT(DISTINCT sales_order.entity_id) >= ?', $minimumOrders);
        $select->order(
            [
                'item.product_id ASC',
                'COUNT(DISTINCT sales_order.entity_id) DESC',
                'MAX(sales_order.entity_id) DESC',
                'bought_item.product_id DESC'
            ]
        );

        return $select;
    }

    /**
     * Returns the table of the products.
     *
     * @return string
     */
    private function getTable(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE);
    }

    /**
     * Returns the connection of the products.
     *
     * @return AdapterInterface
     */
    private function getConnection(): AdapterInterface
    {
        return $this->resourceConnection->getConnection();
    }

    /**
     * Returns the connection of the orders.
     *
     * @return AdapterInterface
     */
    private function getSalesConnection(): AdapterInterface
    {
        return $this->resourceConnection->getConnection('sales');
    }
}

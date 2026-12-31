<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Test\Unit\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductBought\Model\ResourceModel\Bought;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Zend_Db_Statement_Exception;
use Zend_Db_Statement_Interface;

/**
 * Tests storing the products bought together.
 */
class BoughtTest extends TestCase
{
    /**
     * Only the first products of each product are kept.
     *
     * @return void
     * @throws Zend_Db_Statement_Exception
     */
    public function testLimitPerProduct(): void
    {
        $rows = [];

        for ($number = 1; $number <= 40; $number++) {
            $rows[] = ['product_id' => '1', 'bought_product_id' => (string)(100 + $number), 'order_count' => '3'];
        }

        $rows[] = ['product_id' => '2', 'bought_product_id' => '1', 'order_count' => '5'];
        $rows[] = false;

        $statement = $this->createStub(Zend_Db_Statement_Interface::class);
        $statement->method('fetch')->willReturnOnConsecutiveCalls(...$rows);

        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($this->createStub(Select::class));
        $connection->method('query')->willReturn($statement);

        $pairs = iterator_to_array($this->createResource($connection)->getPairs(4, 365, 2), false);

        $this->assertCount(31, $pairs);
        $this->assertSame(
            ['store_id' => 4, 'product_id' => 1, 'bought_product_id' => 130, 'order_count' => 3],
            $pairs[ 29 ]
        );
        $this->assertSame(
            ['store_id' => 4, 'product_id' => 2, 'bought_product_id' => 1, 'order_count' => 5],
            $pairs[ 30 ]
        );
    }

    /**
     * All pairs are written in several steps within one transaction.
     *
     * @return void
     * @throws Exception
     */
    public function testReplacePairs(): void
    {
        $sizes = [];

        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())->method('beginTransaction');
        $connection->expects($this->once())->method('commit');
        $connection->expects($this->never())->method('rollBack');
        $connection->method('insertMultiple')->willReturnCallback(
            static function (string $table, array $rows) use (&$sizes): int {
                $sizes[] = count($rows);

                return count($rows);
            }
        );

        $pair = ['store_id' => 1, 'product_id' => 1, 'bought_product_id' => 2, 'order_count' => 3];

        $this->assertSame(
            2001,
            $this->createResource($connection)->replacePairs(1, array_fill(0, 2001, $pair))
        );
        $this->assertSame([1000, 1000, 1], $sizes);
    }

    /**
     * An error keeps the previous products.
     *
     * @return void
     * @throws Exception
     */
    public function testError(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->never())->method('commit');
        $connection->expects($this->once())->method('rollBack');
        $connection->method('delete')->willThrowException(new RuntimeException('Lost connection'));

        $this->expectException(RuntimeException::class);

        $this->createResource($connection)->replacePairs(1, []);
    }

    /**
     * Creates the resource model.
     *
     * @param AdapterInterface $connection
     *
     * @return Bought
     */
    private function createResource(AdapterInterface $connection): Bought
    {
        $resourceConnection = $this->createStub(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        return new Bought($resourceConnection, new Variables());
    }
}

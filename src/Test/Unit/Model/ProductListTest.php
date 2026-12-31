<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductBought\Model\ProductList;
use Infrangible\CatalogProductBought\Model\ResourceModel\Bought;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Model\Config;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use PHPUnit\Framework\TestCase;

/**
 * Tests the selection of the products that are shown.
 */
class ProductListTest extends TestCase
{
    /**
     * The products keep the order of their IDs, sold out and missing ones are replaced with the next ones.
     *
     * @return void
     */
    public function testProducts(): void
    {
        $productList = $this->createProductList(
            [5, 3, 9, 7, 1],
            [
                $this->createProduct(1, true),
                $this->createProduct(3, false),
                $this->createProduct(5, true),
                $this->createProduct(7, true)
            ]
        );

        $this->assertSame([5, 7], $this->getIds($productList->getProducts([2], 2)));
    }

    /**
     * Without products bought together, no products are loaded.
     *
     * @return void
     */
    public function testNoProducts(): void
    {
        $this->assertSame([], $this->createProductList([], [$this->createProduct(1, true)])->getProducts([2], 2));
    }

    /**
     * Returns the IDs of products.
     *
     * @param Product[] $products
     *
     * @return int[]
     */
    private function getIds(array $products): array
    {
        $variables = new Variables();

        return array_map(static fn (Product $product): int => $variables->intValue($product->getId()), $products);
    }

    /**
     * Creates a product.
     *
     * @param int $productId
     * @param bool $isSalable
     *
     * @return Product
     */
    private function createProduct(int $productId, bool $isSalable): Product
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn((string)$productId);
        $product->method('isSalable')->willReturn($isSalable);

        return $product;
    }

    /**
     * Creates the list with the IDs of the products bought together and the products of the catalog.
     *
     * @param int[] $boughtProductIds
     * @param Product[] $products
     *
     * @return ProductList
     */
    private function createProductList(array $boughtProductIds, array $products): ProductList
    {
        $boughtResource = $this->createStub(Bought::class);
        $boughtResource->method('getBoughtProductIds')->willReturn($boughtProductIds);

        $collection = $this->createStub(Collection::class);
        $collection->method('getItems')->willReturn($products);

        $collectionFactory = $this->createStub(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        return new ProductList(
            $boughtResource,
            $collectionFactory,
            $this->createStub(Visibility::class),
            $this->createStub(Config::class),
            $this->createStub(Stores::class),
            new Variables()
        );
    }
}

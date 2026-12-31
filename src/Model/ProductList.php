<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductBought\Model\ResourceModel\Bought;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Model\Config;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;

/**
 * Loads the products that were bought together with other products and can be bought in the current store.
 */
class ProductList
{
    /** Products per shown product that are loaded, because some may be sold out or disabled. */
    private const RESERVE = 3;

    /**
     * @param Bought $boughtResource
     * @param CollectionFactory $collectionFactory
     * @param Visibility $visibility
     * @param Config $catalogConfig
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(
        protected Bought $boughtResource,
        protected CollectionFactory $collectionFactory,
        protected Visibility $visibility,
        protected Config $catalogConfig,
        protected Stores $storeHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the products, the most frequently bought ones first.
     *
     * @param int[] $productIds
     * @param int $count
     *
     * @return Product[]
     */
    public function getProducts(array $productIds, int $count): array
    {
        $boughtProductIds = $this->boughtResource->getBoughtProductIds(
            $this->storeHelper->getStoreId(),
            $productIds,
            $count * self::RESERVE
        );

        if ($boughtProductIds === []) {
            return [];
        }

        $collection = $this->collectionFactory->create();

        $collection->addIdFilter($boughtProductIds);
        $collection->addStoreFilter();
        $collection->setVisibility($this->visibility->getVisibleInCatalogIds());
        $collection->addAttributeToSelect($this->catalogConfig->getProductAttributes());
        $collection->addMinimalPrice();
        $collection->addFinalPrice();
        $collection->addTaxPercents();
        $collection->addUrlRewrite();

        $products = [];

        foreach ($collection->getItems() as $product) {
            if ($product instanceof Product && $product->isSalable()) {
                $products[ $this->variables->intValue($product->getId()) ] = $product;
            }
        }

        // the collection has no order, so the products are sorted like their IDs
        $sortedProducts = [];

        foreach ($boughtProductIds as $productId) {
            if (array_key_exists($productId, $products)) {
                $sortedProducts[] = $products[ $productId ];
            }
        }

        return array_slice($sortedProducts, 0, $count);
    }
}

<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Block;

use Infrangible\CatalogProductBought\Helper\Data;
use Infrangible\CatalogProductBought\Model\ResourceModel\Bought;
use Infrangible\CatalogProductListBlock\Block\Products as ProductListBlock;
use Infrangible\CatalogProductListBlock\Model\ProductLoader;
use Infrangible\CatalogProductListBlock\Model\ProductRenderer;
use Infrangible\Core\Helper\Stores;
use Magento\Framework\View\Element\Template;

/**
 * List of the products that were bought together with other products.
 */
abstract class Products extends ProductListBlock
{
    /**
     * @param Template\Context $context
     * @param ProductLoader $productLoader
     * @param ProductRenderer $productRenderer
     * @param Data $boughtHelper
     * @param Bought $boughtResource
     * @param Stores $storeHelper
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        ProductLoader $productLoader,
        ProductRenderer $productRenderer,
        protected Data $boughtHelper,
        protected Bought $boughtResource,
        protected Stores $storeHelper,
        array $data = []
    ) {
        parent::__construct($context, $productLoader, $productRenderer, $data);
    }

    /**
     * Returns the group of the settings of the list.
     *
     * @return string
     */
    abstract protected function getSettingsGroup(): string;

    /**
     * Returns the IDs of the products whose buyers are considered.
     *
     * @return int[]
     */
    abstract protected function getSourceProductIds(): array;

    /**
     * Returns the number of products of the settings, or 0 if the list is disabled.
     *
     * @return int
     */
    protected function getProductCount(): int
    {
        return $this->boughtHelper->isShown($this->getSettingsGroup()) ?
            $this->boughtHelper->getProductCount($this->getSettingsGroup()) : 0;
    }

    /**
     * Returns the IDs of the products, the most frequently bought ones first.
     *
     * @param int $limit
     *
     * @return int[]
     */
    protected function getProductIds(int $limit): array
    {
        return $this->boughtResource->getBoughtProductIds(
            $this->storeHelper->getStoreId(),
            $this->getSourceProductIds(),
            $limit
        );
    }
}

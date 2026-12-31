<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Block;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductBought\Helper\Data;
use Infrangible\CatalogProductBought\Model\ResourceModel\Bought;
use Infrangible\CatalogProductListBlock\Model\ProductLoader;
use Infrangible\CatalogProductListBlock\Model\ProductRenderer;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Model\Product;
use Magento\Framework\View\Element\Template;

/**
 * Products that were bought together with the product of the page.
 */
class ProductPage extends Products
{
    /**
     * @param Template\Context $context
     * @param ProductLoader $productLoader
     * @param ProductRenderer $productRenderer
     * @param Data $boughtHelper
     * @param Bought $boughtResource
     * @param Stores $storeHelper
     * @param Variables $variables
     * @param Registry $registryHelper
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        ProductLoader $productLoader,
        ProductRenderer $productRenderer,
        Data $boughtHelper,
        Bought $boughtResource,
        Stores $storeHelper,
        protected Variables $variables,
        protected Registry $registryHelper,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $productLoader,
            $productRenderer,
            $boughtHelper,
            $boughtResource,
            $storeHelper,
            $data
        );
    }

    /**
     * Returns the group of the settings of the list.
     *
     * @return string
     */
    protected function getSettingsGroup(): string
    {
        return 'product_page';
    }

    /**
     * Returns the ID of the product of the page.
     *
     * @return int[]
     */
    protected function getSourceProductIds(): array
    {
        $product = $this->registryHelper->registry('current_product');

        return $product instanceof Product ? [$this->variables->intValue($product->getId())] : [];
    }

    /**
     * Returns the heading of the list.
     *
     * @return string
     */
    public function getTitle(): string
    {
        return __('Customers who bought this product also bought')->render();
    }
}

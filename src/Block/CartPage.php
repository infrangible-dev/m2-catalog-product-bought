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
use Infrangible\Core\Helper\Stores;
use Magento\Checkout\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Template;
use Magento\Quote\Model\Quote\Item;

/**
 * Products that were bought together with the products in the cart.
 */
class CartPage extends Products
{
    /**
     * @param Template\Context $context
     * @param ProductLoader $productLoader
     * @param ProductRenderer $productRenderer
     * @param Data $boughtHelper
     * @param Bought $boughtResource
     * @param Stores $storeHelper
     * @param Variables $variables
     * @param Session $checkoutSession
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
        protected Session $checkoutSession,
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
        return 'cart';
    }

    /**
     * Returns the IDs of the products in the cart.
     *
     * @return int[]
     */
    protected function getSourceProductIds(): array
    {
        try {
            $items = $this->checkoutSession->getQuote()->getAllVisibleItems();
        } catch (LocalizedException) {
            return [];
        }

        $productIds = array_map(
            fn (Item $item): int => $this->variables->intValue($item->getData('product_id')),
            array_values($items)
        );

        return array_values(array_unique($productIds));
    }

    /**
     * Returns the heading of the list.
     *
     * @return string
     */
    public function getTitle(): string
    {
        return __('Customers who bought these products also bought')->render();
    }
}

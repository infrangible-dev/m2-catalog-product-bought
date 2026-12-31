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
use Infrangible\CatalogProductBought\Model\ProductList;
use Magento\Catalog\Block\Product\ImageFactory;
use Magento\Catalog\Block\Product\ReviewRendererInterface;
use Magento\Checkout\Helper\Cart;
use Magento\Checkout\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\Template;
use Magento\Quote\Model\Quote\Item;

/**
 * Products that were bought together with the products in the cart.
 */
class CartPage extends Products
{
    /**
     * @param Template\Context $context
     * @param Data $boughtHelper
     * @param ProductList $productList
     * @param ImageFactory $imageFactory
     * @param ReviewRendererInterface $reviewRenderer
     * @param Cart $cartHelper
     * @param Variables $variables
     * @param Session $checkoutSession
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        Data $boughtHelper,
        ProductList $productList,
        ImageFactory $imageFactory,
        ReviewRendererInterface $reviewRenderer,
        Cart $cartHelper,
        Variables $variables,
        protected Session $checkoutSession,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $boughtHelper,
            $productList,
            $imageFactory,
            $reviewRenderer,
            $cartHelper,
            $variables,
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
     * @return Phrase
     */
    public function getTitle(): Phrase
    {
        return __('Customers who bought these products also bought');
    }
}

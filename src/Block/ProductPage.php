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
use Infrangible\Core\Helper\Registry;
use Magento\Catalog\Block\Product\ImageFactory;
use Magento\Catalog\Block\Product\ReviewRendererInterface;
use Magento\Catalog\Model\Product;
use Magento\Checkout\Helper\Cart;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\Template;

/**
 * Products that were bought together with the product of the page.
 */
class ProductPage extends Products
{
    /**
     * @param Template\Context $context
     * @param Data $boughtHelper
     * @param ProductList $productList
     * @param ImageFactory $imageFactory
     * @param ReviewRendererInterface $reviewRenderer
     * @param Cart $cartHelper
     * @param Variables $variables
     * @param Registry $registryHelper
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
        protected Registry $registryHelper,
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
     * @return Phrase
     */
    public function getTitle(): Phrase
    {
        return __('Customers who bought this product also bought');
    }
}

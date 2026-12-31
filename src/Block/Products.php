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
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Checkout\Helper\Cart;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Framework\Pricing\Render;
use Magento\Framework\View\Element\Template;

/**
 * List of the products that were bought together with other products.
 */
abstract class Products extends Template implements IdentityInterface
{
    /** @var Product[]|null */
    private ?array $products = null;

    /**
     * @param Template\Context $context
     * @param Data $boughtHelper
     * @param ProductList $productList
     * @param ImageFactory $imageFactory
     * @param ReviewRendererInterface $reviewRenderer
     * @param Cart $cartHelper
     * @param Variables $variables
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        protected Data $boughtHelper,
        protected ProductList $productList,
        protected ImageFactory $imageFactory,
        protected ReviewRendererInterface $reviewRenderer,
        protected Cart $cartHelper,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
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
     * Returns the heading of the list.
     *
     * @return Phrase
     */
    abstract public function getTitle(): Phrase;

    /**
     * Returns the products of the list.
     *
     * @return Product[]
     */
    public function getProducts(): array
    {
        $this->products ??= $this->loadProducts();

        return $this->products;
    }

    /**
     * Loads the products, if the list is enabled.
     *
     * @return Product[]
     */
    private function loadProducts(): array
    {
        if (! $this->boughtHelper->isShown($this->getSettingsGroup())) {
            return [];
        }

        return $this->productList->getProducts(
            $this->getSourceProductIds(),
            $this->boughtHelper->getProductCount($this->getSettingsGroup())
        );
    }

    /**
     * Returns the cache tags of the products, so that cached pages are renewed when one of them changes.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        $identities = array_map(
            static fn (Product $product): array => $product->getIdentities(),
            $this->getProducts()
        );

        return array_values(array_unique(array_merge(...$identities)));
    }

    /**
     * Returns the image of a product.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getImageHtml(Product $product): string
    {
        return $this->imageFactory->create($product, 'upsell_products_list', [])->toHtml();
    }

    /**
     * Returns the rating of a product, or an empty string without reviews.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getReviewsHtml(Product $product): string
    {
        return $this->variables->stringValueOrDefault(
            $this->reviewRenderer->getReviewsSummaryHtml($product, ReviewRendererInterface::SHORT_VIEW)
        );
    }

    /**
     * Returns the price of a product, or an empty string if the page has no renderer for prices.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getPriceHtml(Product $product): string
    {
        try {
            $renderer = $this->getLayout()->getBlock('product.price.render.default');
        } catch (LocalizedException) {
            return '';
        }

        if (! $renderer instanceof Render) {
            return '';
        }

        return $renderer->render(
            FinalPrice::PRICE_CODE,
            $product,
            [
                'include_container'     => true,
                'display_minimal_price' => true,
                'zone'                  => Render::ZONE_ITEM_LIST,
                'list_category_page'    => false
            ]
        );
    }

    /**
     * Tells whether a product can be added to the cart without selecting options.
     *
     * @param Product $product
     *
     * @return bool
     */
    public function isDirectlyAddable(Product $product): bool
    {
        return $product->getTypeInstance()->isPossibleBuyFromList($product);
    }

    /**
     * Returns the URL that adds a product to the cart.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getAddToCartUrl(Product $product): string
    {
        return $this->cartHelper->getAddUrl($product);
    }

    /**
     * Renders nothing without products.
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->getProducts() === [] ? '' : parent::_toHtml();
    }
}

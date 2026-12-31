<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductBought\Test\Unit\Helper;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductBought\Helper\Data;
use Infrangible\Core\Helper\Stores;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests reading the settings.
 */
class DataTest extends TestCase
{
    /**
     * Invalid numbers are replaced with the defaults.
     *
     * @param string|null $value
     * @param int $days
     * @param int $minimumOrders
     * @param int $productCount
     *
     * @dataProvider getNumbers
     * @return void
     */
    #[DataProvider('getNumbers')]
    public function testNumbers(?string $value, int $days, int $minimumOrders, int $productCount): void
    {
        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStoreConfig')->willReturn($value);

        $helper = new Data($storeHelper, new Variables());

        $this->assertSame($days, $helper->getDays(1));
        $this->assertSame($minimumOrders, $helper->getMinimumOrders(1));
        $this->assertSame($productCount, $helper->getProductCount('cart'));
    }

    /**
     * Returns the values of the settings with the expected numbers.
     *
     * @return array<string, array{string|null, int, int, int}>
     */
    public static function getNumbers(): array
    {
        return [
            'number'   => ['7', 7, 7, 7],
            'spaces'   => [' 7 ', 7, 7, 7],
            'zero'     => ['0', 365, 2, 4],
            'negative' => ['-7', 365, 2, 4],
            'text'     => ['seven', 365, 2, 4],
            'missing'  => [null, 365, 2, 4]
        ];
    }

    /**
     * The products are only shown if the module and the area are enabled.
     *
     * @param bool $isEnabled
     * @param bool $isAreaEnabled
     * @param bool $expected
     *
     * @dataProvider getFlags
     * @return void
     */
    #[DataProvider('getFlags')]
    public function testIsShown(bool $isEnabled, bool $isAreaEnabled, bool $expected): void
    {
        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStoreConfigFlag')->willReturnCallback(
            static fn (string $path): bool => match ($path) {
                'infrangible_catalogproductbought/general/enabled' => $isEnabled,
                'infrangible_catalogproductbought/cart/enabled' => $isAreaEnabled,
                default => false
            }
        );

        $this->assertSame($expected, (new Data($storeHelper, new Variables()))->isShown('cart'));
    }

    /**
     * Returns the flags of the module and the area with the expected result.
     *
     * @return array<string, array{bool, bool, bool}>
     */
    public static function getFlags(): array
    {
        return [
            'both'        => [true, true, true],
            'only module' => [true, false, false],
            'only area'   => [false, true, false],
            'none'        => [false, false, false]
        ];
    }
}

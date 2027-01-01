# Infrangible Catalog Product Bought

Shows the products that other customers bought together with a product: on the product page and, if wanted, in the cart.
The products come from the orders of the shop, so nobody has to maintain them.

## How it works

- **Every night**, the module counts for each store view how many orders contain two products together and stores the
  most frequent pairs. The orders are read without locking them, so customers can place orders in the meantime.
- **Order of the products:** the ones bought together most often come first. In the cart, the numbers of all products in
  the cart are added up; products that are already in the cart are left out.
- **Which orders count:** the ones of the set number of days with 2 to 50 items. Canceled orders and orders that wait
  for their payment do not count.
- **Which products are shown:** only products that are enabled, visible in the catalog and can be bought.
- **Configurable products and bundles** count as the product that was added to the cart, not as their variants. Grouped
  products count as the single products in the order.
- **No personal data** is stored, only the IDs of products and the number of orders.

## Configuration

Stores > Configuration > Infrangible Solutions > Customers Also Bought, per store view. The module is disabled by
default.

| Setting                             | Default |
|-------------------------------------|---------|
| General > Enabled                   | No      |
| General > Orders of the Last (Days) | 365     |
| General > Minimum Number of Orders  | 2       |
| Product Page > Enabled              | Yes     |
| Product Page > Number of Products   | 4       |
| Cart > Enabled                      | No      |
| Cart > Number of Products           | 4       |

With a higher minimum number of orders, coincidences disappear, but fewer products have a list.

## Running

The cron job `task_catalog_product_bought` runs every night at 2:45 in the time zone of the default configuration. The
time can be changed under Stores > Configuration > Tasks > Customers Also Bought. Infrangible Solutions > Tasks > Runs
lists every run with its log.

To collect the products right away:

```bash
bin/magento task:catalog_product_bought --console
```

With `--test`, the products are only counted. `--store_code=<code>` limits a run to one store view.

Product pages in the full page cache show the new products as soon as Magento renews the page.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

The list on the storefront is made for Luma and themes based on it.

For the Hyvä theme:
[Infrangible Catalog Product List Block Hyvä](https://www.infrangible.dev/modules/catalog-product-list-block-hyva).

## Installation

```bash
composer require infrangible/m2-catalog-product-bought
bin/magento module:enable Infrangible_CatalogProductBought
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Catalog Product Bought is licensed under the MIT License - see the LICENSE file for details.

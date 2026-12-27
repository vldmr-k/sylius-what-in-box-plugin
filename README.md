<h1 align="center">What In Box Plugin</h1>

<p align="center">Shows customers what is inside the box of a product: a photo, a title and a quantity per item.</p>

Version 2.x runs on Sylius 2.3 and PHP 8.3. Sylius 1 shops stay on the `1.x` branch.

## Install

1. Require the plugin:

    ```bash
    composer require vldmr-k/sylius-what-in-box-plugin
    ```

2. Register the bundle in `config/bundles.php`:

    ```php
    Vldmrk\SyliusWhatInBoxPlugin\VldmrkSyliusWhatInBoxPlugin::class => ['all' => true],
    ```

3. Import the config (resources, admin grid, Twig hooks), e.g. in `config/packages/_sylius.yaml`:

    ```yaml
    imports:
        - { resource: "@VldmrkSyliusWhatInBoxPlugin/Resources/config/config.yml" }
    ```

4. Import the admin routes, e.g. in `config/routes/sylius_admin.yaml`:

    ```yaml
    vldmrk_what_in_box_admin:
        resource: "@VldmrkSyliusWhatInBoxPlugin/Resources/config/admin_routing.yml"
        prefix: '/%sylius_admin.path_name%'
    ```

5. Run the migrations. The plugin registers its own (`Vldmrk\SyliusWhatInBoxPlugin\Migrations`, after the Sylius ones):

    ```bash
    bin/console doctrine:migrations:migrate
    ```

    Tables: `vldmrk_product_what_in_box` (item: `code` unique, 128 characters, `enabled`, `quantity`, `position`
    within the product, `product_id`), `vldmrk_product_what_in_box_translation` (`title`, `description` per locale),
    `vldmrk_product_what_in_box_image` (`path` of the item's image).

## Admin

The product edit and show pages get a "What in the box" button that opens the list of the product's items
(`/admin/products/{productId}/what-in-box/`): photo, title, code, quantity, enabled, position. Items are created and
edited there; the image is uploaded the standard Sylius way (`sylius.uploader.image`), positions are saved from the
list with the Sylius "Save positions" button.

Routes: `vldmrk_admin_what_in_box_index`, `_create`, `_update`, `_delete`, `_update_positions`. The CRUD pages are the
Sylius ones; the plugin's parts are hooked under the hook prefix `vldmrk_admin.what_in_box`
(`Resources/config/twig_hooks/admin.yml`).

## Shop

The product page shows the block as the Twig hook `what_in_box` of `sylius_shop.product.show.content`
(priority 75: after the product info, before the associations). It is the Twig component
`vldmrk_what_in_box:product:what_in_box` (`product` prop) rendering
`@VldmrkSyliusWhatInBoxPlugin/shop/product/what_in_box.html.twig` with the product's enabled items in the current
locale, by position. A product without items renders nothing.

To move, replace or hide the block, configure the hook in your app:

```yaml
sylius_twig_hooks:
    hooks:
        'sylius_shop.product.show.content':
            what_in_box:
                enabled: false
```

Your own templates or components get the same items from the repository (`vldmrk.repository.what_in_box`,
`Vldmrk\SyliusWhatInBoxPlugin\Repository\WhatInBoxRepositoryInterface`):

```php
$items = $whatInBoxRepository->findEnabledByProduct($product, $localeCode);
```

One query: the enabled items of the product with their translation in that locale and their image, ordered by
position. Items without a translation in that locale are left out.

## Images

Every place that shows an item's image (admin list, admin form, shop block) renders one template:
`@VldmrkSyliusWhatInBoxPlugin/what_in_box/image.html.twig`. By default it resizes `what_in_box.image.path` with
LiipImagine. To serve the images from elsewhere (a CDN, images resized by another system), override it in
`templates/bundles/VldmrkSyliusWhatInBoxPlugin/what_in_box/image.html.twig`. Variables:

- `what_in_box`: the item; its image path is `what_in_box.image.path`
- `filter`: the LiipImagine filter the place asks for (`sylius_admin_product_thumbnail` in the admin,
  `sylius_shop_product_thumbnail` in the shop), to tell a small image from a big one
- `class`: CSS classes of the `<img>`

## Upgrade from 1.x

- Sylius 2.3 and PHP 8.3 are required; `Sylius\Component\Resource\*` became `Sylius\Resource\*`.
- The item code takes 128 characters (was 64) and the quantity is a non-null integer, 1 by default.
  The plugin's migration creates the tables, or, when a 1.x shop already has them, widens the code and sets the default.
- Admin routes moved to `admin_routing.yml` only (`vldmrk_admin_what_in_box_*`; the delete route is
  `DELETE /products/{productId}/what-in-box/{id}`, positions are saved with `PUT .../what-in-box/positions`).
  The admin product menu listener is replaced by the button on the product pages.
- The shop block is a Twig hook instead of the `sylius.shop.product.show.content` UI event, and it renders the items
  itself: the `/_partial/what-in-box/by-product/{productId}` route and `shop_routing.yml` are gone.
- Templates moved: `admin/what_in_box/...`, `shop/product/what_in_box.html.twig`, `what_in_box/image.html.twig`.

## Development

The tests run on the Sylius test application (`sylius/test-application`) against a MySQL/MariaDB database
(`tests/TestApplication/.env`); they drop and rebuild its schema with the migrations, so use a throwaway one:

```bash
docker run -d --name what_in_box_test_db -e MARIADB_ROOT_PASSWORD=root -p 127.0.0.1:33099:3306 mariadb:10.11
composer install
APP_ENV=test vendor/bin/console doctrine:database:create
vendor/bin/phpunit
vendor/bin/phpstan analyse
```

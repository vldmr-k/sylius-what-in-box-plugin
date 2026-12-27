<?php

declare(strict_types=1);

namespace Tests\Vldmrk\SyliusWhatInBoxPlugin\Functional;

use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Locale\Context\ImmutableLocaleContext;
use Sylius\TwigHooks\Hookable\HookableComponent;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Vldmrk\SyliusWhatInBoxPlugin\WhatInBoxTestCase;
use Vldmrk\SyliusWhatInBoxPlugin\Twig\Component\ProductWhatInBoxComponent;

final class ShopWhatInBoxTest extends WhatInBoxTestCase
{
    public function testTheBlockIsHookedIntoTheProductPage(): void
    {
        $hookables = static::getContainer()->get('sylius_twig_hooks.registry.hookables')->getEnabledFor('sylius_shop.product.show.content');
        $whatInBox = array_values(array_filter($hookables, static fn ($hookable): bool => 'what_in_box' === $hookable->name));

        self::assertCount(1, $whatInBox);
        self::assertInstanceOf(HookableComponent::class, $whatInBox[0]);
        self::assertSame('vldmrk_what_in_box:product:what_in_box', $whatInBox[0]->component);
        self::assertSame(['product' => '@=_context.product'], $whatInBox[0]->props);
    }

    public function testTheEnabledItemsInTheCurrentLocaleByPosition(): void
    {
        $product = $this->createProduct('P');
        $this->createItem($product, 'P/cable', 0, ['en_US' => 'Cable', 'uk_UA' => 'Кабель'], quantity: 2);
        $this->createItem($product, 'P/case', 1, ['en_US' => 'Case', 'uk_UA' => 'Чохол'], enabled: false);
        $this->createItem($product, 'P/charger', 2, ['en_US' => 'Charger', 'uk_UA' => 'Зарядка'], imagePath: 'ab/cd/charger.jpg');
        $this->entityManager->clear();

        $block = new Crawler($this->render($this->entityManager->find($product::class, $product->getId()), 'uk_UA'));

        $items = $block->filter('.col');
        self::assertCount(2, $items);
        self::assertStringContainsString('Кабель', $items->eq(0)->text());
        self::assertStringContainsString('× 2', $items->eq(0)->text());
        self::assertStringContainsString('Зарядка', $items->eq(1)->text());
        self::assertStringContainsString('sylius_shop_product_thumbnail/ab/cd/charger.jpg', $items->eq(1)->filter('img')->attr('src'));
    }

    public function testAProductWithoutItemsRendersNothing(): void
    {
        self::assertSame('', trim($this->render($this->createProduct('P'), 'en_US')));
    }

    private function render(ProductInterface $product, string $locale): string
    {
        $component = new ProductWhatInBoxComponent(static::getContainer()->get('vldmrk.repository.what_in_box'), new ImmutableLocaleContext($locale));
        $component->product = $product;

        return static::getContainer()->get('twig')->render('@VldmrkSyliusWhatInBoxPlugin/shop/product/what_in_box.html.twig', ['items' => $component->getItems()]);
    }
}

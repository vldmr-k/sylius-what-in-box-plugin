<?php

declare(strict_types=1);

namespace Tests\Vldmrk\SyliusWhatInBoxPlugin\Integration;

use Doctrine\ORM\PersistentCollection;
use Tests\Vldmrk\SyliusWhatInBoxPlugin\WhatInBoxTestCase;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxInterface;
use Vldmrk\SyliusWhatInBoxPlugin\Repository\WhatInBoxRepositoryInterface;

final class WhatInBoxRepositoryTest extends WhatInBoxTestCase
{
    public function testTheEnabledItemsOfTheProductInTheLocaleByPosition(): void
    {
        $product = $this->createProduct('P');
        $other = $this->createProduct('OTHER');
        $this->createItem($product, 'P/charger', 2, ['en_US' => 'Charger', 'uk_UA' => 'Зарядка'], imagePath: 'P/charger.jpg');
        $this->createItem($product, 'P/cable', 0, ['en_US' => 'Cable', 'uk_UA' => 'Кабель']);
        $this->createItem($product, 'P/case', 1, ['en_US' => 'Case', 'uk_UA' => 'Чохол'], enabled: false);
        $this->createItem($product, 'P/manual', 3, ['en_US' => 'Manual']);
        $this->createItem($other, 'OTHER/cable', 0, ['en_US' => 'Other cable', 'uk_UA' => 'Інший кабель']);
        $this->entityManager->clear();

        $items = $this->repository()->findEnabledByProduct($this->entityManager->find($product::class, $product->getId()), 'uk_UA');

        self::assertSame(['P/cable', 'P/charger'], array_map(static fn (WhatInBoxInterface $item): ?string => $item->getCode(), $items));
        self::assertSame(['Кабель', 'Зарядка'], array_map(static fn (WhatInBoxInterface $item): ?string => $item->getTitle(), $items));
    }

    public function testTheTranslationsAndTheImageComeInTheSameQuery(): void
    {
        $product = $this->createProduct('P');
        $this->createItem($product, 'P/charger', 0, ['en_US' => 'Charger', 'uk_UA' => 'Зарядка'], imagePath: 'P/charger.jpg');
        $this->createItem($product, 'P/cable', 1, ['en_US' => 'Cable', 'uk_UA' => 'Кабель']);
        $this->entityManager->clear();

        $product = $this->entityManager->find($product::class, $product->getId());
        $queries = static::getContainer()->get('doctrine.debug_data_holder');
        $queries->reset();

        [$charger, $cable] = $this->repository()->findEnabledByProduct($product, 'en_US');
        self::assertSame('P/charger.jpg', $charger->getImage()?->getPath());
        self::assertNull($cable->getImage());
        self::assertSame('Charger', $charger->getTranslation('en_US')->getTitle());

        self::assertCount(1, $queries->getData()['default']);

        foreach ([$charger, $cable] as $item) {
            $translations = $item->getTranslations();
            self::assertInstanceOf(PersistentCollection::class, $translations);
            self::assertTrue($translations->isInitialized());
            self::assertSame(['en_US'], $translations->getKeys());
        }
    }

    public function testAProductWithoutItems(): void
    {
        $product = $this->createProduct('P');

        self::assertSame([], $this->repository()->findEnabledByProduct($product, 'en_US'));
    }

    private function repository(): WhatInBoxRepositoryInterface
    {
        return static::getContainer()->get('vldmrk.repository.what_in_box');
    }
}

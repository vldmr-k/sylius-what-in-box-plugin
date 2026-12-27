<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Model\ResourceInterface;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxInterface;

/**
 * @extends RepositoryInterface<ResourceInterface>
 */
interface WhatInBoxRepositoryInterface extends RepositoryInterface
{
    public function findOneByIdAndProductId(mixed $id, mixed $productId): ?WhatInBoxInterface;

    /**
     * The admin list of a product's items: their translation in the given locale and their image are fetched with them.
     */
    public function createListQueryBuilder(string $locale, mixed $productId): QueryBuilder;

    /**
     * The enabled items of a product with their translation in the given locale and their image, by position,
     * in one query. Items without a translation in that locale are left out; the items read that translation
     * (getTitle(), getDescription()) as their current one.
     *
     * @return list<WhatInBoxInterface>
     */
    public function findEnabledByProduct(ProductInterface $product, string $locale): array;
}

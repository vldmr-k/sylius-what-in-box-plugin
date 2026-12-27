<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;
use Sylius\Component\Core\Model\ProductInterface;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxInterface;

class WhatInBoxRepository extends EntityRepository implements WhatInBoxRepositoryInterface
{
    public function findOneByIdAndProductId(mixed $id, mixed $productId): ?WhatInBoxInterface
    {
        /** @var WhatInBoxInterface|null $whatInBox */
        $whatInBox = $this->createQueryBuilder('o')
            ->andWhere('o.id = :id')
            ->andWhere('o.product = :productId')
            ->setParameter('id', $id)
            ->setParameter('productId', $productId)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        return $whatInBox;
    }

    public function createListQueryBuilder(string $locale, mixed $productId): QueryBuilder
    {
        // The image is the inverse side of a one-to-one: unless it is fetched here, Doctrine loads it row by row.
        return $this->createQueryBuilder('o')
            ->addSelect('translation', 'image')
            ->leftJoin('o.translations', 'translation', 'WITH', 'translation.locale = :locale')
            ->leftJoin('o.image', 'image')
            ->andWhere('o.product = :productId')
            ->setParameter('locale', $locale)
            ->setParameter('productId', $productId)
        ;
    }

    public function findEnabledByProduct(ProductInterface $product, string $locale): array
    {
        /** @var list<WhatInBoxInterface> $items */
        $items = $this->createQueryBuilder('o')
            ->addSelect('translation', 'image')
            ->innerJoin('o.translations', 'translation', 'WITH', 'translation.locale = :locale')
            ->leftJoin('o.image', 'image')
            ->andWhere('o.product = :product')
            ->andWhere('o.enabled = true')
            ->orderBy('o.position', 'ASC')
            ->addOrderBy('o.id', 'ASC')
            ->setParameter('product', $product)
            ->setParameter('locale', $locale)
            ->getQuery()
            ->getResult()
        ;

        // Only the translation of that locale is loaded: getTitle() reads it whatever the locale context says.
        foreach ($items as $item) {
            $item->setCurrentLocale($locale);
            $item->setFallbackLocale($locale);
        }

        return $items;
    }
}

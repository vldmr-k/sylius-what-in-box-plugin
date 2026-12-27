<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Twig\Component;

use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxInterface;
use Vldmrk\SyliusWhatInBoxPlugin\Repository\WhatInBoxRepositoryInterface;

/**
 * The "What's in the box" block of the shop product page: the product's enabled items in the current locale, by position.
 */
final class ProductWhatInBoxComponent
{
    public ?ProductInterface $product = null;

    public function __construct(
        private readonly WhatInBoxRepositoryInterface $whatInBoxRepository,
        private readonly LocaleContextInterface $localeContext,
    ) {
    }

    /**
     * @return list<WhatInBoxInterface>
     */
    #[ExposeInTemplate('items')]
    public function getItems(): array
    {
        if (null === $this->product?->getId()) {
            return [];
        }

        return $this->whatInBoxRepository->findEnabledByProduct($this->product, $this->localeContext->getLocaleCode());
    }
}

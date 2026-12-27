<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Entity;

use Sylius\Component\Core\Model\ImageAwareInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Resource\Model\CodeAwareInterface;
use Sylius\Resource\Model\ResourceInterface;
use Sylius\Resource\Model\TimestampableInterface;
use Sylius\Resource\Model\ToggleableInterface;
use Sylius\Resource\Model\TranslatableInterface;

interface WhatInBoxInterface extends
    ResourceInterface,
    CodeAwareInterface,
    ToggleableInterface,
    TranslatableInterface,
    TimestampableInterface,
    ImageAwareInterface
{
    public function getProduct(): ?ProductInterface;

    public function setProduct(?ProductInterface $product): void;

    public function getPosition(): ?int;

    public function setPosition(?int $position): void;

    public function getQuantity(): int;

    public function setQuantity(int $quantity): void;

    public function getTitle(): ?string;

    public function setTitle(?string $title): void;

    public function getDescription(): ?string;

    public function setDescription(?string $description): void;

    public function getTranslation(?string $locale = null): WhatInBoxTranslationInterface;
}

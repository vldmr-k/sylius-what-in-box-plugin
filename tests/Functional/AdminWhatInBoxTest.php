<?php

declare(strict_types=1);

namespace Tests\Vldmrk\SyliusWhatInBoxPlugin\Functional;

use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\DomCrawler\Field\FileFormField;
use Symfony\Component\HttpFoundation\Response;
use Tests\Vldmrk\SyliusWhatInBoxPlugin\WhatInBoxTestCase;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxInterface;

final class AdminWhatInBoxTest extends WhatInBoxTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->logInAdmin();
    }

    public function testTheListShowsTheItemsOfTheProductWithPhotoTitleQuantityAndPosition(): void
    {
        $product = $this->createProduct('P');
        $this->createItem($product, 'P/cable', 0, ['en_US' => 'Cable', 'uk_UA' => 'Кабель'], enabled: false);
        $this->createItem($product, 'P/charger', 1, ['en_US' => 'Charger', 'uk_UA' => 'Зарядка'], quantity: 2, imagePath: 'ab/cd/charger.jpg');
        $this->createItem($this->createProduct('OTHER'), 'OTHER/manual', 0, ['en_US' => 'Other manual']);

        $crawler = $this->client->request('GET', sprintf('/admin/products/%d/what-in-box/', $product->getId()));

        self::assertResponseIsSuccessful();
        $rows = $crawler->filter('table tbody tr');
        self::assertCount(2, $rows);
        // By position, the disabled item too.
        self::assertStringContainsString('Cable', $rows->eq(0)->text());
        self::assertStringContainsString('Charger', $rows->eq(1)->text());
        self::assertStringNotContainsString('Other manual', $crawler->filter('table')->text());

        $charger = $rows->eq(1);
        self::assertStringContainsString('P/charger', $charger->text());
        self::assertMatchesRegularExpression('/\b2\b/', $charger->text());
        self::assertStringContainsString('sylius_admin_product_thumbnail/ab/cd/charger.jpg', $charger->filter('img')->attr('src'));
        self::assertSame('1', $charger->filter('input.vldmrk-what-in-box-position')->attr('value'));

        self::assertSelectorExists(sprintf('a[href="/admin/products/%d/what-in-box/new"]', $product->getId()));
    }

    public function testTheProductPageLinksToTheItems(): void
    {
        $product = $this->createProduct('P');

        $this->client->request('GET', sprintf('/admin/products/%d/edit', $product->getId()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists(sprintf('a[href="/admin/products/%d/what-in-box/"]', $product->getId()));
    }

    public function testAnItemIsCreatedForTheProductWithItsImage(): void
    {
        $product = $this->createProduct('P');

        $crawler = $this->client->request('GET', sprintf('/admin/products/%d/what-in-box/new', $product->getId()));
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="vldmrk_what_in_box"]')->form();
        $form['vldmrk_what_in_box[code]'] = 'P/charger';
        $form['vldmrk_what_in_box[quantity]'] = '3';
        $enabled = $form->get('vldmrk_what_in_box[enabled]');
        self::assertInstanceOf(ChoiceFormField::class, $enabled);
        $enabled->tick();
        $form['vldmrk_what_in_box[translations][en_US][title]'] = 'Charger';
        $form['vldmrk_what_in_box[translations][uk_UA][title]'] = 'Зарядка';
        $file = $form->get('vldmrk_what_in_box[image][file]');
        self::assertInstanceOf(FileFormField::class, $file);
        $file->upload($this->pngFile());
        $this->client->submit($form);

        self::assertResponseRedirects(sprintf('/admin/products/%d/what-in-box/', $product->getId()));

        $item = $this->findItem('P/charger');
        self::assertSame($product->getId(), $item->getProduct()?->getId());
        self::assertSame(3, $item->getQuantity());
        self::assertTrue($item->isEnabled());
        self::assertSame('Зарядка', $item->getTranslation('uk_UA')->getTitle());
        $path = $item->getImage()?->getPath();
        self::assertNotNull($path);
        self::assertFileExists(static::getContainer()->getParameter('sylius_core.images_dir') . '/' . $path);
    }

    public function testAnItemWithoutTitleIsNotCreated(): void
    {
        $product = $this->createProduct('P');

        $crawler = $this->client->request('GET', sprintf('/admin/products/%d/what-in-box/new', $product->getId()));
        $form = $crawler->filter('form[name="vldmrk_what_in_box"]')->form();
        $form['vldmrk_what_in_box[code]'] = 'P/charger';
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertNull($this->entityManager->getRepository(WhatInBoxInterface::class)->findOneBy(['code' => 'P/charger']));
    }

    public function testAnItemIsUpdatedWithoutLosingItsImage(): void
    {
        $product = $this->createProduct('P');
        $item = $this->createItem($product, 'P/charger', 0, ['en_US' => 'Charger', 'uk_UA' => 'Зарядка'], imagePath: 'ab/cd/charger.jpg');

        $crawler = $this->client->request('GET', sprintf('/admin/products/%d/what-in-box/%d/edit', $product->getId(), $item->getId()));
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('ab/cd/charger.jpg', $crawler->filter('form img')->attr('src'));

        $form = $crawler->filter('form[name="vldmrk_what_in_box"]')->form();
        $form['vldmrk_what_in_box[quantity]'] = '4';
        $form['vldmrk_what_in_box[translations][en_US][title]'] = 'Fast charger';
        $this->client->submit($form);

        self::assertResponseRedirects(sprintf('/admin/products/%d/what-in-box/', $product->getId()));
        $this->entityManager->clear();
        $item = $this->findItem('P/charger');
        self::assertSame(4, $item->getQuantity());
        self::assertSame('Fast charger', $item->getTranslation('en_US')->getTitle());
        self::assertSame('ab/cd/charger.jpg', $item->getImage()?->getPath());
    }

    public function testAnItemIsNotEditedThroughAnotherProduct(): void
    {
        $item = $this->createItem($this->createProduct('P'), 'P/charger', 0, ['en_US' => 'Charger']);
        $other = $this->createProduct('OTHER');

        $this->client->request('GET', sprintf('/admin/products/%d/what-in-box/%d/edit', $other->getId(), $item->getId()));

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testThePositionsAreSavedFromTheList(): void
    {
        $product = $this->createProduct('P');
        $cable = $this->createItem($product, 'P/cable', 0, ['en_US' => 'Cable']);
        $charger = $this->createItem($product, 'P/charger', 1, ['en_US' => 'Charger']);

        $values = $this->savePositionsButton($product->getId());
        $url = $this->stimulusValue($values, 'url');
        self::assertSame(sprintf('/admin/products/%d/what-in-box/positions', $product->getId()), $url);

        $this->client->request('PUT', $url, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'whatInBoxes' => [['id' => (string) $charger->getId(), 'position' => '0']],
            '_csrf_token' => $this->stimulusValue($values, 'csrf-token'),
        ]));

        self::assertResponseIsSuccessful();
        $this->entityManager->clear();
        self::assertSame(0, $this->findItem('P/charger')->getPosition());
        self::assertSame(1, $this->findItem('P/cable')->getPosition());
    }

    public function testThePositionsOfAnotherProductAreNotChanged(): void
    {
        $product = $this->createProduct('P');
        $other = $this->createItem($this->createProduct('OTHER'), 'OTHER/cable', 0, ['en_US' => 'Cable']);
        $token = $this->stimulusValue($this->savePositionsButton($product->getId()), 'csrf-token');

        $this->client->request('PUT', sprintf('/admin/products/%d/what-in-box/positions', $product->getId()), server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'whatInBoxes' => [['id' => $other->getId(), 'position' => 5]],
            '_csrf_token' => $token,
        ]));

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->entityManager->clear();
        self::assertSame(0, $this->findItem('OTHER/cable')->getPosition());
    }

    /**
     * The attributes of the "Save positions" button of the list: the Sylius save-positions Stimulus controller.
     *
     * @return array<string, string>
     */
    private function savePositionsButton(?int $productId): array
    {
        $crawler = $this->client->request('GET', sprintf('/admin/products/%d/what-in-box/', $productId));
        $button = $crawler->filter('button[data-controller]')->reduce(
            static fn ($node): bool => str_contains((string) $node->attr('data-controller'), 'save-positions'),
        );
        self::assertCount(1, $button);

        $attributes = [];
        foreach ($button->getNode(0)->attributes as $attribute) {
            $attributes[$attribute->name] = $attribute->value;
        }

        return $attributes;
    }

    /**
     * @param array<string, string> $attributes
     */
    private function stimulusValue(array $attributes, string $name): string
    {
        foreach ($attributes as $attribute => $value) {
            if (str_starts_with($attribute, 'data-') && str_ends_with($attribute, '-' . $name . '-value')) {
                return $value;
            }
        }

        self::fail(sprintf('No "%s" value in %s', $name, json_encode($attributes)));
    }

    private function findItem(string $code): WhatInBoxInterface
    {
        $item = $this->entityManager->getRepository(WhatInBoxInterface::class)->findOneBy(['code' => $code]);
        self::assertInstanceOf(WhatInBoxInterface::class, $item);

        return $item;
    }

    private function pngFile(): string
    {
        $path = sys_get_temp_dir() . '/vldmrk-what-in-box-' . bin2hex(random_bytes(4)) . '.png';
        $image = imagecreatetruecolor(4, 4);
        imagepng($image, $path);
        imagedestroy($image);

        return $path;
    }
}

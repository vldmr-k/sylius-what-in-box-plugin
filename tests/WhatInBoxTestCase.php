<?php

declare(strict_types=1);

namespace Tests\Vldmrk\SyliusWhatInBoxPlugin;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Locale\Model\LocaleInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxImage;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxInterface;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxTranslation;

/**
 * Runs against the test application's throwaway database (tests/TestApplication/.env): the schema is built once
 * per run by the Sylius and plugin migrations, every test runs in a transaction that is rolled back.
 */
abstract class WhatInBoxTestCase extends WebTestCase
{
    private static bool $schemaBuilt = false;

    protected KernelBrowser $client;

    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        if (!self::$schemaBuilt) {
            // On a kernel of its own: the migrations leave its connection with a broken transaction nesting level.
            static::bootKernel();
            $this->runCommand(['command' => 'doctrine:schema:drop', '--full-database' => true, '--force' => true]);
            $this->runCommand(['command' => 'doctrine:migrations:migrate', '--no-interaction' => true]);
            static::ensureKernelShutdown();
            self::$schemaBuilt = true;
        }

        $this->client = static::createClient();
        // One kernel for the whole test: the requests share the connection and so the test's transaction.
        $this->client->disableReboot();

        $this->entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        $this->connection()->beginTransaction();

        $this->createLocale('en_US');
        $this->createLocale('uk_UA');
    }

    protected function tearDown(): void
    {
        $connection = $this->connection();
        while ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    protected function connection(): Connection
    {
        return $this->entityManager->getConnection();
    }

    protected function createLocale(string $code): void
    {
        /** @var LocaleInterface $locale */
        $locale = static::getContainer()->get('sylius.factory.locale')->createNew();
        $locale->setCode($code);
        $this->entityManager->persist($locale);
        $this->entityManager->flush();
    }

    protected function createProduct(string $code): ProductInterface
    {
        /** @var ProductInterface $product */
        $product = static::getContainer()->get('sylius.factory.product')->createNew();
        $product->setCode($code);
        $product->setCurrentLocale('en_US');
        $product->setName('Product ' . $code);
        $product->setSlug('product-' . strtolower($code));
        $this->entityManager->persist($product);
        $this->entityManager->flush();

        return $product;
    }

    /**
     * @param array<string, string> $titles title by locale
     */
    protected function createItem(
        ProductInterface $product,
        string $code,
        int $position,
        array $titles,
        bool $enabled = true,
        int $quantity = 1,
        ?string $imagePath = null,
    ): WhatInBoxInterface {
        /** @var WhatInBoxInterface $item */
        $item = static::getContainer()->get('vldmrk.factory.what_in_box')->createForProduct($product);
        $item->setCode($code);
        $item->setPosition($position);
        $item->setEnabled($enabled);
        $item->setQuantity($quantity);
        foreach ($titles as $locale => $title) {
            // getTranslation() of a locale the item has no translation in gives the fallback one: add it.
            $translation = new WhatInBoxTranslation();
            $translation->setLocale($locale);
            $translation->setTitle($title);
            $item->addTranslation($translation);
        }
        if (null !== $imagePath) {
            $image = new WhatInBoxImage();
            $image->setPath($imagePath);
            $item->setImage($image);
        }

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $item;
    }

    protected function logInAdmin(): void
    {
        /** @var AdminUserInterface $admin */
        $admin = static::getContainer()->get('sylius.factory.admin_user')->createNew();
        $admin->setUsername('admin');
        $admin->setEmail('admin@example.com');
        $admin->setPlainPassword('admin');
        $admin->setEnabled(true);
        $admin->setLocaleCode('en_US');
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $this->client->loginUser($admin, 'admin');
    }

    /**
     * @param array<string, mixed> $input
     */
    private function runCommand(array $input): void
    {
        $application = new Application(static::$kernel);
        $application->setAutoExit(false);
        $output = new BufferedOutput();
        if (0 !== $application->run(new ArrayInput($input), $output)) {
            throw new \RuntimeException(sprintf("%s failed:\n%s", $input['command'], $output->fetch()));
        }
    }
}

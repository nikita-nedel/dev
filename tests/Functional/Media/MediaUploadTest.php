<?php

declare(strict_types=1);

namespace App\Tests\Functional\Media;

use App\Catalog\Domain\Model\Category;
use App\Catalog\Domain\Model\Product;
use App\Catalog\Domain\ValueObject\Sku;
use App\Identity\Domain\Model\Customer;
use App\Identity\Domain\Model\CustomerProfile;
use App\Seller\Domain\Model\Shop;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Functional\FunctionalTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class MediaUploadTest extends FunctionalTestCase
{
    public function testAvatarUploadAndDelete(): void
    {
        $customer = $this->createCustomer('avatar@example.com');
        $customer->setProfile(new CustomerProfile()
            ->setFirstName('Иван')
            ->setLastName('Петров')
            ->setPhone('+375291234567'));
        $this->em()->flush();

        $this->client->loginUser($customer, 'customer_context');
        $crawler = $this->client->request('GET', '/profile');
        $token = (string) $crawler->filter('.media-avatar-uploader')->attr('data-csrf');
        $path = tempnam(sys_get_temp_dir(), 'avatar_') . '.png';
        imagepng(imagecreatetruecolor(320, 240), $path);

        try {
            $this->client->request('POST', '/profile/avatar', ['_token' => $token], [
                'image' => new UploadedFile($path, 'avatar.png', 'image/png', null, true),
            ], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            self::assertResponseIsSuccessful();
            $data = json_decode((string) $this->client->getResponse()->getContent(), true);
            self::assertIsArray($data);
            self::assertArrayHasKey('url', $data);

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Customer::class)->find($customer->getId());
            self::assertInstanceOf(Customer::class, $reloaded);
            self::assertNotNull($reloaded->getProfile()?->getAvatar());

            $this->client->request('POST', '/profile/avatar/delete', ['_token' => $token], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
            self::assertResponseIsSuccessful();

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Customer::class)->find($customer->getId());
            self::assertInstanceOf(Customer::class, $reloaded);
            self::assertNull($reloaded->getProfile()?->getAvatar());
        } finally {
            @unlink($path);
        }
    }

    public function testShopLogoUploadAndDelete(): void
    {
        $customer = $this->createCustomer('shop-logo@example.com');
        $customer->setProfile(new CustomerProfile()
            ->setFirstName('Иван')
            ->setLastName('Петров')
            ->setPhone('+375291234569'));
        $this->em()->flush();

        $seller = $this->createSeller($customer);
        $shop = Shop::open($seller, 'Магазин');
        $this->em()->persist($shop);
        $this->em()->flush();

        $this->client->loginUser($seller, 'seller_context');
        $crawler = $this->client->request('GET', '/seller/profile?shop=' . $shop->getId());
        $token = (string) $crawler->filter('[data-upload-url*="/logo"]')->attr('data-csrf');
        $path = tempnam(sys_get_temp_dir(), 'logo_') . '.png';
        imagepng(imagecreatetruecolor(400, 400), $path);

        try {
            $this->client->request('POST', '/seller/shop/' . $shop->getId() . '/logo', ['_token' => $token], [
                'image' => new UploadedFile($path, 'logo.png', 'image/png', null, true),
            ], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            self::assertResponseIsSuccessful();
            $data = json_decode((string) $this->client->getResponse()->getContent(), true);
            self::assertIsArray($data);
            self::assertArrayHasKey('url', $data);

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Shop::class)->find($shop->getId());
            self::assertInstanceOf(Shop::class, $reloaded);
            self::assertNotNull($reloaded->getLogo());

            $this->client->request('POST', '/seller/shop/' . $shop->getId() . '/logo/delete', ['_token' => $token], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
            self::assertResponseIsSuccessful();

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Shop::class)->find($shop->getId());
            self::assertInstanceOf(Shop::class, $reloaded);
            self::assertNull($reloaded->getLogo());
        } finally {
            @unlink($path);
        }
    }

    public function testCategoryImageUploadAndDelete(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory('Категория с фото');
        $this->client->loginUser($admin, 'admin_context');

        $crawler = $this->client->request('GET', '/admin/categories/' . $category->getId() . '/edit');
        $token = (string) $crawler->filter('[data-upload-url*="/image"]')->attr('data-csrf');
        $path = tempnam(sys_get_temp_dir(), 'category_') . '.png';
        imagepng(imagecreatetruecolor(512, 512), $path);

        try {
            $this->client->request('POST', '/admin/categories/' . $category->getId() . '/image', ['_token' => $token], [
                'image' => new UploadedFile($path, 'category.png', 'image/png', null, true),
            ], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            self::assertResponseIsSuccessful();
            $data = json_decode((string) $this->client->getResponse()->getContent(), true);
            self::assertIsArray($data);
            self::assertArrayHasKey('url', $data);

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Category::class)->find($category->getId());
            self::assertInstanceOf(Category::class, $reloaded);
            self::assertNotNull($reloaded->getImage());

            $this->client->request('POST', '/admin/categories/' . $category->getId() . '/image/delete', ['_token' => $token], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
            self::assertResponseIsSuccessful();

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Category::class)->find($category->getId());
            self::assertInstanceOf(Category::class, $reloaded);
            self::assertNull($reloaded->getImage());
        } finally {
            @unlink($path);
        }
    }

    public function testProductImageUploadAndDelete(): void
    {
        $customer = $this->createCustomer('seller-media@example.com');
        $customer->setProfile(new CustomerProfile()
            ->setFirstName('Иван')
            ->setLastName('Петров')
            ->setPhone('+375291234568'));
        $this->em()->flush();

        $seller = $this->createSeller($customer);
        $shop = Shop::open($seller, 'Магазин');
        $this->em()->persist($shop);
        $this->em()->flush();

        $category = $this->createCategory('Категория');
        $product = Product::create(
            (int) $shop->getId(),
            $category,
            'Товар',
            Sku::fromString('SKU-MEDIA-1'),
            Money::fromDecimalString('100.00', 'BYN'),
        );
        $this->em()->persist($product);
        $this->em()->flush();

        $this->client->loginUser($seller, 'seller_context');
        $crawler = $this->client->request('GET', '/seller/products/' . $product->getId() . '/edit');
        $token = (string) $crawler->filter('[data-media-gallery]')->attr('data-csrf-upload');
        $path = tempnam(sys_get_temp_dir(), 'product_') . '.png';
        imagepng(imagecreatetruecolor(640, 480), $path);

        try {
            $this->client->request('POST', '/seller/products/' . $product->getId() . '/images', ['_token' => $token], [
                'image' => new UploadedFile($path, 'photo.png', 'image/png', null, true),
            ], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

            self::assertResponseStatusCodeSame(201);
            $data = json_decode((string) $this->client->getResponse()->getContent(), true);
            self::assertIsArray($data);
            self::assertArrayHasKey('url', $data);
            self::assertArrayHasKey('deleteUrl', $data);

            $this->client->request('POST', '/seller/products/' . $product->getId() . '/images', ['_token' => $token], [
                'image' => new UploadedFile($path, 'photo-2.png', 'image/png', null, true),
            ], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
            self::assertResponseStatusCodeSame(201);
            $data2 = json_decode((string) $this->client->getResponse()->getContent(), true);
            self::assertIsArray($data2);
            self::assertArrayHasKey('deleteUrl', $data2);

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Product::class)->find($product->getId());
            self::assertInstanceOf(Product::class, $reloaded);
            self::assertCount(2, $reloaded->getImages());

            $images = $reloaded->getImages()->toArray();
            $firstId = (int) $images[0]->getId();
            $secondId = (int) $images[1]->getId();

            $this->client->request(
                'POST',
                '/seller/products/' . $product->getId() . '/images/reorder',
                [],
                [],
                ['CONTENT_TYPE' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'],
                (string) json_encode(['_token' => $token, 'ids' => [$secondId, $firstId]]),
            );
            self::assertResponseIsSuccessful();

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Product::class)->find($product->getId());
            self::assertInstanceOf(Product::class, $reloaded);
            $orderedIds = array_map(static fn ($image): int => (int) $image->getId(), $reloaded->getImages()->toArray());
            self::assertSame([$secondId, $firstId], $orderedIds);

            $this->client->request(
                'POST',
                '/seller/products/' . $product->getId() . '/images/reorder',
                [],
                [],
                ['CONTENT_TYPE' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'],
                (string) json_encode(['_token' => $token, 'ids' => [$firstId]]),
            );
            self::assertResponseStatusCodeSame(422);

            $this->client->request('POST', (string) $data['deleteUrl'], ['_token' => $token], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
            self::assertResponseIsSuccessful();
            $this->client->request('POST', (string) $data2['deleteUrl'], ['_token' => $token], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
            self::assertResponseIsSuccessful();

            $this->em()->clear();
            $reloaded = $this->em()->getRepository(Product::class)->find($product->getId());
            self::assertInstanceOf(Product::class, $reloaded);
            self::assertCount(0, $reloaded->getImages());
        } finally {
            @unlink($path);
        }
    }

    public function testProductCanBeCreatedWithImages(): void
    {
        $customer = $this->createCustomer('new-product-media@example.com');
        $customer->setProfile(new CustomerProfile()
            ->setFirstName('Иван')
            ->setLastName('Петров')
            ->setPhone('+375291234570'));
        $this->em()->flush();

        $seller = $this->createSeller($customer);
        $shop = Shop::open($seller, 'Магазин');
        $this->em()->persist($shop);
        $this->em()->flush();

        $category = $this->createCategory('Категория для создания');
        $this->client->loginUser($seller, 'seller_context');

        $path = tempnam(sys_get_temp_dir(), 'create_product_') . '.png';
        imagepng(imagecreatetruecolor(640, 480), $path);

        try {
            $this->client->request('POST', '/seller/products/new', [
                'product_form' => [
                    'shop' => (string) $shop->getId(),
                    'category' => (string) $category->getId(),
                    'name' => 'Товар с фото',
                    'sku' => 'SKU-CREATE-1',
                    'price' => '150.00',
                    'description' => 'Описание',
                ],
            ], [
                'product_form' => [
                    'images' => [new UploadedFile($path, 'new.png', 'image/png', null, true)],
                ],
            ]);

            self::assertResponseStatusCodeSame(302);

            $this->em()->clear();
            $created = $this->em()->getRepository(Product::class)->findOneBy(['sku' => 'SKU-CREATE-1']);
            self::assertInstanceOf(Product::class, $created);
            self::assertCount(1, $created->getImages());
        } finally {
            @unlink($path);
        }
    }

    public function testCategoryCanBeCreatedWithImage(): void
    {
        $this->client->loginUser($this->createAdmin(), 'admin_context');

        $path = tempnam(sys_get_temp_dir(), 'create_category_') . '.png';
        imagepng(imagecreatetruecolor(512, 512), $path);

        try {
            $this->client->request('POST', '/admin/categories/new', [
                'category_form' => [
                    'parent' => '',
                    'name' => 'Категория с созданием',
                    'description' => 'Описание',
                    'icon' => 'bi-tag',
                    'sortOrder' => '0',
                ],
            ], [
                'category_form' => [
                    'image' => new UploadedFile($path, 'new-category.png', 'image/png', null, true),
                ],
            ]);

            self::assertResponseStatusCodeSame(302);

            $this->em()->clear();
            $created = $this->em()->getRepository(Category::class)->findOneBy(['name' => 'Категория с созданием']);
            self::assertInstanceOf(Category::class, $created);
            self::assertNotNull($created->getImage());
        } finally {
            @unlink($path);
        }
    }
}

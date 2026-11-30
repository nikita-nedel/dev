<?php

declare(strict_types=1);

namespace App\Catalog\Presentation\Http;

use App\Catalog\Domain\Model\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Identity\Domain\Model\Seller;
use App\Media\Application\Port\MediaUrlGeneratorInterface;
use App\Media\Application\Service\ImageUploader;
use App\Media\Domain\Model\MediaScope;
use App\Seller\Domain\Repository\ShopRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/seller/products/{id}/images', name: 'app_seller_product_images_', requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_SELLER')]
final class SellerProductImageController extends AbstractController
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ShopRepositoryInterface $shops,
        private readonly ImageUploader $uploader,
        private readonly MediaUrlGeneratorInterface $urls,
    ) {
    }

    #[Route('', name: 'upload', methods: ['POST'])]
    public function upload(int $id, Request $request): Response
    {
        $seller = $this->requireSeller();
        $product = $this->requireOwnedProduct($id, $seller);

        if (!$this->isCsrfTokenValid('product_images_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $file = $request->files->get('image');

        if (!$file instanceof UploadedFile) {
            return $this->uploadError($request, $id, 'Выберите файл изображения.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $asset = $this->uploader->upload($file, MediaScope::Product);
        } catch (DomainException $exception) {
            return $this->uploadError($request, $id, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $image = $product->addImage($asset, $request->request->getString('alt'));
            $this->products->flush();
        } catch (\Throwable $exception) {
            try {
                $this->uploader->delete($asset);
            } catch (\Throwable) {
                // Оставим сироту фоновой уборке.
            }

            if ($exception instanceof DomainException) {
                return $this->uploadError($request, $id, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            throw $exception;
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json([
                'id' => $image->getId(),
                'url' => $this->urls->publicUrl($asset, 'card'),
                'thumb' => $this->urls->publicUrl($asset, 'thumb'),
            ], Response::HTTP_CREATED);
        }

        $this->addFlash('success', 'Фотография добавлена.');

        return $this->redirectToRoute('app_seller_products_edit', ['id' => $id]);
    }

    #[Route('/{imageId}', name: 'delete', requirements: ['imageId' => '\d+'], methods: ['POST'])]
    public function delete(int $id, int $imageId, Request $request): Response
    {
        $seller = $this->requireSeller();
        $product = $this->requireOwnedProduct($id, $seller);

        if (!$this->isCsrfTokenValid('product_image_delete_' . $id . '_' . $imageId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $image = $product->findImage($imageId);

        if (null === $image) {
            throw $this->createNotFoundException('Фотография не найдена.');
        }

        $media = $image->getMedia();

        $product->removeImage($image);
        $this->products->flush();

        try {
            $this->uploader->delete($media);
        } catch (\Throwable) {
            $this->addFlash('error', 'Фото убрано из товара, но файл не удалился — почистим фоновой задачей.');
        }

        $this->addFlash('success', 'Фотография удалена.');

        return $this->redirectToRoute('app_seller_products_edit', ['id' => $id]);
    }

    private function uploadError(Request $request, int $productId, string $message, int $status): Response
    {
        if ($request->isXmlHttpRequest()) {
            return $this->json(['error' => $message], $status);
        }

        $this->addFlash('error', $message);

        return $this->redirectToRoute('app_seller_products_edit', ['id' => $productId]);
    }

    private function requireSeller(): Seller
    {
        $seller = $this->getUser();

        if (!$seller instanceof Seller) {
            throw $this->createAccessDeniedException();
        }

        return $seller;
    }

    private function requireOwnedProduct(int $id, Seller $seller): Product
    {
        $product = $this->products->findById($id);

        if (null === $product) {
            throw $this->createNotFoundException('Товар не найден.');
        }

        $shop = $this->shops->findById($product->getShopId());

        if (null === $shop || !$shop->belongsTo($seller)) {
            throw $this->createNotFoundException('Товар не найден.');
        }

        return $product;
    }
}

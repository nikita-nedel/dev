<?php

declare(strict_types=1);

namespace App\Seller\Presentation\Http\Controller;

use App\Identity\Domain\Model\Seller;
use App\Media\Application\Port\MediaUrlGeneratorInterface;
use App\Media\Application\Service\ImageUploader;
use App\Media\Domain\Model\MediaScope;
use App\Seller\Domain\Model\Shop;
use App\Seller\Domain\Repository\ShopRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Port\TransactionManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/seller/shop/{id}/logo', name: 'app_seller_shop_logo_', requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_SELLER')]
final class SellerShopLogoController extends AbstractController
{
    public function __construct(
        private readonly ShopRepositoryInterface $shops,
        private readonly ImageUploader $uploader,
        private readonly MediaUrlGeneratorInterface $urls,
        private readonly TransactionManagerInterface $transactions,
    ) {
    }

    #[Route('', name: 'upload', methods: ['POST'])]
    public function upload(int $id, Request $request): Response
    {
        $shop = $this->shop($id);

        if (!$this->isCsrfTokenValid('shop_logo_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $file = $request->files->get('image');

        if (!$file instanceof UploadedFile) {
            return $this->error($request, $id, 'Выберите файл изображения.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $asset = $this->uploader->upload($file, MediaScope::Shop);
        } catch (DomainException $exception) {
            return $this->error($request, $id, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $old = $shop->getLogo();

        try {
            $this->transactions->transactional(fn () => $shop->changeLogo($asset));
        } catch (\Throwable $exception) {
            try {
                $this->uploader->delete($asset);
            } catch (\Throwable) {
            }

            throw $exception;
        }

        if (null !== $old) {
            try {
                $this->uploader->delete($old);
            } catch (\Throwable) {
            }
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json([
                'url' => $this->urls->publicUrl($asset, 'logo'),
                'small' => $this->urls->publicUrl($asset, 'small'),
            ]);
        }

        $this->addFlash('success', 'Логотип магазина обновлён.');

        return $this->redirectToProfile($id);
    }

    #[Route('/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $shop = $this->shop($id);

        if (!$this->isCsrfTokenValid('shop_logo_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $old = $shop->getLogo();

        if (null === $old) {
            return $request->isXmlHttpRequest()
                ? $this->json(['ok' => true])
                : $this->redirectToProfile($id);
        }

        $this->transactions->transactional(fn () => $shop->changeLogo(null));

        try {
            $this->uploader->delete($old);
        } catch (\Throwable) {
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json(['ok' => true]);
        }

        $this->addFlash('success', 'Логотип удалён.');

        return $this->redirectToProfile($id);
    }

    private function shop(int $id): Shop
    {
        $seller = $this->getUser();

        if (!$seller instanceof Seller) {
            throw $this->createAccessDeniedException();
        }

        $shop = $this->shops->findById($id);

        if (null === $shop || !$shop->belongsTo($seller)) {
            throw $this->createNotFoundException('Магазин не найден.');
        }

        return $shop;
    }

    private function redirectToProfile(int $shopId): RedirectResponse
    {
        return $this->redirectToRoute('app_seller_profile', ['shop' => $shopId]);
    }

    private function error(Request $request, int $shopId, string $message, int $status): Response
    {
        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['error' => $message], $status);
        }

        $this->addFlash('error', $message);

        return $this->redirectToProfile($shopId);
    }
}

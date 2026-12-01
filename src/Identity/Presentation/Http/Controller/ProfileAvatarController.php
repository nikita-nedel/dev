<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Domain\Model\Customer;
use App\Identity\Domain\Model\CustomerProfile;
use App\Identity\Domain\Model\Seller;
use App\Media\Application\Port\MediaUrlGeneratorInterface;
use App\Media\Application\Service\ImageUploader;
use App\Media\Domain\Model\MediaScope;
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

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ProfileAvatarController extends AbstractController
{
    public function __construct(
        private readonly ImageUploader $uploader,
        private readonly MediaUrlGeneratorInterface $urls,
        private readonly TransactionManagerInterface $transactions,
    ) {
    }

    #[Route('/profile/avatar', name: 'app_profile_avatar_upload', methods: ['POST'])]
    #[Route('/seller/profile/avatar', name: 'app_seller_profile_avatar_upload', methods: ['POST'])]
    public function upload(Request $request): Response
    {
        $profile = $this->profile();

        if (!$this->isCsrfTokenValid('profile_avatar', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $file = $request->files->get('image');

        if (!$file instanceof UploadedFile) {
            return $this->error($request, 'Выберите файл изображения.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $asset = $this->uploader->upload($file, MediaScope::Avatar);
        } catch (DomainException $exception) {
            return $this->error($request, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $old = $profile->getAvatar();

        try {
            $this->transactions->transactional(fn () => $profile->setAvatar($asset));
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
                'url' => $this->urls->publicUrl($asset, 'avatar'),
                'small' => $this->urls->publicUrl($asset, 'small'),
            ]);
        }

        $this->addFlash('success', 'Аватар обновлён.');

        return $this->redirectToProfile();
    }

    #[Route('/profile/avatar/delete', name: 'app_profile_avatar_delete', methods: ['POST'])]
    #[Route('/seller/profile/avatar/delete', name: 'app_seller_profile_avatar_delete', methods: ['POST'])]
    public function delete(Request $request): Response
    {
        $profile = $this->profile();

        if (!$this->isCsrfTokenValid('profile_avatar', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $old = $profile->getAvatar();

        if (null === $old) {
            return $request->isXmlHttpRequest()
                ? $this->json(['ok' => true])
                : $this->redirectToProfile();
        }

        $this->transactions->transactional(fn () => $profile->setAvatar(null));

        try {
            $this->uploader->delete($old);
        } catch (\Throwable) {
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json(['ok' => true]);
        }

        $this->addFlash('success', 'Аватар удалён.');

        return $this->redirectToProfile();
    }

    private function profile(): CustomerProfile
    {
        $user = $this->getUser();
        $customer = $user instanceof Customer
            ? $user
            : ($user instanceof Seller ? $user->getCustomer() : null);

        $profile = $customer?->getProfile();

        if (null === $profile) {
            throw $this->createNotFoundException('Профиль не найден.');
        }

        return $profile;
    }

    private function redirectToProfile(): RedirectResponse
    {
        return $this->getUser() instanceof Seller
            ? $this->redirectToRoute('app_seller_profile')
            : $this->redirectToRoute('app_profile');
    }

    private function error(Request $request, string $message, int $status): Response
    {
        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['error' => $message], $status);
        }

        $this->addFlash('error', $message);

        return $this->redirectToProfile();
    }
}

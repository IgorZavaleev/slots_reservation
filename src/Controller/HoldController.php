<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\SlotService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HoldController extends AbstractController
{
    public function __construct(
        private SlotService $slotService
    ) {}

    #[Route('/slots/{id}/hold', name: 'slot_hold', methods: ['POST'])]
    public function createHold(int $id, Request $request): JsonResponse
    {
        $idempotencyKey = $request->headers->get('Idempotency-Key');

        if (!$idempotencyKey) {
            return $this->json(
                ['error' => 'Valid Idempotency-Key header is required'],
                Response::HTTP_BAD_REQUEST
            );
        }

        try {
            $hold = $this->slotService->createHold($id, $idempotencyKey);

            return $this->json([
                'hold_id' => $hold->getId(),
                'slot_id' => $hold->getSlot()->getId(),
                'status' => $hold->getStatus(),
            ], Response::HTTP_CREATED);

        } catch (\RuntimeException $e) {
            $statusCode = $e->getCode() === 409 ? Response::HTTP_CONFLICT : Response::HTTP_INTERNAL_SERVER_ERROR;
            return $this->json(
                ['error' => $e->getMessage()],
                $statusCode
            );
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Failed to create hold'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    public function confirmHold(int $id): JsonResponse
    {
        try {
            $this->slotService->confirmHold($id);

            return $this->json([
                'message' => 'Hold confirmed successfully',
            ]);

        } catch (\RuntimeException $e) {
            $statusCode = $e->getCode() === 409 ? Response::HTTP_CONFLICT : Response::HTTP_NOT_FOUND;
            return $this->json(
                ['error' => $e->getMessage()],
                $statusCode
            );
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Failed to confirm hold'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    public function cancelHold(int $id): JsonResponse
    {
        try {
            $this->slotService->cancelHold($id);

            return $this->json([
                'message' => 'Hold cancelled successfully',
            ]);

        } catch (\RuntimeException $e) {
            $statusCode = $e->getCode() === 409 ? Response::HTTP_CONFLICT : Response::HTTP_NOT_FOUND;
            return $this->json(
                ['error' => $e->getMessage()],
                $statusCode
            );
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Failed to cancel hold'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}

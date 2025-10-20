<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\SlotService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AvailabilityController extends AbstractController
{
    public function __construct(
        private readonly SlotService $slotService
    ) {}

    public function getAvailability(): JsonResponse
    {
        try {
            $slots = $this->slotService->getAvailableSlots();
            return $this->json($slots);
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Failed to fetch availability'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}

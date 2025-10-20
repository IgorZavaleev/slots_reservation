<?php

namespace App\Service;

use App\Entity\Hold;
use App\Entity\Slot;
use App\Repository\HoldRepository;
use App\Repository\SlotRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

readonly class SlotService
{
    private const CACHE_KEY_AVAILABILITY = 'slots_availability';
    private const CACHE_TTL = 10; // 10 seconds
    private const LOCK_TTL = 3; // 3 seconds

    public function __construct(
        private EntityManagerInterface $entityManager,
        private SlotRepository         $slotRepository,
        private HoldRepository                  $holdRepository,
        private SlotCacheService                $slotCacheService,
        private LoggerInterface                 $logger
    ) {}

    /**
     * Получение доступных слотов с защитой от cache stampede
     */
    public function getAvailableSlots(): array
    {
        $cacheKey = self::CACHE_KEY_AVAILABILITY;

        // Пытаемся получить данные из кэша
        $cachedData = $this->slotCacheService->get($cacheKey);
        if ($cachedData !== null) {
            return $cachedData;
        }

        // Защита от cache stampede - используем мьютекс через кэш
        $lockKey = $cacheKey . '_lock';

        if (!$this->slotCacheService->has($lockKey)) {
            // Устанавливаем блокировку
            $this->slotCacheService->set($lockKey, true, self::LOCK_TTL);

            try {
                // Получаем актуальные данные из БД
                $slots = $this->slotRepository->findAll();
                $availability = array_map(function(Slot $slot) {
                    return [
                        'slot_id' => $slot->getId(),
                        'capacity' => $slot->getCapacity(),
                        'remaining' => $slot->getRemaining(),
                    ];
                }, $slots);

                // Сохраняем в кэш
                $this->slotCacheService->set($cacheKey, $availability, self::CACHE_TTL);

                return $availability;
            } finally {
                // Снимаем блокировку
                $this->slotCacheService->delete($lockKey);
            }
        } else {
            // Если другой процесс уже обновляет кеш, ждем и пробуем снова
            usleep(100000); // 100ms
            return $this->getAvailableSlots();
        }
    }

    /**
     * Создание холда с идемпотентностью
     */
    public function createHold(int $slotId, string $idempotencyKey): Hold
    {
        // Проверяем идемпотентность
        $existingHold = $this->holdRepository->findOneBy(['idempotencyKey' => $idempotencyKey]);
        if ($existingHold) {
            return $existingHold;
        }

        return $this->entityManager->wrapInTransaction(function() use ($slotId, $idempotencyKey) {
            $slot = $this->slotRepository->find($slotId);
            if (!$slot) {
                throw new \RuntimeException('Slot not found', 404);
            }

            // SELECT FOR UPDATE для защиты от race condition
            $this->slotRepository->lockSlot($slotId);

            if (!$slot->isAvailable()) {
                throw new \RuntimeException('No available capacity in slot', 409);
            }

            // Создаем холд
            $hold = new Hold($slot, $idempotencyKey);
            $this->entityManager->persist($hold);
            try {
                $this->entityManager->flush();
            } catch (\Exception $e) {
                throw $e;
            }

            // Инвалидируем кеш
            $this->invalidateAvailabilityCache();

            $this->logger->info('Hold created', [
                'hold_id' => $hold->getId(),
                'slot_id' => $slotId,
                'idempotency_key' => $idempotencyKey
            ]);

            return $hold;
        });
    }

    /**
     * Подтверждение холда с атомарным уменьшением remaining
     */
    public function confirmHold(int $holdId): Hold
    {
        return $this->entityManager->wrapInTransaction(function() use ($holdId) {
            /** @var Hold $hold */
            $hold = $this->holdRepository->find($holdId);
            if (!$hold) {
                throw new \RuntimeException('Hold not found', 404);
            }

            if ($hold->isConfirmed()) {
                return $hold; // Уже подтвержден
            }

            if ($hold->isCancelled()) {
                throw new \RuntimeException('Hold is cancelled', 409);
            }

            $slot = $hold->getSlot();

            // Блокируем слот для атомарной операции
            $this->slotRepository->lockSlot($slot->getId());

            // Проверяем доступность
            if (!$slot->isAvailable()) {
                throw new \RuntimeException('No available capacity in slot', 409);
            }

            // Атомарно уменьшаем remaining
            $slot->decreaseRemaining();
            $hold->confirm();

            $this->entityManager->flush();

            // Инвалидируем кеш
            $this->invalidateAvailabilityCache();

            $this->logger->info('Hold confirmed', [
                'hold_id' => $holdId,
                'slot_id' => $slot->getId()
            ]);

            return $hold;
        });
    }

    /**
     * Отмена холда
     */
    public function cancelHold(int $holdId): void
    {
        $this->entityManager->wrapInTransaction(function() use ($holdId) {
            /** @var Hold $hold */
            $hold = $this->holdRepository->find($holdId);
            if (!$hold) {
                throw new \RuntimeException('Hold not found', 404);
            }

            if ($hold->isCancelled()) {
                return; // Уже отменен
            }

            // Если холд был подтвержден, увеличиваем remaining
            if ($hold->isConfirmed()) {
                $slot = $hold->getSlot();
                $this->slotRepository->lockSlot($slot->getId());
                $slot->increaseRemaining();
            }

            $hold->cancel();
            $this->entityManager->flush();

            // Инвалидируем кеш
            $this->invalidateAvailabilityCache();

            $this->logger->info('Hold cancelled', ['hold_id' => $holdId]);
        });
    }

    /**
     * Инвалидация кеша доступных слотов
     */
    private function invalidateAvailabilityCache(): void
    {
        $this->slotCacheService->delete(self::CACHE_KEY_AVAILABILITY);
    }

    /**
     * Очистка всего кэша (для административных целей)
     */
    public function clearCache(): void
    {
        $this->slotCacheService->clear();
    }
}

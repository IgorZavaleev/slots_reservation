<?php

namespace App\Service;

use Psr\Cache\CacheItemPoolInterface;


readonly class SlotCacheService
{
    public function __construct(private CacheItemPoolInterface $cache)
    {
    }

    public function getCache(): CacheItemPoolInterface
    {
        return $this->cache;
    }

    /**
     * Получить данные из кэша
     */
    public function get(string $key): mixed
    {
        $cacheItem = $this->cache->getItem($key);

        if (!$cacheItem->isHit()) {
            return null;
        }

        return $cacheItem->get();
    }

    /**
     * Сохранить данные в кэш
     */
    public function set(string $key, mixed $value, int $ttl = 10): bool
    {
        $cacheItem = $this->cache->getItem($key);
        $cacheItem->set($value);
        $cacheItem->expiresAfter($ttl);

        return $this->cache->save($cacheItem);
    }

    /**
     * Удалить данные из кэша
     */
    public function delete(string $key): bool
    {
        return $this->cache->deleteItem($key);
    }

    /**
     * Очистить весь кэш
     */
    public function clear(): bool
    {
        return $this->cache->clear();
    }

    /**
     * Проверить наличие ключа в кэше
     */
    public function has(string $key): bool
    {
        return $this->cache->hasItem($key);
    }
}

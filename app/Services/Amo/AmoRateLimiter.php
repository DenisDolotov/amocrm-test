<?php

namespace App\Services\Amo;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class AmoRateLimiter
{
    /**
     * Максимум 7 запросов в секунду
     */
    protected int $limit = 7;

    /**
     * Redis key
     */
    protected string $key = 'amo_rate_limiter';

    /**
     * Блокирует выполнение, пока не появится "слот"
     */
    public function acquire(): void
    {
        while (true) {
            $current = Redis::get($this->key);

            if (!$current) {
                // В Redis нет ключа → начинаем новый счётчик
                Redis::setex($this->key, 1, 1);
                return;
            }

            if ((int)$current < $this->limit) {
                // Есть свободный слот — увеличиваем счётчик
                Redis::incr($this->key);
                Redis::expire($this->key, 1);
                return;
            }

            // Лимит исчерпан → ждём 100 мс
            usleep(100 * 1000);
        }
    }

    public function limit(callable $callback): void
    {
        $this->acquire(); // ждём свободный слот
        $callback();      // выполняем вызов API
    }
}

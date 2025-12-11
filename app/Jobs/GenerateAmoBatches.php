<?php

namespace App\Jobs;

use App\Models\TestContact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateAmoBatches implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $batchSize = 100;

    public function handle()
    {
        Log::info("AmoCRM: начинаю генерацию пачек...");

        TestContact::where('sent_to_amo', false)
            ->orderBy('id')
            ->chunk($this->batchSize, function ($chunk) {

                Log::info("Создаю Job на пачку из {$chunk->count()} контактов");

                SendAmoBatch::dispatch($chunk->toArray())
                    ->onQueue('amo');
            });

        Log::info("AmoCRM: генерация пачек завершена.");
    }
}

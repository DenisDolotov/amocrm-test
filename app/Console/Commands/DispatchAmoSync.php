<?php

namespace App\Console\Commands;

use App\Jobs\GenerateAmoBatches;
use Illuminate\Console\Command;

class DispatchAmoSync extends Command
{
    protected $signature = 'amo:dispatch';

    protected $description = 'Разбить контакты на пачки и добавить в очередь отправки в AmoCRM';

    public function handle()
    {
        GenerateAmoBatches::dispatch()->onQueue('amo');

        $this->info("Генерация пачек отправлена в очередь.");
    }
}

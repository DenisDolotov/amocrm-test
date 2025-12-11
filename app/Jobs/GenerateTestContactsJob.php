<?php

namespace App\Jobs;

use App\Models\TestContact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Faker\Factory as Faker;

class GenerateTestContactsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $total;
    protected int $batchSize;

    public function __construct(int $total = 100000, int $batchSize = 1000)
    {
        $this->total = $total;
        $this->batchSize = $batchSize;
    }

    public function handle()
    {
        $faker = Faker::create();

        for ($i = 0; $i < $this->total; $i += $this->batchSize) {
            $contacts = [];

            for ($j = 0; $j < $this->batchSize; $j++) {
                $contacts[] = [
                    'name' => $faker->name,
                    'phones' => json_encode([$faker->phoneNumber, $faker->phoneNumber]),
                    'emails' => json_encode([$faker->safeEmail, $faker->safeEmail]),
                    'sent_to_amo' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            TestContact::insert($contacts);
            usleep(10000); // пауза, чтобы база не перегружалась
        }
    }
}

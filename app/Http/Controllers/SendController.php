<?php

namespace App\Http\Controllers;

use App\Models\TestContact;
use App\Services\Rabbit\RabbitMQService;

class SendController extends Controller
{
    public function send(RabbitMQService $mq)
    {
        TestContact::where('sent_to_amo', false)
            ->orderBy('id')
            ->chunk(100, function ($chunk) use ($mq) {

                // Формируем DTO пачки
                $batch = [];

                foreach ($chunk as $c) {
                    $batch[] = [
                        'id'     => $c->id,
                        'name'   => $c->name,
                        'phones' => $c->phones ?? [],
                        'emails' => $c->emails ?? [],
                    ];
                }

                // Публикуем одну пачку в очередь
                $mq->publish([
                    'type'     => 'contacts_batch',
                    'contacts' => $batch,
                ]);
            });

        return response()->json([
            'message' => 'Пачки поставлены в очередь RabbitMQ'
        ]);
    }
}

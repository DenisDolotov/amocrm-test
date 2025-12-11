<?php

namespace App\Console\Commands;

use App\Models\TestContact;
use App\Services\Amo\AmoApiService;
use App\Services\Amo\AmoRateLimiter;
use App\Services\Rabbit\RabbitMQService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use AmoCRM\Collections\ContactsCollection;
use AmoCRM\Collections\CustomFieldsValuesCollection;
use AmoCRM\Models\ContactModel;
use AmoCRM\Models\CustomFieldsValues\MultitextCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\MultitextCustomFieldValueCollection;
use AmoCRM\Models\CustomFieldsValues\ValueModels\MultitextCustomFieldValueModel;

class AmoConsumer extends Command
{
    protected $signature = 'amo:consume';
    protected $description = 'Consume contact batches from RabbitMQ and send them to AmoCRM';

    public function handle(
        RabbitMQService $mq,
        AmoApiService $amo,
        AmoRateLimiter $rateLimiter
    ) {
        $this->info("AmoConsumer started. Waiting for messages...");

        $mq->consume(function ($data) use ($amo, $rateLimiter) {
            if (!isset($data['type']) || $data['type'] !== 'contacts_batch') {
                return; // пропускаем неизвестные сообщения
            }

            $batch = $data['contacts'];
            $this->
            processBatch($batch, $amo, $rateLimiter);
        });
    }

    private function processBatch(array $incoming, AmoApiService $amo, AmoRateLimiter $limiter)
    {

        Log::info("=== Batch start. Count: " . count($incoming));

        try {
            $collection = new ContactsCollection();

            foreach ($incoming as $item) {

                $model = new ContactModel();
                $model->setName($item['name']);

                $fields = new CustomFieldsValuesCollection();

                // PHONE
                if (!empty($item['phones'])) {
                    $phoneField = new MultitextCustomFieldValuesModel();
                    $phoneField->setFieldCode('PHONE');

                    $values = new MultitextCustomFieldValueCollection();
                    foreach ($item['phones'] as $p) {
                        $values->add((new MultitextCustomFieldValueModel())->setValue($p));
                    }
                    $phoneField->setValues($values);
                    $fields->add($phoneField);
                }

                // EMAIL
                if (!empty($item['emails'])) {
                    $emailField = new MultitextCustomFieldValuesModel();
                    $emailField->setFieldCode('EMAIL');

                    $values = new MultitextCustomFieldValueCollection();
                    foreach ($item['emails'] as $e) {
                        $values->add((new MultitextCustomFieldValueModel())->setValue($e));
                    }
                    $emailField->setValues($values);
                    $fields->add($emailField);
                }

                $model->setCustomFieldsValues($fields);

                $collection->add($model);
            }



            // Rate limiter — обеспечивает не более 7 запросов/сек
            $limiter->limit(function () use ($amo, $collection) {
                 $amo->sendContacts($collection);
            });

//            Log::info("После отправки в AmoCRM. Result = " . $result);

            // Помечаем как отправленные в БД
            $ids = array_column($incoming, 'id');
            TestContact::whereIn('id', $ids)->update(['sent_to_amo' => true]);

            Log::info("Отправлено в AmoCRM: " . count($incoming) . " контактов.");

        } catch (\Throwable $e) {
            Log::error("Ошибка отправки пачки в AmoCRM: " . $e->getMessage());
        }
    }
}

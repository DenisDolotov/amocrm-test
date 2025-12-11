<?php

namespace App\Jobs;

use AmoCRM\Collections\ContactsCollection;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\MultitextCustomFieldValueCollection;
use App\Services\Amo\AmoApiService;
use App\Services\Amo\AmoRateLimiter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Bus\Dispatchable;
use AmoCRM\Models\ContactModel;
use AmoCRM\Collections\CustomFieldsValuesCollection;

use AmoCRM\Models\CustomFieldsValues\MultitextCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\ValueModels\MultitextCustomFieldValueModel;


class SendAmoRequest implements ShouldQueue
{
    use Dispatchable,InteractsWithQueue, Queueable, SerializesModels;

    public array $batch;

    /**
     * @param array $batch — пачка контактов
     */
    public function __construct(array $batch)
    {
        $this->batch = $batch;
    }

    public function handle(AmoApiService $amo, AmoRateLimiter $limiter)
    {
        try {
            $limiter->acquire();

            // превращаем batch → ContactsCollection
            $collection = new ContactsCollection();

            foreach ($this->batch as $item) {

                $contact = new ContactModel();
                $contact->setName($item['name']);

                $fields = new CustomFieldsValuesCollection();

                // PHONE
                if (!empty($item['phones'])) {
                    $phoneField = new MultitextCustomFieldValuesModel();
                    $phoneField->setFieldCode('PHONE');

                    $vals = new MultitextCustomFieldValueCollection();
                    foreach ($item['phones'] as $p) {
                        $vals->add(
                            (new MultitextCustomFieldValueModel())->setValue($p)
                        );
                    }
                    $phoneField->setValues($vals);
                    $fields->add($phoneField);
                }

                // EMAIL
                if (!empty($item['emails'])) {
                    $emailField = new MultitextCustomFieldValuesModel();
                    $emailField->setFieldCode('EMAIL');

                    $vals = new MultitextCustomFieldValueCollection();
                    foreach ($item['emails'] as $e) {
                        $vals->add(
                            (new MultitextCustomFieldValueModel())->setValue($e)
                        );
                    }
                    $emailField->setValues($vals);
                    $fields->add($emailField);
                }

                $contact->setCustomFieldsValues($fields);

                $collection->add($contact);
            }

            // отправляем через AmoApiService, который уже работает с SDK
            $result = $amo->sendContacts($collection);

            Log::info("AmoCRM: отправлено " . count($this->batch) . " контактов", [
                'result' => $result
            ]);

        } catch (\Throwable $e) {

            Log::error("AmoCRM SendAmoRequest error", [
                'message' => $e->getMessage(),
                'batch'   => $this->batch,
            ]);

            // повторная попытка — разрешено
            $this->release(3);
        }
    }
}

<?php

namespace App\Services\Amo;

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Collections\ContactsCollection;
use League\OAuth2\Client\Token\AccessToken;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\ResponseInterface;

class AmoApiService
{
    protected AmoCRMApiClient $client;

    public function __construct()
    {
        $config = config('amo');

        $client = new AmoCRMApiClient(
            $config['client_id'],
            $config['client_secret'],
            $config['redirect_uri']
        );

        $token = new AccessToken([
            'access_token' => $config['long_token'],
            'expires'      => time() + 36000,
        ]);

        $client->setAccessToken($token)
            ->setAccountBaseDomain($config['subdomain'] . '.amocrm.ru');

        $client
            ->setCheckHttpStatusCallback(
                function (ResponseInterface $response, $decodedBody) {
                    if ($response->getStatusCode() === 204) {
                        return true;
                    }

                    #Log::info('Response: ', $decodedBody);
                }
            );

        $this->client = $client;
    }

    /**
     * Отправка пачки контактов через SDK
     */
    public function sendContacts(ContactsCollection $collection)
    {
        Log::info("Начата отправка в Amo");
        try {
            return $this->client->contacts()->add($collection);
        } catch (\Throwable $e) {
            Log::error("AmoApiService sendContacts error", [
                'message' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}

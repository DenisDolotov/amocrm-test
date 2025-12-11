<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateTestContactsJob;
use Illuminate\Http\Request;
use App\Models\TestContact;
use App\Jobs\SendAmoRequest;

class AmoController extends Controller
{
    // Главная страница: отображаем количество тестовых контактов
    public function index()
    {
        $count = TestContact::count();
        return view('amo.index', compact('count'));
    }

    // Создание тестовых записей в БД
    public function generateContacts(Request $request)
    {
        // Ставим Job на выполнение
        GenerateTestContactsJob::dispatch(100000, 1000);

        return redirect()->back()->with('message', 'Генерация 100000 тестовых контактов запущена!');
    }

    public function createDuplicates(Request $request)
    {
        $totalDuplicates = $request->input('count', 1000); // количество дубликатов
        $allIds = TestContact::pluck('id')->toArray();

        for ($i = 0; $i < $totalDuplicates; $i++) {
            $sourceId = $allIds[array_rand($allIds)];
            $targetId = $allIds[array_rand($allIds)];

            if ($sourceId === $targetId) continue; // не дублируем сам с собой

            $source = TestContact::find($sourceId);
            $target = TestContact::find($targetId);

            $phones = $target->phones; // уже массив
            $emails = $target->emails; // уже массив

            if (rand(0,1) === 0) {
                // копируем случайный телефон
                $phones[0] = $source->phones[0];
            } else {
                // копируем случайный email
                $emails[0] = $source->emails[0];
            }

            $target->phones = $phones;
            $target->emails = $emails;
            $target->save();
        }

        return response()->json(['message' => "$totalDuplicates дубликатов созданы"]);
    }

    // Отправка контактов из БД в AmoCRM через очередь
    public function sendContacts(Request $request)
    {
        // Берем до 100 контактов, которые еще не отправлялись
        $contacts = TestContact::where('sent_to_amo', false)->limit(100)->get();

        if ($contacts->isEmpty()) {
            return response()->json(['message' => 'Нет новых контактов для отправки']);
        }

        // Преобразуем в массив для джобы
        $payload = $contacts->map(function($contact) {
            return [
                'id' => $contact->id,
                'name' => $contact->name,
                'phones' => $contact->phones, // массив
                'emails' => $contact->emails, // массив
            ];
        })->toArray();

        // Отправляем в очередь
        SendAmoRequest::dispatch($payload);

        return response()->json([
            'message' => count($payload) . ' контактов поставлены в очередь для отправки в AmoCRM'
        ]);
    }


    // Поиск дублей (пока заглушка)
    public function findDuplicates(Request $request)
    {
        // Реализуем позже
        return response()->json(['message' => 'Поиск дублей запущен!']);
    }

}

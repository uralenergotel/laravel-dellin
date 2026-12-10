<?php

declare(strict_types=1);

namespace SergeevPasha\Dellin\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use SergeevPasha\Dellin\Http\Requests\DellinQueryCityRequest;
use SergeevPasha\Dellin\Http\Requests\DellinQueryStreetRequest;
use SergeevPasha\Dellin\Libraries\DellinClient;

class DellinController
{
    /**
     * Dellin Client Instance.
     *
     * @var \SergeevPasha\Dellin\Libraries\DellinClient
     */
    private DellinClient $client;

    public function __construct(DellinClient $client)
    {
        $this->client = $client;
    }

    /**
     * Query City.
     *
     * @param \SergeevPasha\Dellin\Http\Requests\DellinQueryCityRequest $request
     *
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function queryCity(DellinQueryCityRequest $request): JsonResponse
    {
        $data = $this->client->findCity($request->query('query'));
        $response = $this->responseOrFail($data, 'cities');
        return response()->json($response);
    }

    /**
     * Check if required key is isset and fail if not
     *
     * @param array $data
     * @param string|null $key
     *
     * @return array
     * @throws \Exception
     */
    public function responseOrFail(array $data, string $key = null): array
    {
        $response = [];
        if ($key) {
            if (!isset($data[$key])) {
                // Деловые отвечают 200 с errors, например на город без терминала или с устаревшим id
                if (isset($data['errors'])) {
                    throw ValidationException::withMessages($this->errorMessages($data['errors']));
                }
                throw new Exception("Dellin API response has no \"$key\"");
            }
            $response['data'] = $data[$key];
        } else {
            $response['data'] = $data;
        }
        return $response;
    }

    /**
     * Query Street.
     *
     * @param int $city
     * @param \SergeevPasha\Dellin\Http\Requests\DellinQueryStreetRequest $request
     *
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function queryStreet(int $city, DellinQueryStreetRequest $request): JsonResponse
    {
        $data = $this->client->findCityStreet($city, $request->query('query'));
        $response = $this->responseOrFail($data, 'streets');
        return response()->json($response);
    }

    /**
     * Ошибки Деловых сообщениями валидации. Формат неоднородный: строка, в v1 поле => текст
     * (`{"cityid": "Объект не найден"}`), в v2 список с code, title, detail и fields, где
     * любого из них может не быть.
     *
     * @param mixed $errors
     *
     * @return array<string|int, string>
     */
    private function errorMessages($errors): array
    {
        if (!is_array($errors)) {
            $errors = ['dellin' => (string) $errors];
        }
        $messages = [];
        foreach ($errors as $index => $error) {
            if (is_array($error)) {
                $fields = implode(',', array_filter((array) ($error['fields'] ?? []), 'is_string'));
                $detail = trim((string) ($error['detail'] ?? $error['title'] ?? ''), '.');
                $text = trim($fields . ($fields !== '' && $detail !== '' ? ' - ' : '') . $detail);
                $index = $error['code'] ?? $index;
            } else {
                $text = trim((string) $error, '.');
            }
            $messages[$index] = 'Деловые Линии: ' . ($text !== '' ? $text : 'неизвестная ошибка') . '.';
        }
        return $messages;
    }
}

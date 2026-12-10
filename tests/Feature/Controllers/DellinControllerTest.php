<?php

declare(strict_types=1);

namespace SergeevPasha\Dellin\Tests\Feature\Controllers;

use Mockery;
use Exception;
use Illuminate\Http\JsonResponse;
use SergeevPasha\Dellin\Tests\TestCase;
use Illuminate\Validation\ValidationException;
use SergeevPasha\Dellin\Libraries\DellinClient;
use SergeevPasha\Dellin\Http\Controllers\DellinController;
use SergeevPasha\Dellin\Http\Requests\DellinQueryCityRequest;
use SergeevPasha\Dellin\Http\Requests\DellinQueryStreetRequest;

class DellinControllerTest extends TestCase
{
    /**
     * Default Response.
     *
     * @var array
     */
    protected array $defaultResponse = [
        'cities' => 'text',
        'streets' => 'text',
    ];

    /**
     * Controller.
     *
     * @var \SergeevPasha\Dellin\Http\Controllers\DellinController
     */
    protected DellinController $controller;

    /**
     * Set Up requirements.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $client = Mockery::mock(DellinClient::class);
        $client->shouldReceive('findCity')->andReturn($this->defaultResponse);
        $client->shouldReceive('findCityStreet')->andReturn($this->defaultResponse);
        $this->app->instance(DellinClient::class, $client);
        $this->controller = $this->app->make(DellinController::class);
    }

    public function testResponseOrFail()
    {
        $request = [
            'value' => 'text',
        ];
        $expected = [
            'data' => 'text'
        ];
        $result = $this->controller->responseOrFail($request, 'value');
        $this->assertEqualsCanonicalizing($expected, $result);
        $result = $this->controller->responseOrFail($request);
        $this->assertEqualsCanonicalizing($expected, $result['data']);
        $this->expectException(Exception::class);
        $this->controller->responseOrFail([], 'text');
    }

    public function testQueryCity()
    {
        $request = new DellinQueryCityRequest([
            'query' => 'string',
        ]);
        $method = $this->controller->queryCity($request);
        $this->assertInstanceOf(JsonResponse::class, $method);
    }

    public function testResponseOrFailReadsEveryShapeOfDellinErrors()
    {
        $shapes = [
            'v1'      => [
                ['errors' => ['cityid' => 'Объект не найден']],
                ['cityid' => ['Деловые Линии: Объект не найден.']],
            ],
            'string'  => [['errors' => 'Unauthorized'], ['dellin' => ['Деловые Линии: Unauthorized.']]],
            'list v2' => [
                ['errors' => [['code' => 717001, 'title' => 'Заказ не найден']]],
                [717001 => ['Деловые Линии: Заказ не найден.']],
            ],
            'empty'   => [['errors' => [['code' => 1]]], [1 => ['Деловые Линии: неизвестная ошибка.']]],
        ];
        foreach ($shapes as $name => [$data, $expected]) {
            try {
                $this->controller->responseOrFail($data, 'streets');
                $this->fail("$name: no exception");
            } catch (ValidationException $exception) {
                $this->assertSame($expected, $exception->errors(), $name);
            }
        }
    }

    public function testQueryStreet()
    {
        $request = new DellinQueryStreetRequest([
            'query' => 'string',
        ]);
        $method = $this->controller->queryStreet(1, $request);
        $this->assertInstanceOf(JsonResponse::class, $method);
    }
}

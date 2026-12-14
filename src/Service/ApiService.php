<?php

namespace App\Service;

use RetailCrm\Api\Client;
use RetailCrm\Api\Factory\SimpleClientFactory;
use RetailCrm\Api\Model\Entity\Orders\Order;
use RetailCrm\Api\Model\Filter\Orders\OrderFilter;
use RetailCrm\Api\Model\Request\Orders\OrdersEditRequest;
use RetailCrm\Api\Model\Request\Orders\OrdersRequest;
use RetailCrm\Api\Model\Response\Orders\OrdersCreateResponse;

class ApiService
{
    private Client $client;

    public function __construct(string $apiUrl, string $apiKey)
    {
        $this->client = SimpleClientFactory::createClient($apiUrl, $apiKey);
    }

    public function getOrderById($id): ?Order
    {
        $request = new OrdersRequest();
        $filter = new OrderFilter();
        $filter->ids = [$id];
        $request->filter = $filter;
        $response = $this->client->orders->list($request);
        $orders = $response->orders ?? [];

        return array_shift($orders);
    }

    public function setDimensions(Order $order, array $dimensionsArray): OrdersCreateResponse
    {
        $request = new OrdersEditRequest();
        $request->by = 'id';
        $request->site = $order->site;

        $order->length = $dimensionsArray[0];
        $order->width = $dimensionsArray[1];
        $order->height = $dimensionsArray[2];

        $request->order = $order;

        return $this->client->orders->edit($order->id, $request);
    }
}

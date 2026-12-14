<?php

namespace App\Controller;

use App\Service\ApiService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class HomeController extends AbstractController
{
    public function index(Request $request, ApiService $apiService, LoggerInterface $logger): Response
    {
        $id = $request->get('id');

        $logger->info('Incoming request', [
            'method' => $request->getMethod(),
            'path' => $request->getPathInfo(),
            'id' => $id,
        ]);

        if (!$id) {
            return new Response('Id is missing');
        }

        $order = $apiService->getOrderById($id);

        if ($order === null) {
            return new Response('Order is null');
        }

        $itemDimensions = [];

        foreach ($order->items ?? [] as $item) {
            $itemDimensions[$item->id] = $this->parseDimensions($item->offer->displayName ?? '', $logger);
        }

        $itemDimensions = array_filter($itemDimensions);
        $lastItemDimensions = end($itemDimensions);

        if ($lastItemDimensions === false) {
            return new Response('No dimensions');
        }

        $response = $apiService->setDimensions($order, $lastItemDimensions);

        if (isset($response->success)) {
            return new Response((string) $response->success);
        }

        return new Response('No dimensions');
    }

    private function parseDimensions(string $productName, LoggerInterface $logger): ?array
    {
        $parts = explode('(', $productName, 3);
        $dimensions = isset($parts[1]) ? explode('x', $parts[1]) : [];

        if (count($dimensions) < 3) {
            $logger->error('Dimensions not parsed in product name', ['product_name' => $productName]);

            return null;
        }

        foreach ($dimensions as $key => $dimension) {
            $dimensions[$key] = (int) $dimension;
        }

        return $dimensions;
    }
}

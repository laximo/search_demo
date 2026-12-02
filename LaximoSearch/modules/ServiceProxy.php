<?php

namespace LaximoSearch\modules;

use GuzzleHttp\Psr7\Response;
use Laximo\Search\Config;
use Laximo\Search\Request;
use Laximo\Search\SearchService;
use Laximo\Search\responseObjects\UsOfferPageResponse;
use LaximoSearch\controllers\Controller;

class ServiceProxy extends SearchService
{
    /**
     * @var Controller
     */
    private $controller;

    public function __construct(Config $config, Controller $controller)
    {
        parent::__construct($config);
        $this->controller = $controller;
    }

    protected function query(Request $request)
    {
        $this->controller->requestText[] = $request->getMethod() . ': ' . $this->config->getServiceUrl() . $this->getUrl($request);

        return parent::query($request);
    }

    protected function getResponseObject(Request $request, Response $response)
    {
        $responseObject = parent::getResponseObject($request, $response);
        $body = (string)$response->getBody();
        $this->controller->responseText[] = $body;
        $this->storeOfferDetailsIndexed($responseObject, $body);

        return $responseObject;
    }

    /**
     * UsOffer does not map detailsIndexed, so keep it from the raw offer/list payload.
     *
     * @param mixed $responseObject
     */
    private function storeOfferDetailsIndexed($responseObject, string $body): void
    {
        if (!$responseObject instanceof UsOfferPageResponse || !property_exists($this->controller, 'offerDetailsIndexed')) {
            return;
        }

        $payload = json_decode($body, true);
        if (!is_array($payload) || !isset($payload['data']) || !is_array($payload['data'])) {
            return;
        }

        foreach ($payload['data'] as $row) {
            if (!is_array($row) || !isset($row['id']) || !array_key_exists('detailsIndexed', $row) || $row['detailsIndexed'] === null) {
                continue;
            }

            $this->controller->offerDetailsIndexed[(int)$row['id']] = (int)$row['detailsIndexed'];
        }
    }

}
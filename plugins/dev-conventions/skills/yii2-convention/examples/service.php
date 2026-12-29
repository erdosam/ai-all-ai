<?php

namespace put\name\space;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use Yii;
use yii\base\BaseObject;
use yii\base\Exception;

class ServiceName extends BaseObject
{
    public $baseUrl;
    private $client;

    public function __construct(private OtherService $otherService, $config = [])
    {
        parent::__construct($config);
        $this->client = new Client([
            "http_errors" => true,
            "base_uri" => $this->baseUrl, // base url can be obtained from $config too, not necesarily from class attributes
            // can have other configs
        ]);
    }

    public function fetchSomethingFromVendor($params)
    {
        // Every method returning a vendor result returns the same 3-tuple:
        // [bool $success, mixed $result, int $statusCode].
        $statusCode = 500;
        // Most of request is like the following
        try {
            $response = $this->client->post('/some/path/to/fetch', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    // add other header if required
                ],
                'json' => $params, // or `body` depends on the vendor doc
            ]);
            $data = $this->validateResponse($response);
            return [true, $data, $response->getStatusCode()];
        } catch (BadResponseException $exc) {
            // The vendor answered with 4xx/5xx: $response was never assigned,
            // the status code comes off the exception's response.
            $statusCode = $exc->getResponse()->getStatusCode();
            $errMessage = $exc->getMessage();
        } catch (\Exception $exc) {
            // Never reached the vendor (connection, timeout, bad json, ...),
            // so there is no vendor status code to report.
            $errMessage = $exc->getMessage();
        }
        Yii::error($errMessage, "service");

        return [false, $errMessage, $statusCode];
    }

    private function validateResponse($response)
    {
        $rawJsonBody = $response->getBody()->getContents();
        $map = json_decode($rawJsonBody, true);
        Yii::info($map, "tooti");
        return $map;
    }
}
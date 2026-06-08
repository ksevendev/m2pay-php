<?php

namespace M2Pay\Endpoints;

use M2Pay\Client;

abstract class Endpoint
{
    /**
     * @var string
     */
    const POST = 'POST';
    /**
     * @var string
     */
    const GET = 'GET';
    /**
     * @var string
     */
    const PUT = 'PUT';
    /**
     * @var string
     */
    const DELETE = 'DELETE';

    /**
     * @var \M2Pay\Client
     */
    protected $client;

    /**
     * @param \M2Pay\Client $client
     */
    public function __construct(Client $client)
    {
        $this->client = $client;
    }
}

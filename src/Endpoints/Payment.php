<?php

namespace M2Pay\Endpoints;

use M2Pay\Client;
use M2Pay\Routes;
use M2Pay\Endpoints\Endpoint;

class Payment extends Endpoint
{

    /**
     * @return \ArrayObject
     */
    public function get()
    {
        return $this->client->request(
            self::POST,
            Routes::payment()->base()
        );
    }

    /**
     * @return \ArrayObject
     */
    public function status()
    {
        return $this->client->request(
            self::POST,
            Routes::payment()->status()
        );
    }


}

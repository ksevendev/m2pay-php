<?php

namespace M2Pay;

use M2Pay\Anonymous;

class Routes
{

    /**
     * @return \M2Pay\Anonymous
     */
    public static function payment()
    {
        $anonymous = new Anonymous();

        $anonymous->base = static function () {
            return '/pix/charge';
        };

        $anonymous->status = static function () {
            return "status";
        };

        return $anonymous;
    }

}

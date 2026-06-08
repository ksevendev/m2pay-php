<?php

namespace M2Pay;

class RequestHandler
{
    /**
     * @param array $options
     * @param string $apiKey
     *
     * @return array
     */
    public static function bindApiKeyToBasicAuth(array $options, $secret_key, $public_key, $callback_url = null)
    {

        $serverIp = self::getServerOutgoingIp();

        $options['headers'] =  [
            "Authorization"     => "Bearer " . $secret_key,
            "X-Requested-With"  => "XMLHttpRequest",
            "X-Public-Token"    => $public_key,
            "X-Forwarded-For"   => $serverIp,
            "X-Real-IP"         => $serverIp,
        ];

        if ($callback_url) {
            $options['headers']['X-Callback-Url'] =  $callback_url;
        }

        return $options;
    }

    private static function getServerOutgoingIp() 
    {
        try {
            $ch = curl_init('https://api.ipify.org');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 3 // Timeout curto para não travar a experiência do usuário se a API cair
            ]);
            $ip = curl_exec($ch);
            curl_close($ch);
            
            if ($ip && filter_var($ip, FILTER_VALIDATE_IP)) {
                return trim($ip);
            }
        } catch (Exception $e) {
            // Silencia falhas externas
        }
        
        return $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
    }

}

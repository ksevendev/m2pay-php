<?php

namespace M2Pay;

use M2Pay\Config;
use M2Pay\M2Pay;
use M2Pay\Logger;
use M2Pay\RequestHandler;
use M2Pay\ResponseHandler;

use M2Pay\Exceptions\InvalidJsonException;

use M2Pay\Endpoints\Payment;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ClientException;

class Client 
{
    /**
     * @var string Chave Secreta da API
     */
    private static $secretKey;

    /**
     * @var string Chave publica da API
     */
    private static $publicKey;

    /**
     * @var string Callback
     */
    private static $callbackUrl;

    /**
     * @var string Base URI da API
     */
    private static $baseUri;

    /**
     * @var string Header usado para identificar requisições da aplicação
     */
    private static $M2PayUserAgentHeader;

    /**
     * @var \GuzzleHttp\Client
     */
    private $http;

    /**
     * @var string Chave Secreta da API
     */
    private $secret_key;

    /**
     * @var string Chave publica da API
     */
    private $public_key;

    /**
     * @var string Callback
     */
    private $callback_url;

    /**
     * @var \M2Pay\Endpoints\Payment
     */
    private $payment;

    /**
     * @var Logger
     */
    private $logger;

    /**
     * Construtor da classe Client
     *
     * @param string $secret_key
     * @param string $public_key
     * @param string $callback_url
     * 
     * @param array|null $extras Configurações adicionais
     */
    public function __construct(string $secret_key, string $public_key, string $callback_url = null, array $extras = null)
    {

        // Configuração do Logger
        $this->logger = new Logger('M2PayClient');
        $this->logger->info('Client iniciado.');

        // Carrega as configurações
        $getConfig = Config::getInstance();

        $config = [ 
            'secret_key' => $secret_key,
            'public_key' => $public_key,
            'callback_url' => $callback_url,
            'base_url' => $getConfig->baseURL,
            'userAgent' => $getConfig->userAgent,
        ];

        // Define valores estáticos a partir da configuração
        self::$secretKey = $config['secret_key'];
        self::$publicKey = $config['public_key'];
        self::$callbackUrl = $config['callback_url'];
        
        $this->secret_key = self::$secretKey; 
        $this->public_key = self::$publicKey;
        $this->callback_url = self::$callbackUrl;

        self::$baseUri = rtrim($config['base_url'], '/'); // Garante a barra no final
        self::$M2PayUserAgentHeader = $config['userAgent'];


        // Garante que a URL base comece com HTTPS e termine com "/api/"
        if (!str_starts_with(self::$baseUri, 'https://')) {
            self::$baseUri = str_replace('http://', 'https://', self::$baseUri);
        }

        // Se a URL não terminar com "/api/", adiciona automaticamente
        if (!str_ends_with(self::$baseUri, '/api/')) {
            self::$baseUri = rtrim(self::$baseUri, '/') . '/api/';
        }

        // Inicializa as opções do HttpClient
        $options = [
            'base_uri' => self::$baseUri,
            'verify'   => false, // ⚠ Desativa verificação SSL (útil para testes, mas ative em produção)
        ];

    
        if (!is_null($extras)) {
            $options = array_merge($options, $extras);
        }

        $userAgent = isset($options['headers']['User-Agent']) ? $options['headers']['User-Agent'] : '';

        $options['headers'] =  [
            "Content-Type"          => "application/json",
            "Accept"                => "application/json",
            "Authorization"         => "Bearer " . $secret_key,
            "X-Requested-With"      => "XMLHttpRequest",
            "X-Public-Token"        => $public_key,
            "X-Forwarded-For"       => $serverIp,
            "X-Real-IP"             => $serverIp,
            "User-Agent"            => $this->addUserAgentHeaders($userAgent),
            "X-M2Pay-User-Agent"  => self::$M2PayUserAgentHeader,
        ];
    
        $domain = $_SERVER['HTTP_HOST'];
        if ($domain) {
            $options['headers']['domain'] = $domain; 
        }
    
        // Tenta inicializar o HttpClient com HTTPS
        try {
            $this->http = new HttpClient($options);
            // Se funcionar com HTTPS, continue
        } catch (\Exception $exception) {
            // Se falhar com HTTPS, tenta com HTTP
            $httpUri = str_replace("https://", "http://", self::$baseUri); // Altera para HTTP
            $options['base_uri'] = $httpUri;  // Atualiza para HTTP
    
            // Tenta novamente com HTTP
            $this->http = new HttpClient($options);
        }
    
        // Inicializa os outros componentes
        $this->payment = new Payment($this);
    }    

    /**
     * @param string $method
     * @param string $uri
     * @param array $options
     *
     * @throws \M2Pay\Exceptions\M2PayException
     * @return \ArrayObject
     *
     * @psalm-suppress InvalidNullableReturnType
     */
    public function request($method, $uri, $options = [])
    {
        try {
            $response = $this->http->request(
                $method,
                $uri,
                RequestHandler::bindApiKeyToBasicAuth(
                    $options,
                    $this->secret_key,
                    $this->public_key,
                    $this->callback_url,
                )
            );
    
            $this->logger->info("Respostas recebidas: ", [
                'response' => $response,
                'body' => (string)$response->getBody(),
            ]);
    
            return ResponseHandler::success((string)$response->getBody());
        } catch (InvalidJsonException $exception) {
            $this->logger->error("1 - Erro na requisição: " . $exception->getMessage());
            throw $exception;
        } catch (ClientException $exception) {
            $this->logger->error("2 - Erro na requisição: " . $exception->getMessage());
            ResponseHandler::failure($exception);
        } catch (\Exception $exception) {
            $this->logger->error("3 - Erro na requisição: " . $exception->getMessage());
            throw $exception;
        }
    }

    /**
     * @return string
     */
    public function getSecretKey()
    {
        return $this->secret_key;
    }

    /**
     * @return string
     */
    public function getPublicKey()
    {
        return $this->public_key;
    }

    /**
     * @return string
     */
    public function getUrl()
    {
        return str_replace("api/", "", self::$baseUri);
    }

    /**
     * @return string
     */
    public function getUrlBase()
    {
        return self::$baseUri;
    }

    /**
     * Build an user-agent string to be informed on requests
     *
     * @param string $customUserAgent
     *
     * @return string
     */
    private function buildUserAgent($customUserAgent = '')
    {
        return trim(sprintf(
            '%s M2Pay-php/%s php/%s',
            $customUserAgent,
            M2Pay::VERSION,
            phpversion()
        ));
    }

    /**
     * Append new keys (the default and M2Pay) related to user-agent
     *
     * @param string $customUserAgent
     * @return string
     */
    private function addUserAgentHeaders($customUserAgent = '')
    {
        return $this->buildUserAgent($customUserAgent);
    }

    /**
     * @return \M2Pay\Endpoints\Payment
     */
    public function payment()
    {
        return $this->payment;
    }

}

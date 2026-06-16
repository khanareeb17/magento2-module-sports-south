<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Model\Request;

use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;

class CurlRequest
{
    /** @var CurlFactory */
    private $curlFactory;

    /**
     * @param CurlFactory $curlFactory
     */
    public function __construct(
        CurlFactory $curlFactory,
    ) {
        $this->curlFactory = $curlFactory;
    }

    /**
     * Make a POST request to the specified API endpoint
     *
     * @param String $apiEndpoint
     * @param array $params
     * @return Curl
     */
    public function makePostRequest(String $apiEndpoint, array $params): Curl
    {
        $curl = $this->curlFactory->create();
        $curl->post($apiEndpoint, $params);
        return $curl;
    }
}

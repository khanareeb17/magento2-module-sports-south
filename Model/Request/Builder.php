<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Model\Request;

use Magento\Framework\HTTP\Client\Curl;
use Psr\Log\LoggerInterface;
use AkStackPro\SportSouth\Model\Config;
use AkStackPro\SportSouth\Model\Request\CurlRequest;
use AkStackPro\SportSouth\Model\Response\Validator;
use Magento\Framework\Filesystem\Io\File;
use Magento\Framework\App\Filesystem\DirectoryList;
use AkStackPro\SportSouth\Model\Response\Parser;
use Magento\Framework\Stdlib\DateTime\DateTime;

class Builder
{
    public const REQUEST_TYPE_ON_HAND_INQUIRY = 'OnhandUpdate';

    public const REQUEST_TYPE_ON_HAND_INCREMENTAL_UPDATE = 'IncrementalOnhandUpdate';

    /**
     * @var Config
     */
    private $config;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var CurlRequest
     */
    private $curlRequest;

    /**
     * @var Validator
     */
    private $validator;

    /**
     * @var File
     */
    protected $file;

    /**
     * @var DirectoryList
     */
    protected $directoryList;

    /**
     * @var Parser
     */
    protected $parser;

    /**
     * @var DateTime
     */
    protected $dateTime;
    
    /**
     * Constructor for the Builder class.
     *
     * @param Config $config The configuration instance.
     * @param LoggerInterface $logger The logger instance.
     * @param CurlRequest $curlRequest The cURL instance.
     * @param Validator $validator The Validator instance.
     * @param File $file The file utility.
     * @param DirectoryList $directoryList The directory list utility.
     * @param Parser $parser The XML parser.
     * @param DateTime $dateTime
     */
    public function __construct(
        Config $config,
        LoggerInterface $logger,
        CurlRequest $curlRequest,
        Validator $validator,
        File $file,
        DirectoryList $directoryList,
        Parser $parser,
        DateTime $dateTime
    ) {
        $this->config = $config;
        $this->logger = $logger;
        $this->curlRequest = $curlRequest;
        $this->validator = $validator;
        $this->file = $file;
        $this->directoryList = $directoryList;
        $this->parser = $parser;
        $this->dateTime = $dateTime;
    }
   
    /**
     * Builds and executes an API request based on the specified request type.
     *
     * @param string      $requestType       The type of API request (e.g., self::REQUEST_TYPE_ON_HAND_INQUIRY).
     * @param string|null $sinceDate         The date from which to retrieve incremental updates (for certain request types).
     * @param int         $batchSize         The size of batches for processing data.
     *
     * @return bool|null Returns true on successful API request and data processing, false on validation failure, null if the request type is unsupported.
     * @throws \Exception If an error occurs during the API request or data processing.
     */
    public function requestBuilder(string $requestType, ?string $sinceDate = '', int $batchSize = 500): bool
    {
        $params = [
            'CustomerNumber' => $this->config->getCustomerNumber(),
            'UserName' => $this->config->getUserName(),
            'Password' => $this->config->getPassword(),
            'Source' => $this->config->getSource()
        ];
        $apiEndpoint = null;
        switch ($requestType) {
            case self::REQUEST_TYPE_ON_HAND_INQUIRY:
                $apiEndpoint = $this->config->getApiEndPoint() . "/" . self::REQUEST_TYPE_ON_HAND_INQUIRY;
                break;
            case self::REQUEST_TYPE_ON_HAND_INCREMENTAL_UPDATE:
                $apiEndpoint = $this->config->getApiEndPoint() . "/" . self::REQUEST_TYPE_ON_HAND_INCREMENTAL_UPDATE;
                $params['SinceDateTime'] = $sinceDate ? $sinceDate : $this->dateTime->date('Y-m-d');
                break;
        }
        if ($apiEndpoint === null) {
            return null;
        }
        try {
            $result = $this->curlRequest->makePostRequest($apiEndpoint, $params);
            if ($this->config->isDebugEnable()) {
                $this->logger->info('Request Status: ' . $result->getStatus());
                $this->logger->info('Request Type: ' . $requestType);
                $this->logger->info('Result: ' . $result->getBody());
            }
            $validator = $this->validator->execute($result);
            if ($validator->getData('valid')) {
                if ($requestType == self::REQUEST_TYPE_ON_HAND_INQUIRY) {
                    $this->parser->parseOnhandUpdate($result, $batchSize);
                }
                if ($requestType == self::REQUEST_TYPE_ON_HAND_INCREMENTAL_UPDATE) {
                    $this->parser->parseIncrementalOnhandUpdate($result, $batchSize);
                }
                return true;
            } else {
                $errorData = $validator->getData('error');
                $this->logger->error('Response validation failed.' . json_encode($errorData));
                return false;
            }
        } catch (\Exception $e) {
            $this->logger->error(
                $e->getMessage(),
                [
                    'File' => $e->getFile(),
                    'Line' => $e->getLine(),
                    'Trace' => $e->getTrace()
                ]
            );
        }
        return false;
    }
}

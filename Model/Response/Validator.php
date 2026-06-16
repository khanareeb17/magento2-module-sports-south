<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Model\Response;

use Magento\Framework\DataObject as Validate;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\HTTP\Client\Curl;
use Psr\Log\LoggerInterface;

class Validator
{
    public const HTTP_STATUS_OK = 200;

    /** @var DataObjectFactory  */
    private $dataObjectFactory;

    /** @var LoggerInterface  */
    private $logger;

    /**
     * @param DataObjectFactory $dataObjectFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        DataObjectFactory $dataObjectFactory,
        LoggerInterface $logger
    ) {
        $this->dataObjectFactory = $dataObjectFactory;
        $this->logger = $logger;
    }

    /**
     * Validate Sports South API result
     *
     * @param Curl $result
     * @return Validate
     */
    public function execute(Curl $result): Validate
    {
        $validate = $this->dataObjectFactory->create();
        $validate->setData('valid', false);
        if ($result->getStatus() === self::HTTP_STATUS_OK) {
            $validate->setData('valid', true);
        } else {
            $errorData = [
                'status' => $result->getStatus()
            ];
            $this->logger->error(
                'Sports South API result has the following issue.',
                $errorData
            );
            $validate->setData('error', $errorData);
        }
        return $validate;
    }
}

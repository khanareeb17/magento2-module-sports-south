<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\Encryption\EncryptorInterface;

class Config
{
    public const SPORTSOUTH_INVENTORY_API_ACTIVE = 'sports_south/sports_south_config/enabled';
    public const SPORTSOUTH_API_END_POINT = 'sports_south/sports_south_config/sports_south_inventory_endpoint';
    public const SPORTSOUTH_USERNAME = 'sports_south/sports_south_config/sports_south_username';
    public const SPORTSOUTH_CUSTOMERNUMBER = 'sports_south/sports_south_config/sports_south_customer_no';
    public const SPORTSOUTH_PASSWORD = 'sports_south/sports_south_config/sports_south_password';
    public const SPORTSOUTH_SOURCE = 'sports_south/sports_south_config/sports_south_source';
    public const SPORTSOUTH_BATCH_SIZE = 'sports_south/sports_south_config/sports_south_batch_size';
    public const SPORTSOUTH_API_DEBUG = 'sports_south/sports_south_config/debug';

    /** @var EncryptorInterface */
    protected $_encryptor;

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    /**
     * Config constructor.
     * @param ScopeConfigInterface $scopeConfig
     * @param EncryptorInterface $encryptor
     *
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        EncryptorInterface $encryptor
    ) {
        $this->_encryptor = $encryptor;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Return Sports South Module Active status
     *
     * @return bool
     * @throws \Exception
     */
    public function isActive(): bool
    {
        return (bool) $this->scopeConfig->getValue(
            self::SPORTSOUTH_INVENTORY_API_ACTIVE,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get Sports South API end point
     *
     * @return string
     */
    public function getApiEndPoint(): string
    {
        return (string) $this->scopeConfig->getValue(
            self::SPORTSOUTH_API_END_POINT,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get Username from configuration
     *
     * @return string
     */
    public function getUserName(): string
    {
        return (string) $this->scopeConfig->getValue(
            self::SPORTSOUTH_USERNAME,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get Customer Number from configuration
     *
     * @return string
     */
    public function getCustomerNumber(): string
    {
        return (string) $this->scopeConfig->getValue(
            self::SPORTSOUTH_CUSTOMERNUMBER,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get Password from configuration
     *
     * @return string
     */
    public function getPassword(): string
    {
        $passowrd = (String) $this->scopeConfig->getValue(
            self::SPORTSOUTH_PASSWORD,
            ScopeInterface::SCOPE_STORE
        );
        
        return $this->_encryptor->decrypt($passowrd);
    }

    /**
     * Get Source from configuration
     *
     * @return string
     */
    public function getSource(): string
    {
        return (string) $this->scopeConfig->getValue(
            self::SPORTSOUTH_SOURCE,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get Batch Size from configuration
     *
     * @return string
     */
    public function getBatchSize(): Int
    {
        return (Int) $this->scopeConfig->getValue(
            self::SPORTSOUTH_BATCH_SIZE,
            ScopeInterface::SCOPE_STORE
        );
    }
    
    /**
     * Check Debug Enable
     *
     * @return bool
     * @throws \Exception
     */
    public function isDebugEnable(): bool
    {
        return (bool) $this->scopeConfig->getValue(
            self::SPORTSOUTH_API_DEBUG,
            ScopeInterface::SCOPE_STORE
        );
    }
}

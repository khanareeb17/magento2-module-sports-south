<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Cron;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Psr\Log\LoggerInterface;
use AkStackPro\ImportInventory\Model\ImportInventory;
use AkStackPro\SportSouth\Model\Config;
use AkStackPro\SportSouth\Model\Request\Builder;

class CronBase
{
    /**
     * @var ImportInventory
     */
    protected $importInventory;

    /**
     * @var Config
     */
    protected $config;

    /**
     * @var DateTime
     */
    protected $dateTime;

    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * @var DirectoryList
     */
    protected $directoryList;

    /**
     * @var Builder
     */
    protected $builder;

    /**
     * InventorySync constructor.
     *
     * @param ImportInventory $importInventory
     * @param Config $config
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     * @param DirectoryList $directoryList
     * @param Builder $builder
     */
    public function __construct(
        ImportInventory $importInventory,
        Config $config,
        DateTime $dateTime,
        LoggerInterface $logger,
        DirectoryList $directoryList,
        Builder $builder
    ) {
        $this->importInventory = $importInventory;
        $this->config = $config;
        $this->dateTime = $dateTime;
        $this->logger = $logger;
        $this->directoryList = $directoryList;
        $this->builder = $builder;
    }

    /**
     * Execute the cron job.
     *
     * @param string $syncType The type of synchronization.
     * @param string|null $sinceDate The date since when to synchronize.
     * @return void
     */
    public function execute(string $syncType, ?string $sinceDate): void
    {
        if ($this->config->isActive()) {
            $this->logger->info("\n");
            $this->logger->info("Inventory Import Started: " . $this->dateTime->gmtDate());
            $this->syncInventory($syncType, $sinceDate);
            $this->logger->info("Inventory Import Ended: " . $this->dateTime->gmtDate());
        }
    }

    /**
     * Synchronize inventory based on the specified type and date.
     *
     * @param string $syncType The type of synchronization.
     * @param string|null $sinceDate The date since when to synchronize.
     * @return void
     */
    public function syncInventory(string $syncType, ?string $sinceDate): void
    {
        if ($syncType) {
            $varDirectory = $this->directoryList->getPath(DirectoryList::VAR_DIR);
            $subdirectory = 'sport_south';
            $importPath = $varDirectory . '/' . $subdirectory . '/';
            $batchSize = $this->config->getBatchSize();
            $response = $this->builder->requestBuilder($syncType, $sinceDate);
            if ($response == true) {
                $loggerMessages = $this->importInventory->import($importPath, $batchSize, '*', '*');
                $loggerString = implode("\n", $loggerMessages['message']);
                $this->logger->info($loggerString);
                if ($loggerString && $loggerString !== 'No file found to import.') {
                    $importLog = (string)$loggerMessages['stats'];
                }
            }
        }
    }
}

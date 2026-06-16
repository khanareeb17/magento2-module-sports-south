<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Console\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use AkStackPro\SportSouth\Model\Request\Builder;
use AkStackPro\SportSouth\Model\Config;
use Symfony\Component\Console\Formatter\OutputFormatterStyle;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\App\Filesystem\DirectoryList;
use AkStackPro\SportSouth\Logger\Logger;
use Psr\Log\LoggerInterface;
use AkStackPro\ImportInventory\Model\ImportInventory;

class UpdateInventoryCommand extends Command
{
    /**
     * @var Builder
     */
    private $builder;
   
    /**
     * @var Config
     */
    private $config;

    /**
     * @var DateTime
     */
    private $dateTime;

    /**
     * @var DirectoryList
     */
    protected $directoryList;

    /**
     * @var Logger
     */
    protected $logger;

    /**
     * @var LoggerInterface
     */
    protected $loggerinterface;

    /**
     * @var ImportInventory
     */
    private $importInventory;

    /**
     * Class Constructor.
     *
     * @param Builder $builder
     * @param Config $config
     * @param DateTime $dateTime
     * @param DirectoryList $directoryList
     * @param Logger $logger
     * @param LoggerInterface $loggerinterface
     * @param ImportInventory $importInventory
     */
    public function __construct(
        Builder $builder,
        Config $config,
        DateTime $dateTime,
        DirectoryList $directoryList,
        Logger $logger,
        LoggerInterface $loggerinterface,
        ImportInventory $importInventory
    ) {
        $this->builder = $builder;
        $this->config = $config;
        $this->dateTime = $dateTime;
        $this->directoryList = $directoryList;
        $this->logger = $logger;
        $this->loggerinterface = $loggerinterface;
        $this->importInventory = $importInventory;
        
        parent::__construct();
    }

    /**
     * Configures the command.
     */
    protected function configure()
    {
        $this->setName('asp:sportsouth:setinventory');
        $this->setDescription('Send cURL request to Sport South inventory API');
    }

    /**
     * Executes the command.
     *
     * @param InputInterface $input The input interface.
     * @param OutputInterface $output The output interface.
     * @return int The exit status.
     */
    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$this->config->isActive()) {
            $outputStyle = new OutputFormatterStyle('black', 'yellow', ['blink']);
            $output->getFormatter()->setStyle('fire', $outputStyle);
            
            return $output->writeln('<fire>The module is disabled. Please enable it to perform this action</>');
        }
        $outputStyle = new OutputFormatterStyle('green');
        $output->getFormatter()->setStyle('success', $outputStyle);

        $this->logger->info("\n");
        $this->logger->info("Inventory Import Started: " . $this->dateTime->gmtDate());
        $output->writeln('<success>Inventory Import Started: ' . $this->dateTime->gmtDate() . '</success>');
        $this->syncInventory();
        $this->logger->info("Inventory Import Ended: " . $this->dateTime->gmtDate());
        $output->writeln('<success>Inventory Import Ended: ' . $this->dateTime->gmtDate() . '</success>');
    }

   /**
     * Synchronize inventory data with Sport South.
     *
     * This function performs the following tasks:
     * 1. Sets the import directory path.
     * 2. Retrieves the batch size from the configuration.
     * 3. Makes an API request for on-hand updates in CSV format.
     * 4. Imports inventory data in batches and logs messages.
     * 5. Sends inventory import notifications when data is imported.
     *
     * @return void
     */
    public function syncInventory(): void
    {
        $varDirectory = $this->directoryList->getPath(DirectoryList::VAR_DIR);
        $subdirectory = 'sport_south';
        $importPath = $varDirectory . '/' . $subdirectory . '/';
        $batchSize = $this->config->getBatchSize();
        
        $response = $this->builder->requestBuilder('OnhandUpdate', $batchSize);
        if ($response == true) {
            $loggerMessages = $this->importInventory->import($importPath, $batchSize, '*', '*');
            $loggerString = implode("\n", $loggerMessages['message']);
            $this->logger->info($loggerString);

        //Send inventory import notification.
            if ($loggerString && $loggerString !== 'No file found to import.') {
                $importLog = (string)$loggerMessages['stats'];
            }
        }
    }
}

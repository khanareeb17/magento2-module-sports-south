<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Model\Response;

use Magento\Framework\HTTP\Client\Curl;
use Psr\Log\LoggerInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Io\File;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;

class Parser
{
    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * @var DirectoryList
     */
    protected $directorylist;

    /**
     * @var File
     */
    protected $file;

    /**
     * @var DateTime
     */
    protected $dateTime;

    /**
     * @var ProductFactory
     */
    protected $productFactory;

    /**
     * @var CollectionFactory
     */
    protected $productCollectionFactory;

    /**
     * Class Constructor
     * 
     * @param LoggerInterface $logger
     * @param DirectoryList $directorylist
     * @param File $file
     * @param DateTime $dateTime
     * @param ProductFactory $productFactory
     * @param CollectionFactory $productCollectionFactory
     */
    public function __construct(
        LoggerInterface $logger,
        DirectoryList $directorylist,
        File $file,
        DateTime $dateTime,
        ProductFactory $productFactory,
        CollectionFactory $productCollectionFactory
    ) {
        $this->logger = $logger;
        $this->directorylist = $directorylist;
        $this->file = $file;
        $this->dateTime = $dateTime;
        $this->productFactory = $productFactory;
        $this->productCollectionFactory = $productCollectionFactory;
      }

    /**
     * Parse an incremental on-hand update XML response and store the data in a CSV file.
     *
     * @param Curl $result The Curl response containing the XML data.
     * @param int $batchSize The size of each batch for processing.
     * @throws \Exception If an error occurs during parsing, file handling, or CSV creation.
     */
    public function parseIncrementalOnhandUpdate(Curl $result, int $batchSize = 500): void
    {
        try {
            $xmlContent = html_entity_decode($result->getBody());
            $xml = new \SimpleXMLElement($xmlContent);
            $varDirectory = $this->directorylist->getPath(DirectoryList::VAR_DIR);
            $subdirectory = 'sport_south';
            $subdirectoryPath = $varDirectory . '/' . $subdirectory;
            $this->file->checkAndCreateFolder($subdirectoryPath);
            $timestamp = $this->dateTime->gmtDate('Y-m-d_H-i-s');
            $fileName = 'onHandIncrementalSports_south_' . $timestamp . '.csv';
            $filePath = $subdirectoryPath . '/' . $fileName;
            $handle = fopen($filePath, 'w');
            fputcsv($handle, array('ItemNumber', 'QuantityAvailable'));
            foreach ($xml->NewDataSet->Onhand as $onhand) {
                $responseItemIDs[] = (string) $onhand->I;
                $responseItemQtys[(string) $onhand->I] = $onhand->Q;
            }
            $sportSouthIDBatchesSplitData = array_chunk($responseItemQtys, $batchSize, true);
            foreach ($sportSouthIDBatchesSplitData as $batchNumber => $batchRows) {
                $ssIdProductSkusCollection = $this->getProductSkuBySportsSouthID(array_keys($batchRows));
                if($ssIdProductSkusCollection){
                    foreach ($ssIdProductSkusCollection as $ssid => $productSku) {
                        $ssIdProductQty = isset($responseItemQtys[$ssid]) ? $responseItemQtys[$ssid] : 0;
                    fputcsv($handle, [$productSku, $ssIdProductQty]);
                    }
                }
            }
            fclose($handle);
        } catch (\Exception $e) {
            $this->logger->error(
                $e->getMessage(),
                [
                    'File' => $e->getFile(),
                    'Trace' => $e->getTrace()
                ]
            );
        }
    }

    /**
     * Parses the Sports South API response to update on-hand inventory.
     *
     * @param Curl $result The API response.
     * @param int  $batchSize The size of batches for processing data.
     *
     * @throws \Exception If an error occurs during the parsing and processing of the API response.
     */
    public function parseOnhandUpdate(Curl $result, int $batchSize = 500): void
    {
        try {
            $xmlContent = html_entity_decode($result->getBody());
            $xml = new \SimpleXMLElement($xmlContent);
            $varDirectory = $this->directorylist->getPath(DirectoryList::VAR_DIR);
            $subdirectory = 'sport_south';
            $subdirectoryPath = $varDirectory . '/' . $subdirectory;
            $this->file->checkAndCreateFolder($subdirectoryPath);
            $timestamp = $this->dateTime->gmtDate('Y-m-d_H-i-s');
            $fileName = 'onHandUpdate_Sports_south' . $timestamp . '.csv';
            $filePath = $subdirectoryPath . '/' . $fileName;
            $handle = fopen($filePath, 'w');
            fputcsv($handle, array('ItemNumber', 'QuantityAvailable'));
            foreach ($xml->NewDataSet->Table as $table) {
                $responseItemIDs[] = (string) $table->I;
                $responseItemQtys[(string) $table->I] = $table->Q;
            }
            $sportSouthIDBatchesSplitData = array_chunk($responseItemQtys, $batchSize, true);
            foreach ($sportSouthIDBatchesSplitData as $batchNumber => $batchRows) {
                $ssIdProductSkusCollection = $this->getProductSkuBySportsSouthID(array_keys($batchRows));
                if($ssIdProductSkusCollection){
                    foreach ($ssIdProductSkusCollection as $ssid => $productSku) {
                        $ssIdProductQty = isset($responseItemQtys[$ssid]) ? $responseItemQtys[$ssid] : 0;
                    fputcsv($handle, [$productSku, $ssIdProductQty]);
                    }
                }
            }
            fclose($handle);
        } catch (\Exception $e) {
            $this->logger->error(
                $e->getMessage(),
                [
                    'File' => $e->getFile(),
                    'Trace' => $e->getTrace()
                ]
            );
        }
    }

    /**
     * Retrieves product SKUs by SportsSouth IDs in batches.
     *
     * @param array $sportSouthIDs SportsSouth IDs to filter products.
     * @return array Associative array mapping SportsSouth IDs to product SKUs.
     * @throws \Exception If an error occurs during the retrieval process.
     */
    private function getProductSkuBySportsSouthID(array $sportSouthIDs): array
    {
        $ssIdProductSkus = [];
        try {
            $productCollection = $this->productCollectionFactory->create();
            $productCollection->addAttributeToSelect(['sku', 'sports_south_id', 'dropship_available']);
                $productCollection->addFieldToFilter('sports_south_id', ['in' => $sportSouthIDs]);
                $productCollection->addFieldToFilter('dropship_available', ['eq' => 1]);
                foreach ($productCollection as $product) {
                    $ssIdProductSkus[$product->getSportsSouthId()] = $product->getSku();
                }
            return $ssIdProductSkus;
        } catch (\Exception $e) {
            $this->logger->error(
                $e->getMessage(),
                [
                    'File' => $e->getFile(),
                    'Trace' => $e->getTrace()
                ]
            );
            return []; 
        }
    }
}

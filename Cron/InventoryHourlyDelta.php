<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Cron;

use AkStackPro\SportSouth\Cron\CronBase;
use Magento\Framework\Stdlib\DateTime\DateTime;

class InventoryHourlyDelta
{
    public const SYNC_TYPE = 'IncrementalOnhandUpdate';

    /**
     * @var CronBase
     */
    protected $cronBase;

    /**
     * @var DateTime
     */
    protected $dateTime;

    /**
     * InventorySync constructor.
     *
     * @param cronBase $cronBase
     * @param DateTime $dateTime
     */
    public function __construct(
        cronBase $cronBase,
        DateTime $dateTime
    ) {
        $this->cronBase = $cronBase;
        $this->dateTime = $dateTime;
    }

    /**
     * Execute the inventory synchronization.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->cronBase->execute(self::SYNC_TYPE, $this->dateTime->date('Y-m-d'));
    }
}

<?php declare(strict_types=1);
/**
 * @author    AkStackPro
 * @copyright Copyright (c) 2026 AkStackPro (http://akstackpro.com/)
 * @package   AkStackPro_SportSouth
 */
namespace AkStackPro\SportSouth\Cron;

use AkStackPro\SportSouth\Cron\CronBase;

class InventorySyncNightly
{
    public const SYNC_TYPE = 'OnhandUpdate';

    /**
     * @var CronBase
     */
    protected $cronBase;

    /**
     * InventorySync constructor.
     *
     * @param CronBase $cronBase
     */
    public function __construct(
        CronBase $cronBase
    ) {
        $this->cronBase = $cronBase;
    }

    /**
     * Execute the inventory synchronization.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->cronBase->execute(self::SYNC_TYPE);
    }
}

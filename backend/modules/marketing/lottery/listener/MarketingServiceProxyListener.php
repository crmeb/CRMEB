<?php
declare(strict_types=1);

namespace modules\marketing\lottery\listener;

use crmeb\interfaces\ListenerInterface;
use modules\marketing\lottery\service\LuckLotteryRecordServices;
use think\facade\Log;

class MarketingServiceProxyListener implements ListenerInterface
{
    public function handle($event)
    {
        if (($event['module'] ?? '') !== 'lottery' || ($event['service'] ?? '') !== 'LuckLotteryRecordServices') {
            return null;
        }
        $action = (string)($event['action'] ?? '');
        if (!in_array($action, ['getOne', 'getRecordByOrderId', 'update'], true)) {
            return null;
        }
        try {
            return app()->make(LuckLotteryRecordServices::class)->{$action}(...(array)($event['args'] ?? []));
        } catch (\Throwable $e) {
            Log::warning('[Lottery] MarketingServiceProxy failed: ' . $e->getMessage());
            return null;
        }
    }
}

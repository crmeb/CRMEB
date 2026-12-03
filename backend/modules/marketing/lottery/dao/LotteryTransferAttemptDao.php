<?php
declare(strict_types=1);

namespace modules\marketing\lottery\dao;

use crmeb\basic\BaseDao;
use modules\marketing\lottery\model\LotteryTransferAttempt;

class LotteryTransferAttemptDao extends BaseDao
{
    protected function setModel(): string { return LotteryTransferAttempt::class; }
}

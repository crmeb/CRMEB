<?php
declare(strict_types=1);

namespace modules\marketing\lottery\dao;

use crmeb\basic\BaseDao;
use modules\marketing\lottery\model\LotteryRecord;

class LotteryRecordDao extends BaseDao
{
    protected function setModel(): string { return LotteryRecord::class; }
}

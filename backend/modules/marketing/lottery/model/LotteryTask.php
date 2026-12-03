<?php
declare(strict_types=1);

namespace modules\marketing\lottery\model;

use crmeb\basic\BaseModel;
use crmeb\traits\ModelTrait;

/**
 * 抽奖任务配置模型。
 */
class LotteryTask extends BaseModel
{
    use ModelTrait;

    protected $pk = 'id';
    protected $name = 'lottery_task';
}

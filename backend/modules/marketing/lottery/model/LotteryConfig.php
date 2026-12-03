<?php
declare(strict_types=1);

namespace modules\marketing\lottery\model;

use crmeb\basic\BaseModel;
use crmeb\traits\ModelTrait;

/**
 * 抽奖活动界面配置模型。
 */
class LotteryConfig extends BaseModel
{
    use ModelTrait;

    protected $pk = 'id';
    protected $name = 'lottery_config';
}

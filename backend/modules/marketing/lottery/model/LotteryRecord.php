<?php
declare(strict_types=1);

namespace modules\marketing\lottery\model;

use crmeb\basic\BaseModel;
use crmeb\traits\ModelTrait;

class LotteryRecord extends BaseModel
{
    use ModelTrait;
    protected $pk = 'id';
    protected $name = 'lottery_record';
}

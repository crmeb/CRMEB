<?php
// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2026 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------

namespace app\jobs;

use crmeb\basic\BaseJobs;
use crmeb\services\CacheService;

/**
 * 队列消费心跳探针
 *
 * 由定时任务周期投递、队列消费者执行后回写 Redis 时间戳，用于判断消费者是否真的在消费。
 * 相比本地文件心跳，该回执跨节点可见（集群下每个消费者写同一个键、取最新值），且与业务流量无关，
 * 空闲时同样能证明消费者存活。
 * Class QueueHeartbeatJob
 * @package app\jobs
 */
class QueueHeartbeatJob extends BaseJobs
{
    public function doJob($at)
    {
        // 仅消费者进程算有效回执：队列未启用时会降级为同步执行（定时任务子进程/HTTP 请求内），
        // 那种情况下任务根本没进队列，不能当作消费成功。
        $argv = $_SERVER['argv'] ?? [];
        if (!isset($argv[1]) || strpos((string)$argv[1], 'queue:') !== 0) {
            return true;
        }
        CacheService::set('queue_heartbeat_at', ['at' => (int)$at, 'beat' => time()], 600);
        return true;
    }
}

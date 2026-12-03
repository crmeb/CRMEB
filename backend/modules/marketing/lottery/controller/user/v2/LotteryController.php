<?php
declare(strict_types=1);

namespace modules\marketing\lottery\controller\user\v2;

use app\Request;
use modules\marketing\lottery\service\LotteryActivityServices;
use modules\marketing\lottery\service\LotteryTaskServices;

/**
 * 用户端抽奖活动接口。
 */
class LotteryController
{
    public function __construct(
        protected LotteryActivityServices $services,
        protected LotteryTaskServices $taskServices
    ) {
    }

    /**
     * 活动首页数据。
     * @param Request $request
     * @return mixed
     */
    public function activity(Request $request)
    {
        return app('json')->success($this->services->activity((int)$request->uid()));
    }

    /**
     * 开始抽奖。
     * @param Request $request
     * @return mixed
     */
    public function draw(Request $request)
    {
        return app('json')->success('抽奖成功', $this->services->draw((int)$request->uid()));
    }

    /**
     * 我的中奖记录。
     * @param Request $request
     * @return mixed
     */
    public function records(Request $request)
    {
        [$page, $limit] = $request->getMore([['page', 1], ['limit', 15]], true);
        return app('json')->success($this->services->records(
            (int)$request->uid(), max(1, (int)$page), min(50, max(1, (int)$limit))
        ));
    }

    /**
     * 获取已启用的任务中心配置。
     * @return mixed
     */
    public function tasks()
    {
        return app('json')->success(['list' => $this->taskServices->publicList()]);
    }
}

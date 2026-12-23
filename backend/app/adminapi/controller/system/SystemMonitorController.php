<?php

namespace app\adminapi\controller\system;

use app\adminapi\controller\AuthController;
use app\services\system\SystemMonitorServices;
use think\facade\App;
use think\Response;

/** 后台服务监控，只返回可展示的指标。 */
class SystemMonitorController extends AuthController
{
    /** @var SystemMonitorServices 监控采集服务 */
    protected $services;

    /**
     * @param App $app 应用实例
     * @param SystemMonitorServices $services 监控采集服务
     */
    public function __construct(App $app, SystemMonitorServices $services)
    {
        parent::__construct($app);
        $this->services = $services;
    }

    /**
     * 获取当前节点的运行快照。
     * @return Response
     */
    public function index(): Response
    {
        return app('json')->success($this->services->snapshot())->header(['Cache-Control' => 'no-store']);
    }
}

<?php

declare(strict_types=1);

namespace app\adminapi\controller\driver\map;

use app\adminapi\controller\AuthController;
use app\services\driver\map\MapDriverServices;
use think\App;

/**
 * 地图驱动配置接口。
 */
class MapDriverController extends AuthController
{
    /** @var MapDriverServices 地图驱动配置服务 */
    protected $services;

    /**
     * 注入地图驱动配置服务。
     * @param App $app 应用
     * @param MapDriverServices $services 配置服务
     */
    public function __construct(App $app, MapDriverServices $services)
    {
        parent::__construct($app);
        $this->services = $services;
    }

    /**
     * 获取已安装的地图驱动列表。
     * @return mixed
     */
    public function index()
    {
        return app('json')->success($this->services->getList());
    }

    /**
     * 启用或停用指定地图驱动。
     */
    public function setStatus(string $key)
    {
        $enabled = $this->request->put('enabled');
        if (!in_array($enabled, [0, 1, '0', '1'], true)) {
            return app('json')->fail('地图驱动状态无效');
        }
        return app('json')->success($this->services->setStatus($key, (bool) $enabled));
    }

    /**
     * 读取地图驱动配置字段。
     * @param string $key 驱动标识
     * @return mixed
     */
    public function configFields(string $key)
    {
        return app('json')->success($this->services->getConfigFields($key));
    }

    /**
     * 保存地图驱动配置。
     * @param string $key 驱动标识
     * @return mixed
     */
    public function saveConfig(string $key)
    {
        $this->services->saveConfig($key, $this->request->post());
        return app('json')->success('保存成功');
    }
}

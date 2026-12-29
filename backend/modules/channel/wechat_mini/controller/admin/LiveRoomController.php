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
namespace modules\channel\wechat_mini\controller\admin;

use app\adminapi\controller\AuthController;
use modules\channel\wechat_mini\sdk\MiniProgramService;
use modules\channel\wechat_mini\service\LiveRoomServices;
use think\facade\App;

/**
 * 直播间
 * Class LiveRoom
 * @package modules\channel\wechat_mini\controller\admin
 */
class LiveRoomController extends AuthController
{
    /**
     * @var LiveRoomServices
     */
    protected $services;


    /**
     * LiveRoom constructor.
     * @param App $app
     * @param LiveRoomServices $services
     */
    public function __construct(App $app, LiveRoomServices $services)
    {
        parent::__construct($app);
        $this->services = $services;
    }

    /**
     * 直播间列表
     * @return mixed
     */
    public function list()
    {
        $where = $this->request->postMore([
            ['kerword', ''],
            ['status', '']
        ]);
        return app('json')->success($this->services->getList($where));
    }

    /**
     * 直播间详情
     * @param $id
     * @return mixed
     */
    public function detail($id)
    {
        if (!$id) return app('json')->fail('参数错误');
        return app('json')->success($this->services->get((int)$id)->toArray());
    }

    /**
     * 添加直播间
     * @return mixed
     */
    public function add()
    {
        $data = $this->request->postMore([
            ['name', ''],
            ['cover_img', ''],
            ['share_img', ''],
            ['anchor_name', ''],
            ['anchor_wechat', ''],
            ['phone', ''],
            ['start_time', ['', '']],
            ['type', 1],
            ['screen_type', 1],
            ['close_like', 0],
            ['close_goods', 0],
            ['close_comment', 0],
            ['replay_status', 1],
            ['sort', 0]
        ]);
        if (mb_strlen($data['name']) < 6 || mb_strlen($data['name']) > 17) {
            return app('json')->fail('名称长度需在6-17个字符之间');
        }
        $this->validate($data, \modules\channel\wechat_mini\validate\LiveRoomValidate::class, 'save');
        $this->services->add($data);
        return app('json')->success('保存成功');
    }

    /**
     * 添加直播间商品
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function addGoods()
    {
        [$room_id, $goods_ids] = $this->request->postMore([
            ['room_id', 0],
            ['goods_ids', []]
        ], true);
        $this->services->exportGoods((int)$room_id, $goods_ids);
        return app('json')->success('保存成功');
    }

    /**
     * 提交审核
     * @param $id
     * @return mixed
     */
    public function apply($id)
    {
        [$status, $msg] = $this->request->postMore([
            ['status', ''],
            ['msg', '']
        ], true);
        $this->services->apply((int)$id, $status, $msg);
        return app('json')->success('设置成功');
    }

    /**
     * 设置状态
     * @param $id
     * @param $is_show
     * @return mixed
     */
    public function setShow($id, $is_show)
    {
        $this->services->isShow((int)$id, $is_show);
        return app('json')->success('设置成功');
    }

    /**
     * 删除直播间
     * @param $id
     * @return mixed
     */
    public function delete($id)
    {
        $this->services->delete($id);
        return app('json')->success('删除成功');
    }

    /**
     * 同步直播间
     * @return mixed
     */
    public function syncRoom()
    {
        MiniProgramService::checkLiveConfig();
        $this->services->syncRoomStatus();
        return app('json')->success('同步成功');
    }

}

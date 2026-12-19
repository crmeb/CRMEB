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

use modules\channel\wechat_mini\jobs\SyncSubscribeJob;
use app\model\system\config\SystemConfigTab;
use app\services\message\admin\NoticeConfigServices;
use crmeb\exceptions\AdminException;
use think\facade\App;
use think\facade\Log;
use app\adminapi\controller\AuthController;
use crmeb\utils\File;
use modules\channel\wechat_mini\service\RoutineServices;
use modules\channel\wechat_mini\sdk\MiniProgramService;

/**
 * Class RoutineTemplate
 * @package app\adminapi\controller\application\routine
 */
class RoutineTemplateController extends AuthController
{
    /**
     * @var NoticeConfigServices
     */
    protected $services;


    protected $cacheTag = '_system_wechat';

    /**
     * 构造方法
     * WechatTemplate constructor.
     * @param App $app
     * @param NoticeConfigServices $services
     */
    public function __construct(App $app, NoticeConfigServices $services)
    {
        parent::__construct($app);
        $this->services = $services;
    }

    /**
     * 同步订阅消息
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function syncSubscribe()
    {
        if (!sys_config('routine_appId') || !sys_config('routine_appsecret')) {
            throw new AdminException('请先配置小程序appid、appSecret等参数');
        }

        $list = MiniProgramService::getSubscribeTemplateList();
        foreach ($list['data'] ?? [] as $v) {
            MiniProgramService::delSubscribeTemplate($v['priTmplId'] ?? '');
        }

        $tempKeys = $this->services->getTempKey('routine');
        foreach ($tempKeys as $key => $content) {
            SyncSubscribeJob::dispatch('sync', [$key, $content]);
        }

        return app('json')->success('同步成功');
    }

    /**
     * 下载小程序
     * @return mixed
     */
    public function downloadTemp()
    {
        [$name, $is_live] = $this->request->postMore([
            ['name', ''],
            ['is_live', 0]
        ], true);
        if (sys_config('routine_appId', '') === '') throw new AdminException('请先配置小程序appid、appSecret等参数');
        try {
            @unlink(public_path() . 'statics/download/routine.zip');
            //拷贝源文件
            /** @var File $fileService */
            $fileService = app(File::class);
            $fileService->copyDir(public_path() . 'statics/mp-weixin', public_path() . 'statics/download');
            //替换appid和名称
            $this->updateConfigJson(sys_config('routine_appId'), $name !== '' ? $name : sys_config('routine_name'));
            //是否开启直播
            if ($is_live == 0) $this->updateAppJson();
            //替换url
            $this->updateUrl('https://' . $_SERVER['HTTP_HOST']);
            //压缩文件
            $fileService->addZip(public_path() . 'statics/download', public_path() . 'statics/download/routine.zip', public_path() . 'statics/download');
            $data['url'] = sys_config('site_url') . '/statics/download/routine.zip';
            return app('json')->success($data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 替换小程序代码中的接口域名为当前站点域名
     * 兼容旧构建（common/vendor.js）与新构建（config/app.js）
     * @param string $url
     * @return void
     */
    public function updateUrl($url)
    {
        foreach (['common/vendor.js', 'config/app.js'] as $file) {
            $fileUrl = app()->getRootPath() . 'public/statics/download/' . $file;
            if (!is_file($fileUrl)) {
                continue;
            }
            $string = file_get_contents($fileUrl);
            $string = str_replace('https://demo.crmeb.com', $url, $string);
            @file_put_contents($fileUrl, $string);
        }
    }

    /**
     * 判断是否开启直播(弃用)
     * @param int $iszhibo
     */
    public function updateAppJson()
    {
        $fileUrl = app()->getRootPath() . "public/statics/download/app.json";
        $string = file_get_contents($fileUrl); //加载配置文件
        $pats = '/,
      "plugins": \{
        "live-player-plugin": \{
          "version": "(.*?)",
          "provider": "(.*?)"
        }
      }/';
        $string = preg_replace($pats, '', $string); // 正则查找然后替换
        $newFileUrl = app()->getRootPath() . "public/statics/download/app.json";
        @file_put_contents($newFileUrl, $string); // 写入配置文件
    }

    /**
     * 替换appid
     * @param string $appid
     * @param string $projectanme
     */
    public function updateConfigJson($appId = '', $projectName = '')
    {
        $fileUrl = app()->getRootPath() . "public/statics/download/project.config.json";
        $string = file_get_contents($fileUrl); //加载配置文件
        // 替换appid
        $appIdOld = '/"appid"(.*?),/';
        $appIdNew = '"appid"' . ': ' . '"' . $appId . '",';
        $string = preg_replace($appIdOld, $appIdNew, $string); // 正则查找然后替换
        // 替换小程序名称
        $projectNameOld = '/"projectname"(.*?),/';
        $projectNameNew = '"projectname"' . ': ' . '"' . $projectName . '",';
        $string = preg_replace($projectNameOld, $projectNameNew, $string); // 正则查找然后替换
        $newFileUrl = app()->getRootPath() . "public/statics/download/project.config.json";
        @file_put_contents($newFileUrl, $string); // 写入配置文件
    }

    /**
     * 小程序下载页配置。小程序码不可用时仍返回商城预览和打包所需的信息。
     */
    public function getDownloadInfo()
    {
        $data = [
            'routine_name' => sys_config('routine_name', ''),
            'config_tab_id' => (int)SystemConfigTab::where('eng_title', 'routine')->value('id'),
            'appId' => sys_config('routine_appId'),
            'help' => 'https://doc.crmeb.com/single_open',
            'site_url' => sys_config('site_url'),
            'code' => '',
        ];
        if ($data['appId'] !== '') {
            try {
                $data['code'] = app()->make(RoutineServices::class)
                    ->getDownloadCodeUrl($data['routine_name'], $data['site_url']);
            } catch (\Throwable $e) {
                // 微信 SDK 异常消息可能携带 access_token，只记录定位信息。
                Log::warning(sprintf(
                    '[wechat_mini] 获取下载页小程序码失败：%s (%s:%d)',
                    $e::class, basename($e->getFile()), $e->getLine()
                ));
            }
        }
        return app('json')->success($data);
    }
}

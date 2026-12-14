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

namespace app\adminapi\controller;


use app\Request;
use app\services\system\attachment\SystemAttachmentServices;
use app\services\system\SystemRouteServices;
use crmeb\services\CacheService;
use think\Response;
use think\facade\Config;
use think\facade\Db;

class PublicController
{

    /**
     * 下载文件
     * @param string $key
     * @return Response|\think\response\File
     */
    public function download(Request $request, string $key = '')
    {
        if ($key === '') {
            $key = $request->getMore([
                ['key', ''],
            ], true);
        }
        if (!$key) {
            return Response::create()->code(500);
        }
        $fileName = CacheService::get($key);
        if (is_array($fileName) && isset($fileName['path']) && isset($fileName['fileName']) && $fileName['path'] && $fileName['fileName'] && file_exists($fileName['path'])) {
            CacheService::delete($key);
            return download($fileName['path'], $fileName['fileName']);
        }
        return Response::create()->code(500);
    }

    /**
     * 获取workerman请求域名
     * @return mixed
     */
    public function getWorkerManUrl()
    {
        return app('json')->success(getWorkerManUrl());
    }

    /**
     * 扫码上传
     * @param Request $request
     * @param int $upload_type
     * @param int $type
     * @return Response
     * @author 吴汐
     * @email 442384644@qq.com
     * @date 2023/06/13
     */
    public function scanUpload(Request $request, $upload_type = 0, $type = 0)
    {
        [$file, $uploadToken, $pid] = $request->postMore([
            ['file', 'file'],
            ['uploadToken', ''],
            ['pid', 0]
        ], true, false);
        $service = app()->make(SystemAttachmentServices::class);
        $service->scanUpload($pid, $file, $uploadToken, $upload_type, $type);
        return app('json')->success('上传成功');
    }

    public function import(Request $request)
    {
        $filePath = $request->param('file_path', '');
        if (empty($filePath)) {
            return app('json')->fail('文件不存在');
        }
        app()->make(SystemRouteServices::class)->import($filePath);
        return app('json')->success('操作成功');
    }

    /**
     * 服务器信息
     * @return \think\Response
     * @author wuhaotian
     * @email 442384644@qq.com
     * @date 2024/9/24
     */
    public function getSystemInfo()
    {
        $info['server'] = [
            ['name' => '服务器系统', 'require' => '类UNIX', 'value' => PHP_OS],
            ['name' => 'WEB环境', 'require' => 'Apache/Nginx/IIS', 'value' => $_SERVER['SERVER_SOFTWARE']],
        ];
        $gd_info = function_exists('gd_info') ? gd_info() : array();
        // Redis 可用性：扩展存在且能连通（1 秒超时，避免拖慢信息页）
        $redisAvailable = static function (): bool {
            if (!class_exists('\Redis')) {
                return false;
            }
            try {
                $redis = new \Redis();
                if (!$redis->connect((string)env('redis.redis_hostname', '127.0.0.1'), (int)env('redis.port', 6379), 1.0)) {
                    return false;
                }
                $password = (string)env('redis.redis_password', '');
                if ($password !== '') {
                    $redis->auth($password);
                }
                $select = (int)env('redis.select', 0);
                if ($select > 0) {
                    $redis->select($select);
                }
                $pong = $redis->ping();
                $redis->close();
                return $pong === true || $pong === '+PONG' || $pong === 'PONG';
            } catch (\Throwable $e) {
                return false;
            }
        };
        $cacheDriver = (string)env('cache.driver', 'file');
        $redisRequired = $cacheDriver === 'redis';
        $redisOk = $redisAvailable();
        $info['environment'] = [
            ['name' => 'PHP版本', 'require' => '8.2-8.4', 'value' => phpversion()],
            ['name' => 'MySql版本', 'require' => '5.6-8.0', 'value' => Db::query("SELECT VERSION()")[0]['VERSION()']],
            ['name' => 'MySqli', 'require' => '开启', 'value' => function_exists('mysqli_connect')],
            // Redis 可选：未启用 redis 缓存时不强制，连不上只显示「未启用」
            ['name' => 'Redis', 'require' => $redisRequired ? '开启' : '可选', 'value' => $redisOk ?: ($redisRequired ? false : '未启用')],
            ['name' => 'Openssl', 'require' => '开启', 'value' => function_exists('openssl_encrypt')],
            ['name' => 'Session', 'require' => '开启', 'value' => function_exists('session_start')],
            ['name' => 'Safe_Mode', 'require' => '开启', 'value' => !ini_get('safe_mode')],
            ['name' => 'GD', 'require' => '开启', 'value' => !empty($gd_info['GD Version'])],
            ['name' => 'Curl', 'require' => '开启', 'value' => function_exists('curl_init')],
            ['name' => 'Bcmath', 'require' => '开启', 'value' => function_exists('bcadd')],
            ['name' => 'Upload', 'require' => '开启', 'value' => (bool)ini_get('file_uploads')],
        ];

        $info['permissions'] = [
            ['name' => 'backup', 'require' => '读写', 'value' => is_readable(root_path('backup')) && is_writable(root_path('backup'))],
            ['name' => 'public', 'require' => '读写', 'value' => is_readable(root_path('public')) && is_writable(root_path('public'))],
            ['name' => 'runtime', 'require' => '读写', 'value' => is_readable(root_path('runtime')) && is_writable(root_path('runtime'))],
            ['name' => '.env', 'require' => '读写', 'value' => is_readable(root_path() . '.env') && is_writable(root_path() . '.env')],
            ['name' => '.version', 'require' => '读写', 'value' => is_readable(root_path() . '.version') && is_writable(root_path() . '.version')],
            ['name' => '.constant', 'require' => '读写', 'value' => is_readable(root_path() . '.constant') && is_writable(root_path() . '.constant')],
        ];

        $isHeartbeatFresh = static function (string $file, int $ttl = 90): bool {
            if (!is_file($file)) {
                return false;
            }

            $heartbeat = (int) trim((string) file_get_contents($file));
            return $heartbeat >= time() - $ttl && $heartbeat <= time();
        };
        $checkLegacyPid = static function (string $service): bool {
            $pidFile = root_path('runtime') . $service . '.pid';
            if (!is_file($pidFile)) {
                return false;
            }

            $pid = trim((string) file_get_contents($pidFile));
            if (!$pid || !is_numeric($pid)) {
                return false;
            }

            if (function_exists('posix_kill') && posix_kill((int) $pid, 0)) {
                return true;
            }

            if (function_exists('exec')) {
                $output = [];
                exec('ps -ef | grep ' . escapeshellarg($pid) . ' | grep -v grep', $output);
                return !empty($output);
            }

            return false;
        };
        $isQueueWorkerRunning = static function (): bool {
            if (!function_exists('exec')) {
                return false;
            }

            $processes = [];
            exec('ps -ef', $processes);
            foreach ($processes as $process) {
                if (preg_match('/\bphp(?:[0-9.]*)?\s+.*\bthink\s+queue:(?:work|listen)\b/', $process)) {
                    return true;
                }
            }

            return false;
        };
        $runtime = root_path('runtime');
        // 定时任务两种触发方式：命令方式写 .timer_command 心跳，接口方式只写 .timer。
        // .timer_command 只有 crontabCommandRun() 写，新鲜即可判定命令方式；不用 pid 兜底：
        // 容器内 timer.pid 是别的进程命名空间的号，崩溃后也会残留，会反向造成误判。
        $timerByCommand = $isHeartbeatFresh($runtime . '.timer_command');
        $timerByApi = !$timerByCommand && $isHeartbeatFresh($runtime . '.timer');
        // 接口地址按当前请求域名自动生成（domain() 含非标准端口），避免写死域名后部署环境变化提示失效
        $crontabUrl = rtrim(request()->domain(), '/') . '/api/crontab/run?key=密钥';
        $timerDesc = "自动收货、未支付取消、自动好评等。\n启动方式：\n1、命令：php think timer start -d；\n2、请求接口：{$crontabUrl}。";
        // 密钥获取方法（只提示来源，不显示密钥值）：取值顺序与 CrontabKeyMiddleware 一致
        $timerDesc .= ((string)Config::get('crontab.key', '') !== '')
            ? "\n密钥：取 config/crontab.php 的 key 项"
            : "\n密钥：未配置 config/crontab.php 的 key 项，取 .env 的 APP_KEY";
        if ($timerByCommand) {
            $timerDesc .= "\n当前方式：命令";
        } elseif ($timerByApi) {
            $timerDesc .= "\n当前方式：接口";
        } else {
            $timerDesc .= "\n当前方式：未检测到";
        }

        // 优先用「定时任务投递探针 → 消费者回写」的 Redis 心跳：集群可见、空闲也有值；
        // 文件心跳与 ps 仅在该探针尚未部署时兜底。
        $queueProbe = CacheService::get('queue_heartbeat_at', []);
        $queueProbeFresh = is_array($queueProbe) && !empty($queueProbe['beat']) && $queueProbe['beat'] >= time() - 180;
        $queueWorker = $queueProbeFresh || $isQueueWorkerRunning() || $isHeartbeatFresh($runtime . '.queue_heartbeat');
        $queueOpen = sys_config('queue_open', 0) == 1;
        // 换行用 \n + 前端 white-space: pre-line，不用 <br>：desc 走文本插值，HTML 标签不会生效
        $queueDesc = "订单延迟取消、消息通知等异步任务。\n开启条件：\n1、命令 php think queue:listen --queue 常驻运行；"
            . "\n2、.env 设 [CACHE] DRIVER = redis 且 Redis 可连通；\n3、系统设置开启消息队列开关。";
        $queueMissing = [];
        if (!$queueWorker) {
            $queueMissing[] = '1';
        }
        if ($cacheDriver !== 'redis' || !$redisOk) {
            $queueMissing[] = '2';
        }
        if (!$queueOpen) {
            $queueMissing[] = '3';
        }
        if ($queueMissing) {
            $queueDesc .= "\n当前：第 " . implode('、', $queueMissing) . ' 项未满足';
        }

        $info['process'] = [
            ['name' => '长链接', 'require' => '开启', 'value' => $isHeartbeatFresh($runtime . '.workerman') || $checkLegacyPid('workerman'),
                'desc' => "客服实时消息、后台订单与系统通知推送。\n启动命令：php think workerman start -d"],
            ['name' => '定时任务', 'require' => '开启', 'value' => $isHeartbeatFresh($runtime . '.timer'),
                'desc' => $timerDesc],
            // ps 探测只在同进程空间有效；容器化部署由 queue-worker.sh 每 30 秒写 .queue_heartbeat
            ['name' => '消息队列', 'require' => '开启',
                'value' => $queueOpen && $cacheDriver === 'redis' && $redisOk && $queueWorker,
                'desc' => $queueDesc],
        ];

        return app('json')->success($info);
    }

    public function customAdminJs()
    {
        return sys_config('custom_admin_js', '');
    }
}

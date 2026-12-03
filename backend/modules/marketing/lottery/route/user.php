<?php
declare(strict_types=1);

use app\api\middleware\AuthTokenMiddleware;
use app\api\middleware\BlockerMiddleware;
use app\api\middleware\StationOpenMiddleware;
use app\http\middleware\AllowOriginMiddleware;
use modules\marketing\lottery\controller\user\v2\LotteryController;
use think\facade\Route;

Route::group('v2', function () {
    Route::get('lottery/activity', [LotteryController::class, 'activity'])
        ->option(['real_name' => '抽奖活动首页']);
    Route::post('lottery/activity/draw', [LotteryController::class, 'draw'])
        ->middleware(BlockerMiddleware::class)->option(['real_name' => '开始抽奖']);
    Route::get('lottery/activity/records', [LotteryController::class, 'records'])
        ->option(['real_name' => '我的中奖记录']);
    Route::get('lottery/activity/tasks', [LotteryController::class, 'tasks'])
        ->option(['real_name' => '抽奖任务中心']);
})->middleware(AllowOriginMiddleware::class)
    ->middleware(StationOpenMiddleware::class)
    ->middleware(AuthTokenMiddleware::class, true)
    ->option(['mark' => 'lottery', 'mark_name' => '抽奖活动']);

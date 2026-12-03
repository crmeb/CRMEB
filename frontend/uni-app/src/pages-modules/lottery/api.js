import request from '@/utils/request.js';

/** 获取抽奖活动首页数据 */
export function getLotteryActivity() {
	return request.get('v2/lottery/activity');
}

/** 消耗一次机会并抽奖 */
export function drawLottery() {
	return request.post('v2/lottery/activity/draw');
}

/** 获取我的中奖记录 */
export function getLotteryRecords(data) {
	return request.get('v2/lottery/activity/records', data);
}

/** 获取任务中心配置 */
export function getLotteryTasks() {
	return request.get('v2/lottery/activity/tasks');
}

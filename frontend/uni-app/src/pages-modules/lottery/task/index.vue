<script setup>
import { ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import { getLotteryTasks } from '../api.js';

const tasks = ref([]);
const loading = ref(true);
const failed = ref(false);

async function loadTasks(showLoading = true) {
	if (showLoading) loading.value = true;
	failed.value = false;
	try {
		const res = await getLotteryTasks();
		tasks.value = Array.isArray(res.data?.list) ? res.data.list : [];
	} catch (error) {
		failed.value = true;
		uni.showToast({ title: error?.msg || '任务加载失败', icon: 'none' });
	} finally {
		loading.value = false;
		uni.stopPullDownRefresh();
	}
}

function openTask(task) {
	const target = String(task?.link_url || '').trim();
	if (!target) {
		uni.showToast({ title: '该任务暂未配置跳转页面', icon: 'none' });
		return;
	}
	if (/^https?:\/\//i.test(target)) {
		uni.navigateTo({ url: `/pages/annex/web_view/index?url=${encodeURIComponent(target)}` });
		return;
	}
	uni.navigateTo({
		url: target,
		fail() {
			uni.switchTab({
				url: target,
				fail() {
					uni.showToast({ title: '页面地址不可用，请联系管理员', icon: 'none' });
				},
			});
		},
	});
}

onShow(() => loadTasks());
onPullDownRefresh(() => loadTasks(false));
</script>

<template>
	<view class="task-page">
		<view class="task-hero">
			<view class="task-hero__spark task-hero__spark--one">✦</view>
			<view class="task-hero__spark task-hero__spark--two">✦</view>
			<view class="task-hero__icon">🎯</view>
			<view class="task-hero__title">好运任务中心</view>
			<view class="task-hero__subtitle">选择任务，点击后前往对应页面</view>
		</view>

		<view v-if="loading" class="state-card">任务加载中…</view>
		<view v-else-if="failed" class="state-card">
			<view class="state-card__icon">⚠️</view>
			<view>任务加载失败</view>
			<view class="state-card__button" @click="loadTasks()">重新加载</view>
		</view>
		<view v-else-if="!tasks.length" class="state-card">
			<view class="state-card__icon">📋</view>
			<view>暂无可参与任务</view>
			<view class="state-card__hint">后台添加并启用任务后将在这里显示</view>
		</view>
		<view v-else class="task-list">
			<view v-for="task in tasks" :key="task.id" class="task-card" @click="openTask(task)">
				<view class="task-card__icon">{{ task.icon || '🎯' }}</view>
				<view class="task-card__content">
					<view class="task-card__title">{{ task.title }}</view>
					<view class="task-card__description">{{ task.description || '完成任务，解锁更多好运' }}</view>
				</view>
				<view class="task-card__button">{{ task.button_text || '去完成' }}</view>
			</view>
		</view>
	</view>
</template>

<style lang="scss" scoped>
.task-page {
	box-sizing: border-box;
	min-height: 100vh;
	padding: 28rpx 24rpx calc(48rpx + env(safe-area-inset-bottom));
	background: linear-gradient(180deg, #f0442f 0, #ff8a36 300rpx, #fff1d0 560rpx, #fff8e8 100%);
	color: #71200e;
}
.task-hero {
	position: relative;
	overflow: hidden;
	padding: 36rpx 30rpx 42rpx;
	border: 6rpx solid #ffcf64;
	border-radius: 40rpx;
	background: radial-gradient(circle at 50% 0, #ff9f45 0, #ef3825 68%, #d81f19 100%);
	box-shadow: inset 0 0 0 3rpx rgba(255,255,255,.32), 0 10rpx 0 #bd2417;
	text-align: center;
	color: #fff;
}
.task-hero__icon { font-size: 82rpx; line-height: 1; }
.task-hero__title { margin-top: 14rpx; font-size: 42rpx; font-weight: 1000; text-shadow: 0 4rpx 0 #b71e15; }
.task-hero__subtitle { margin-top: 12rpx; color: #fff3c0; font-size: 24rpx; }
.task-hero__spark { position: absolute; color: #ffe88c; font-size: 44rpx; opacity: .85; }
.task-hero__spark--one { top: 32rpx; left: 74rpx; transform: rotate(-14deg); }
.task-hero__spark--two { right: 70rpx; bottom: 38rpx; transform: rotate(16deg); }
.task-list { margin-top: 34rpx; }
.task-card {
	display: flex;
	align-items: center;
	margin-bottom: 24rpx;
	padding: 24rpx 22rpx;
	border: 4rpx solid #ffd589;
	border-radius: 32rpx;
	background: rgba(255,253,239,.98);
	box-shadow: 0 8rpx 18rpx rgba(162,67,11,.13);
}
.task-card:active { transform: scale(.985); opacity: .9; }
.task-card__icon { display: flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 92rpx; height: 92rpx; border-radius: 28rpx; background: linear-gradient(145deg, #fff3a8, #ffbd3a); box-shadow: inset 0 0 0 3rpx #fff8c9, 0 5rpx 0 #e27a1d; font-size: 46rpx; }
.task-card__content { flex: 1; min-width: 0; margin: 0 20rpx; }
.task-card__title { overflow: hidden; font-size: 30rpx; font-weight: 900; text-overflow: ellipsis; white-space: nowrap; }
.task-card__description { margin-top: 8rpx; overflow: hidden; color: #a06136; font-size: 23rpx; line-height: 1.45; text-overflow: ellipsis; white-space: nowrap; }
.task-card__button { flex: 0 0 auto; padding: 15rpx 22rpx; border: 3rpx solid #ff9d6c; border-radius: 30rpx; background: linear-gradient(#ff6b46, #e8291d); box-shadow: inset 0 0 0 2rpx #ffad85, 0 5rpx 0 #b92418; color: #fff; font-size: 23rpx; font-weight: 800; }
.state-card { margin-top: 36rpx; padding: 70rpx 30rpx; border: 4rpx solid #ffd589; border-radius: 34rpx; background: rgba(255,253,239,.98); box-shadow: 0 8rpx 18rpx rgba(162,67,11,.13); text-align: center; font-size: 28rpx; font-weight: 800; }
.state-card__icon { margin-bottom: 18rpx; font-size: 58rpx; }
.state-card__hint { margin-top: 12rpx; color: #a16a48; font-size: 22rpx; font-weight: 400; }
.state-card__button { display: inline-block; margin-top: 26rpx; padding: 14rpx 30rpx; border-radius: 30rpx; background: #ef3d27; color: #fff; font-size: 24rpx; }
</style>

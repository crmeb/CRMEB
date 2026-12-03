<script setup>
import { ref } from 'vue';
import { onLoad, onPullDownRefresh, onReachBottom } from '@dcloudio/uni-app';
import PrizeIcon from '../components/PrizeIcon.vue';
import { getLotteryRecords } from '../api.js';

const records = ref([]);
const page = ref(1);
const limit = 15;
const total = ref(0);
const loading = ref(false);

async function loadRecords(reset = false) {
	if (loading.value) {
		uni.stopPullDownRefresh();
		return;
	}
	if (!reset && records.value.length >= total.value && total.value > 0) return;
	loading.value = true;
	if (reset) page.value = 1;
	try {
		const res = await getLotteryRecords({ page: page.value, limit });
		const data = res.data || { list: [], count: 0 };
		records.value = reset ? (data.list || []) : records.value.concat(data.list || []);
		total.value = Number(data.count || 0);
		page.value += 1;
	} catch (error) {
		uni.showToast({ title: error?.msg || String(error || '加载失败'), icon: 'none' });
	} finally {
		loading.value = false;
		uni.stopPullDownRefresh();
	}
}

function statusClass(record) {
	if (Number(record.audit_status) === 1 || Number(record.delivery_status) === 1) return 'waiting';
	if (Number(record.audit_status) === 3 || Number(record.delivery_status) === 3 || Number(record.delivery_status) === 4) return 'failed';
	return 'success';
}

onLoad(() => loadRecords(true));
onPullDownRefresh(() => loadRecords(true));
onReachBottom(() => loadRecords(false));
</script>

<template>
	<view class="record-page">
		<view class="record-hero">
			<view class="record-hero__gift">🎁</view>
			<view class="record-hero__title">我的好运奖品</view>
			<view class="record-hero__desc">共 {{ total }} 条中奖记录</view>
		</view>

		<view class="record-list">
			<view v-for="record in records" :key="record.id" class="record-card">
				<view class="record-card__icon"><PrizeIcon :type="record.prize_type" /></view>
				<view class="record-card__main">
					<view class="record-card__title">{{ record.prize_title }}</view>
					<view class="record-card__value">{{ record.reward_text }}</view>
					<view class="record-card__time">{{ record.draw_time }}</view>
				</view>
				<view class="record-card__status" :class="`record-card__status--${statusClass(record)}`">{{ record.status_text }}</view>
			</view>
			<view v-if="!records.length && !loading" class="empty-state">
				<text>🎰</text>
				<view>还没有中奖记录</view>
				<small>去抽奖页试试手气吧</small>
			</view>
			<view v-if="loading" class="loading-text">加载中…</view>
			<view v-else-if="records.length && records.length >= total" class="loading-text">已经到底啦</view>
		</view>
	</view>
</template>

<style lang="scss" scoped>
.record-page { min-height: 100vh; background: linear-gradient(#f23c27 0, #ff8f3a 310rpx, #fff3d8 570rpx); }
.record-hero { height: 310rpx; padding-top: 38rpx; color: #fff; text-align: center; }
.record-hero__gift { font-size: 84rpx; filter: drop-shadow(0 8rpx 7rpx rgba(130,20,8,.25)); }
.record-hero__title { margin-top: 12rpx; font-size: 42rpx; font-weight: 900; text-shadow: 0 4rpx 0 #c32416; }
.record-hero__desc { margin-top: 9rpx; font-size: 24rpx; opacity: .9; }
.record-list { position: relative; margin-top: -30rpx; padding: 0 24rpx calc(40rpx + env(safe-area-inset-bottom)); }
.record-card { display: flex; align-items: center; min-height: 158rpx; margin-bottom: 20rpx; padding: 20rpx 22rpx; border: 3rpx solid #ffd688; border-radius: 28rpx; background: rgba(255,255,247,.98); box-shadow: 0 8rpx 20rpx rgba(171,69,12,.13); }
.record-card__icon { display: flex; align-items: center; justify-content: center; width: 125rpx; }
.record-card__main { min-width: 0; flex: 1; margin-left: 12rpx; }
.record-card__title { overflow: hidden; color: #71210f; font-size: 29rpx; font-weight: 900; text-overflow: ellipsis; white-space: nowrap; }
.record-card__value { margin-top: 8rpx; color: #e5381f; font-size: 27rpx; font-weight: 800; }
.record-card__time { margin-top: 10rpx; color: #aa8068; font-size: 21rpx; }
.record-card__status { margin-left: 12rpx; padding: 9rpx 15rpx; border-radius: 22rpx; font-size: 22rpx; white-space: nowrap; }
.record-card__status--success { background: #e6f8df; color: #3f9a25; }.record-card__status--waiting { background: #fff0ce; color: #c77912; }.record-card__status--failed { background: #ffe4df; color: #d84b37; }
.empty-state { padding-top: 180rpx; color: #a46b43; text-align: center; }.empty-state text { font-size: 90rpx; }.empty-state view { margin-top: 20rpx; font-size: 30rpx; font-weight: 800; }.empty-state small { display: block; margin-top: 12rpx; font-size: 23rpx; }
.loading-text { padding: 28rpx 0; color: #b58665; font-size: 23rpx; text-align: center; }
</style>

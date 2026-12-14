<template>
	<view class="record-page" :style="colorStyle">
		<view class="record-card" v-for="item in lotteryList" :key="item.id">
			<view class="record-summary">
				<image v-if="item.prize && item.prize.image"
					class="prize-image" :src="item.prize.image" mode="aspectFill" lazy-load />
				<view v-else class="prize-image prize-placeholder">
					<text class="iconfont icon-liwu" />
				</view>
				<view class="prize-info">
					<view class="prize-name">{{ (item.prize && item.prize.name) || $t(`奖品`) }}</view>
					<text class="prize-type">{{ $t(typeName((item.prize && item.prize.type) || item.type)) }}</text>
				</view>
			</view>

			<view class="record-details" v-if="item.deliver_info && (item.deliver_info.deliver_name || item.deliver_info.deliver_number)">
				<view class="detail-row" v-if="item.deliver_info.deliver_name">
					<text class="detail-label">{{ $t(`快递公司`) }}</text>
					<text class="detail-value">{{ item.deliver_info.deliver_name }}</text>
				</view>
				<view class="detail-row" v-if="item.deliver_info.deliver_number">
					<text class="detail-label">{{ $t(`快递单号`) }}</text>
					<text class="detail-value">{{ item.deliver_info.deliver_number }}</text>
					<view class="copy" @tap="copyTrackingNumber(item.deliver_info.deliver_number)">{{ $t(`复制`) }}</view>
				</view>
			</view>

			<view class="record-footer">
				<text class="record-status" v-if="item.type == 4 && item.state == 'FAIL'">{{ $t(`已失效`) }}</text>
				<view class="record-time" v-else-if="item.receive_time">
					<text>{{ $t(`兑换时间`) }}</text>
					<text class="time-value">{{ item.receive_time }}</text>
				</view>
				<button class="record-action" v-if="item.type == 6 && !item.receive_time" @tap="fromAddress(item)">
					{{ $t(`立即兑换`) }}
				</button>
				<button class="record-action" v-if="item.type == 4 && item.state == 'WAIT_USER_CONFIRM'" @tap="goDetail(item)">
					{{ $t(`去领取`) }}
				</button>
			</view>
		</view>

		<view class="record-pagination" v-if="lotteryList.length || loading">
			<text v-if="loading" class="loading iconfont icon-jiazai" />
			<text>{{ loading ? $t(`加载中`) : loadTitle }}</text>
		</view>
		<view v-else class="record-empty">
			<view class="empty-icon"><text class="iconfont icon-liwu" /></view>
			<text>{{ $t(`暂无中奖记录`) }}</text>
		</view>
		<userAddress :aleartStatus="addressModel" @getAddress="getAddress" @close="addressModel = false" />
		<view v-if="addressModel" class="mask" @tap="addressModel = false" />
	</view>
</template>

<script setup>
	import { ref } from 'vue';
	import { onShow, onReachBottom } from '@dcloudio/uni-app';
	import {
		getLotteryList as getLotteryListApi,
		receiveLottery
	} from '@/api/lottery.js';
	import userAddress from '../components/userAddress.vue';
	import { useColorTheme } from '@/composables/useColorTheme';
	import util from '@/utils/util.js';
	import i18n from '@/utils/lang.js';

	const { colorStyle } = useColorTheme();

	const loading = ref(false);
	const loadend = ref(false);
	const addressModel = ref(false);
	const where = ref({
		page: 1,
		limit: 20
	});
	const lotteryList = ref([]);
	const loadTitle = ref('');
	// 原代码未在 data 声明、直接挂到实例上的字段
	let addid;

	onShow(() => {
		where.value.page = 1
		loadend.value = false
		loading.value = false
		lotteryList.value = [];
		getLotteryList();
	});

	function typeName(type) {
		if (type == 2) {
			return '积分';
		} else if (type == 3) {
			return '余额';
		} else if (type == 4) {
			return '红包';
		} else if (type == 5) {
			return '优惠券';
		} else if (type == 6) {
			return '商品';
		}
		return '其他';
	}
	function getAddress(data) {
		let addData = data;
		addData.id = addid;
		addData.address = data.address.province + data.address.city + data.address.district + data.detail;
		receiveLottery(addData)
			.then((res) => {
				util.Tips({
					title: i18n.t(`领取成功`)
				});
				addressModel.value = false;
				where.value.page = 1;
				loadend.value = false;
				lotteryList.value = [];
				getLotteryList();
			})
			.catch((err) => {
				util.Tips({
					title: err
				});
			});
	}
	function goDetail(item) {
		if (item.state == 'WAIT_USER_CONFIRM') {
			uni.navigateTo({
				url: '/pages/users/user_spread_money/receiving?type=2&id=' + item.wechat_order_id
			});
		}
	}
	function fromAddress(item) {
		addid = item.id;
		addressModel.value = true;
	}
	function copyTrackingNumber(number) {
		uni.setClipboardData({
			data: String(number),
			// #ifdef H5
			showToast: false,
			success() {
				util.Tips({ title: i18n.t(`复制成功`) });
			},
			fail() {
				util.Tips({ title: i18n.t(`复制失败`) });
			}
			// #endif
		});
	}
	function getLotteryList() {
		if (loadend.value) return;
		if (loading.value) return;
		loading.value = true;
		loadTitle.value = '';
		getLotteryListApi(where.value)
			.then((res) => {
				let list = res.data;
				let newList = util.SplitArray(list, lotteryList.value);
				let loadendVal = list.length < where.value.limit;
				loadend.value = loadendVal;
				loading.value = false;
				loadTitle.value = loadendVal ? i18n.t(`没有更多内容啦~`) : i18n.t(`加载更多`);
				lotteryList.value = newList;
				where.value['page'] = where.value.page + 1;
			})
			.catch((err) => {
				loading.value = false;
				loadTitle.value = i18n.t(`加载更多`);
			});
	}

	onReachBottom(() => {
		if (lotteryList.value.length > 0) {
			getLotteryList();
		} else {
			getLotteryList();
		}
	});
</script>

<style lang="scss" scoped>
	.record-page {
		box-sizing: border-box;
		min-height: calc(100vh - var(--window-top, 0px));
		padding: 24rpx 24rpx 32rpx;
		padding-bottom: calc(32rpx + env(safe-area-inset-bottom));
		background: #f5f6f8;
		color: #20242b;
	}

	.record-card {
		padding: 24rpx;
		border: 1rpx solid #edf0f3;
		border-radius: 24rpx;
		background: #fff;
	}

	.record-card + .record-card {
		margin-top: 20rpx;
	}

	.record-summary {
		display: flex;
		align-items: center;
	}

	.prize-image {
		flex-shrink: 0;
		width: 112rpx;
		height: 112rpx;
		margin-right: 20rpx;
		border-radius: 18rpx;
		background: #f5f6f8;
	}

	.prize-placeholder,
	.empty-icon {
		display: flex;
		align-items: center;
		justify-content: center;
		background: var(--view-op-ten, #f3f4f6);
		color: var(--view-theme, #626b78);

		.iconfont {
			font-size: 44rpx;
		}
	}

	.prize-info {
		flex: 1;
		min-width: 0;
	}

	.prize-name {
		font-size: 30rpx;
		font-weight: 600;
		line-height: 1.4;
		overflow-wrap: break-word;
	}

	.prize-type,
	.record-status {
		display: inline-block;
		padding: 4rpx 14rpx;
		border-radius: 999rpx;
		font-size: 22rpx;
		line-height: 1.5;
	}

	.prize-type {
		margin-top: 10rpx;
		background: var(--view-op-ten, #f3f4f6);
		color: var(--view-theme, #626b78);
	}

	.record-details {
		margin-top: 20rpx;
		padding: 10rpx 16rpx;
		border-radius: 14rpx;
		background: #f6f7f9;
	}

	.detail-row,
	.record-time {
		display: flex;
		align-items: center;
		min-width: 0;
		font-size: 24rpx;
		line-height: 1.5;
		color: #626b78;
	}

	.detail-row {
		min-height: 52rpx;
	}

	.detail-label {
		flex-shrink: 0;
		margin-right: 16rpx;
	}

	.detail-value {
		flex: 1;
		min-width: 0;
		color: #323b49;
		word-break: break-all;
	}

	.copy {
		flex-shrink: 0;
		margin-left: 8rpx;
		padding: 12rpx 8rpx;
		color: var(--view-theme, #323b49);
	}

	.record-footer {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
	}

	.record-time {
		flex: 1 1 auto;
		flex-wrap: wrap;
		margin: 20rpx 16rpx 0 0;
	}

	.time-value {
		margin-left: 12rpx;
		font-variant-numeric: tabular-nums;
	}

	.record-status {
		margin-top: 20rpx;
		background: #f3f4f6;
		color: #626b78;
	}

	.record-action {
		margin: 20rpx 0 0 auto;
		padding: 0 26rpx;
		border-radius: 999rpx;
		background: var(--view-theme, #323b49);
		color: #fff;
		font-size: 24rpx;
		line-height: 68rpx;
	}

	.record-action::after {
		border: 0;
	}

	.record-pagination,
	.record-empty {
		display: flex;
		align-items: center;
		justify-content: center;
		color: #626b78;
	}

	.record-pagination {
		padding-top: 28rpx;
		font-size: 24rpx;

		.loading {
			margin-right: 8rpx;
		}
	}

	.record-empty {
		flex-direction: column;
		padding: 144rpx 24rpx 56rpx;
		font-size: 28rpx;
	}

	.empty-icon {
		width: 120rpx;
		height: 120rpx;
		margin-bottom: 24rpx;
		border-radius: 50%;
	}

	.mask {
		position: fixed;
		inset: 0;
		z-index: 9;
		background: rgba(0, 0, 0, 0.45);
	}
</style>

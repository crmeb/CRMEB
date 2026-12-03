<script setup>
import { computed } from 'vue';

const props = defineProps({
	type: { type: String, default: 'coupon' },
	size: { type: String, default: 'normal' },
});

const symbol = computed(() => ({
	points: '★',
	cash: '¥',
	coupon: '券',
}[props.type] || '礼'));
</script>

<template>
	<view class="prize-icon" :class="[`prize-icon--${type}`, `prize-icon--${size}`]">
		<view v-if="type === 'points'" class="coin coin--back" />
		<view class="prize-icon__body">{{ symbol }}</view>
	</view>
</template>

<style lang="scss" scoped>
.prize-icon {
	position: relative;
	display: flex;
	align-items: center;
	justify-content: center;
	width: 112rpx;
	height: 92rpx;
}
.prize-icon__body {
	position: relative;
	z-index: 2;
	display: flex;
	align-items: center;
	justify-content: center;
	width: 92rpx;
	height: 70rpx;
	border: 6rpx solid #ffd86a;
	border-radius: 16rpx;
	background: linear-gradient(145deg, #fff7c6, #ffb62c);
	box-shadow: inset 0 -8rpx 0 rgba(238, 122, 0, .25), 0 7rpx 12rpx rgba(178, 50, 12, .18);
	color: #db250f;
	font-size: 40rpx;
	font-weight: 900;
}
.prize-icon--cash .prize-icon__body {
	border-color: #ff9d45;
	border-radius: 18rpx 18rpx 28rpx 28rpx;
	background: linear-gradient(145deg, #ff644a, #d80d12);
	color: #ffd45c;
}
.prize-icon--points .prize-icon__body {
	width: 72rpx;
	height: 72rpx;
	border-radius: 50%;
	background: linear-gradient(145deg, #fff08e, #f59a00);
	color: #fff4a4;
}
.coin--back {
	position: absolute;
	top: 7rpx;
	left: 8rpx;
	width: 64rpx;
	height: 64rpx;
	border: 6rpx solid #ffc632;
	border-radius: 50%;
	background: #ef8b00;
	transform: rotate(-18deg);
}
.prize-icon--small {
	transform: scale(.72);
}
.prize-icon--large {
	width: 150rpx;
	height: 122rpx;
	transform: scale(1.18);
}
</style>

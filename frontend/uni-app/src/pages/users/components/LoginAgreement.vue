<template>
	<view class="agreement-mask" @touchmove.stop.prevent>
		<view class="agreement-dialog">
			<view class="agreement-message">
				<view>{{ $t('请阅读并同意') }}</view>
				<view class="agreement-links">
					<text class="agreement-link" @click.stop="$emit('privacy', 4)">{{ $t('《用户协议》') }}</text>
					<text class="agreement-link" @click.stop="$emit('privacy', 3)">{{ $t('《隐私协议》') }}</text>
				</view>
			</view>
			<view class="agreement-actions">
				<button class="agreement-button" @click="$emit('cancel')">{{ $t('我再想想') }}</button>
				<!-- #ifdef MP -->
				<button v-if="requestPhone" class="agreement-button confirm" open-type="getPhoneNumber"
					@getphonenumber="$emit('agree', $event)">{{ $t('同意') }}</button>
				<!-- #endif -->
				<button v-if="!requestPhone" class="agreement-button confirm" @click="$emit('agree')">{{ $t('同意') }}</button>
			</view>
		</view>
	</view>
</template>

<script setup>
defineProps({ requestPhone: Boolean });
defineEmits(['agree', 'cancel', 'privacy']);
</script>

<style scoped lang="scss">
.agreement-mask {
	position: fixed;
	top: 0;
	right: 0;
	bottom: 0;
	left: 0;
	z-index: 1000;
	display: flex;
	align-items: center;
	justify-content: center;
	background: rgba(0, 0, 0, 0.6);
}

.agreement-dialog {
	box-sizing: border-box;
	width: 600rpx;
	padding: 48rpx 40rpx;
	border-radius: 32rpx;
	background: #fff;
}

.agreement-message {
	text-align: center;
	color: #666;
	font-size: 32rpx;
	font-weight: 700;
	line-height: 48rpx;
}

.agreement-links {
	margin-top: 16rpx;
}

.agreement-link {
	color: #2979d9;
	white-space: nowrap;
}

.agreement-actions {
	display: flex;
	margin-top: 48rpx;
}

.agreement-button {
	flex: 1;
	padding: 0;
	border-radius: 12rpx;
	background: #f5f5f8;
	color: #222;
	font-size: 30rpx;
	font-weight: 600;
	line-height: 80rpx;

	&::after {
		border: 0;
	}

	&.confirm {
		margin-left: 24rpx;
		background: var(--view-theme, #e93323);
		color: #fff;
	}
}
</style>

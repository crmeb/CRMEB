<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { onLoad, onShow } from '@dcloudio/uni-app';
import PrizeIcon from './components/PrizeIcon.vue';
import routes from './routes.js';
import { drawLottery, getLotteryActivity } from './api.js';

const loading = ref(true);
const drawing = ref(false);
const activity = ref({
	config: {
		enabled: 1,
		activity_name: '好运抽奖',
		hero_title: '源头直达 · 好运到家',
		hero_subtitle: '购物享千元好礼',
		pool_title: '今日奖池',
		theme_color: '#F0442F',
		accent_color: '#FFB321',
		background_color: '#FFF1D0',
		rules: '',
	},
	prizes: [],
	winner_feed: [],
	remaining_chances: 0,
});
const reels = ref([null, null, null]);
const reelSpinning = ref([false, false, false]);
const spinPool = ref([]);
const reelTimers = [];
const resultDialog = ref({ visible: false, prize: null, message: '' });
let resultDialogResolver = null;
let drawLocked = false;
let drawRunId = 0;

const pageStyle = computed(() => ({
	'--theme-color': activity.value.config.theme_color || '#F0442F',
	'--accent-color': activity.value.config.accent_color || '#FFB321',
	'--page-color': activity.value.config.background_color || '#FFF1D0',
	backgroundImage: activity.value.config.background_image
		? `url(${activity.value.config.background_image})` : '',
}));

const poolMotionStyle = computed(() => ({
	animationDuration: `${Math.max(14, activity.value.prizes.length * 3.2)}s`,
}));

const winnerFeed = computed(() => {
	const source = activity.value.winner_feed || [];
	const count = Math.max(10, Math.min(20, Number(activity.value.config.winner_count || 10)));
	const realWinners = shuffled(source).slice(0, count);
	if (realWinners.length < count) {
		realWinners.push(...createFakeWinners(count - realWinners.length));
	}
	return shuffled(realWinners);
});

function shuffled(items) {
	return [...items].sort(() => Math.random() - .5);
}

function createFakeWinners(count = 10) {
	const surnames = ['张', '李', '王', '刘', '陈', '赵', '周', '吴', '孙', '徐', '朱', '胡'];
	const prizes = activity.value.prizes.length ? activity.value.prizes : [
		{ title: '100积分', reward_text: '100积分', prize_type: 'points', prize_icon: 'coin' },
		{ title: '优惠券', reward_text: '优惠券', prize_type: 'coupon', prize_icon: 'coupon' },
		{ title: '现金红包', reward_text: '现金红包', prize_type: 'cash', prize_icon: 'red_packet' },
	];
	return Array.from({ length: count }, (_, index) => {
		const prize = prizes[Math.floor(Math.random() * prizes.length)];
		const suffix = String(Math.floor(Math.random() * 10000)).padStart(4, '0');
		const usePhone = Math.random() > .65;
		return {
			user: usePhone ? `用户13****${suffix}` : `${surnames[Math.floor(Math.random() * surnames.length)]}***`,
			prize_title: prize.title,
			reward_text: prize.reward_text || prize.title,
			prize_type: prize.prize_type,
			is_mock: true,
			mock_key: `${Date.now()}-${index}-${suffix}`,
		};
	});
}

function normalizeReels() {
	const pool = buildSpinPool();
	reels.value = [pool[0], pool[1], pool[2]];
	reelSpinning.value = [false, false, false];
}

function buildSpinPool() {
	const pool = [...activity.value.prizes];
	const decorative = [
		{ id: -101, title: '好运积分', reward_text: '好运积分', prize_type: 'points' },
		{ id: -102, title: '惊喜优惠券', reward_text: '惊喜优惠券', prize_type: 'coupon' },
		{ id: -103, title: '幸运红包', reward_text: '幸运红包', prize_type: 'cash' },
	];
	for (const prize of decorative) {
		if (pool.length >= 3) break;
		pool.push(prize);
	}
	return pool;
}

async function loadActivity(silent = false) {
	if (!silent) loading.value = true;
	try {
		const res = await getLotteryActivity();
		activity.value = res.data || activity.value;
		if (!drawing.value) normalizeReels();
	} catch (error) {
		uni.showToast({ title: error?.msg || String(error || '加载失败'), icon: 'none' });
	} finally {
		loading.value = false;
	}
}

function startReels() {
	clearReels();
	const pool = buildSpinPool();
	spinPool.value = pool;
	reels.value = [pool[0], pool[1], pool[2]];
	reelSpinning.value = [true, true, true];
	for (let reelIndex = 0; reelIndex < 3; reelIndex += 1) {
		let cursor = reelIndex;
		reelTimers[reelIndex] = setInterval(() => {
			cursor = (cursor + 1) % pool.length;
			reels.value[reelIndex] = pool[cursor];
		}, 68 + reelIndex * 7);
	}
}

function clearReels() {
	reelTimers.forEach((timer) => clearInterval(timer));
	reelTimers.length = 0;
	reelSpinning.value = [false, false, false];
}

function wait(duration) {
	return new Promise((resolve) => setTimeout(resolve, duration));
}

async function slowReelToPrize(reelIndex, prize, runId) {
	await wait(reelIndex * 70);
	if (runId !== drawRunId) return;
	clearInterval(reelTimers[reelIndex]);
	const pool = spinPool.value;
	let cursor = Math.max(0, pool.findIndex((item) => item.id === reels.value[reelIndex]?.id));
	const steps = 5 + reelIndex;
	for (let step = 0; step < steps; step += 1) {
		if (runId !== drawRunId) return;
		cursor = (cursor + 1) % pool.length;
		reels.value[reelIndex] = pool[cursor];
		const progress = step / Math.max(1, steps - 1);
		await wait(25 + Math.round(progress * progress * 55));
	}
	if (runId !== drawRunId) return;
	reels.value[reelIndex] = prize;
	reelSpinning.value[reelIndex] = false;
}

async function stopAtPrize(prize, runId) {
	await Promise.all([0, 1, 2].map((reelIndex) => slowReelToPrize(reelIndex, prize, runId)));
	reelTimers.length = 0;
}

function showResultDialog(result, prize) {
	resultDialog.value = {
		visible: true,
		prize,
		message: result.win_message || `恭喜获得${prize.reward_text || prize.title}`,
	};
	return new Promise((resolve) => {
		resultDialogResolver = resolve;
	});
}

function confirmResultDialog() {
	resultDialog.value.visible = false;
	const resolve = resultDialogResolver;
	resultDialogResolver = null;
	resolve?.();
}

async function startDraw() {
	if (drawLocked || drawing.value) return;
	if (!activity.value.config.enabled) {
		uni.showToast({ title: '活动暂未开启', icon: 'none' });
		return;
	}
	if (activity.value.remaining_chances <= 0) {
		uni.showToast({ title: '抽奖次数不足', icon: 'none' });
		return;
	}
	if (!activity.value.prizes.length) {
		uni.showToast({ title: '奖池尚未配置', icon: 'none' });
		return;
	}
	drawLocked = true;
	const runId = ++drawRunId;
	drawing.value = true;
	startReels();
	try {
		const [res] = await Promise.all([drawLottery(), wait(3000)]);
		if (runId !== drawRunId) return;
		const result = res.data || {};
		const prize = result.prize || activity.value.prizes[0];
		if (!activity.value.prizes.some((item) => item.id === prize.id)) {
			activity.value.prizes.push(prize);
		}
		await stopAtPrize(prize, runId);
		if (runId !== drawRunId) return;
		activity.value.remaining_chances = result.remaining_chances;
		uni.vibrateShort?.();
		await wait(250);
		if (runId !== drawRunId) return;
		await showResultDialog(result, prize);
		if (runId !== drawRunId) return;
		// 用户确认后立即恢复静态错位奖项与可点击状态，后台刷新不阻塞下一次抽奖。
		drawing.value = false;
		normalizeReels();
		loadActivity(true);
	} catch (error) {
		if (runId === drawRunId) {
			clearReels();
			normalizeReels();
			uni.showToast({ title: error?.msg || String(error || '抽奖失败'), icon: 'none' });
		}
	} finally {
		if (runId === drawRunId) {
			drawing.value = false;
			drawLocked = false;
		}
	}
}

function showRules() {
	uni.showModal({
		title: '活动规则',
		content: activity.value.config.rules || '活动规则以平台实际配置为准。',
		showCancel: false,
		confirmText: '我知道了',
	});
}

function goBack() {
	const pages = getCurrentPages();
	if (pages.length > 1) uni.navigateBack();
	else uni.switchTab({ url: '/pages/index/index' });
}

function goRecords() {
	uni.navigateTo({ url: routes.record });
}

function goTasks() {
	uni.navigateTo({ url: routes.task });
}

onLoad(() => loadActivity());
onShow(() => {
	if (!loading.value && !drawing.value) loadActivity(true);
});
onBeforeUnmount(() => {
	drawRunId += 1;
	drawLocked = false;
	clearReels();
	confirmResultDialog();
});
</script>

<template>
	<view class="lottery-page" :style="pageStyle">
		<view class="safe-top" />
		<view class="topbar">
			<view class="topbar__back" @click="goBack">‹</view>
			<view class="topbar__cart">🛒</view>
			<view class="topbar__rules" @click="showRules">活动规则</view>
		</view>

		<view class="hero" :style="activity.config.banner_image ? { backgroundImage: `url(${activity.config.banner_image})` } : {}">
			<view class="hero__glow hero__glow--left" />
			<view class="hero__glow hero__glow--right" />
			<view class="hero__badge">{{ activity.config.activity_name }}</view>
			<view class="hero__title">{{ activity.config.hero_title }}</view>
			<view class="hero__ribbon">{{ activity.config.hero_subtitle }}</view>
			<view class="hero__scene">
				<text>🏡</text><text class="hero__road">🚚</text><text>🌾</text>
			</view>
		</view>

		<view class="content-shell" v-if="!loading">
			<view class="section-label"><text>◆</text>{{ activity.config.pool_title }}<text>◆</text></view>
			<view class="prize-pool">
				<view class="prize-pool__row" :class="{ 'prize-pool__row--moving': activity.prizes.length > 4 }" :style="poolMotionStyle">
					<view v-for="prize in activity.prizes" :key="prize.id" class="pool-prize">
						<PrizeIcon :type="prize.prize_type" />
						<text class="pool-prize__name">{{ prize.reward_text }}</text>
					</view>
					<view v-if="!activity.prizes.length" class="pool-prize pool-prize--empty">奖池配置中</view>
				</view>
			</view>

			<view class="winner-bar">
				<text class="winner-bar__speaker">📣</text>
				<swiper class="winner-bar__swiper" vertical circular autoplay :interval="2200" :duration="420">
					<swiper-item v-for="(winner, index) in winnerFeed" :key="`${winner.user}-${index}`">
						<view class="winner-bar__line">恭喜 {{ winner.user }} 抽中 <text>{{ winner.reward_text }}</text></view>
					</swiper-item>
				</swiper>
			</view>

			<view class="machine">
				<view class="machine__light-row"><view v-for="n in 15" :key="n" class="machine__light" /> </view>
				<view class="reels">
					<view v-for="(prize, index) in reels" :key="index" class="reel" :class="{ 'reel--rolling': reelSpinning[index], 'reel--stopped': drawing && !reelSpinning[index] }">
						<PrizeIcon v-if="prize" :type="prize.prize_type" size="large" />
						<text class="reel__name">{{ prize?.reward_text || prize?.title || '好运加载中' }}</text>
					</view>
				</view>
				<view class="machine__light-row machine__light-row--bottom"><view v-for="n in 15" :key="n" class="machine__light" /> </view>
			</view>

			<view class="chance">剩余抽奖次数 <text>{{ activity.remaining_chances }}</text> 次</view>
			<view class="action-row">
				<view class="side-action" @click="goTasks"><text>🎯</text><b>任务中心</b></view>
				<view class="draw-button" :class="{ 'draw-button--disabled': drawing || !activity.config.enabled }" @click="startDraw">
					<text>{{ drawing ? '好运滚动中' : '开始抽奖' }}</text>
					<small>{{ drawing ? '请稍候…' : '点击开启好运' }}</small>
				</view>
				<view class="side-action" @click="goRecords"><text>🎁</text><b>我的奖品</b></view>
			</view>

			<view class="rules-card">
				<view class="rules-card__title">活动规则</view>
				<view v-for="(line, index) in (activity.config.rules || '').split('\n').filter(Boolean)" :key="index" class="rules-card__line">
					<view class="rules-card__dot" />{{ line }}
				</view>
				<view v-if="!activity.config.rules" class="rules-card__line"><view class="rules-card__dot" />活动规则以平台实际配置为准。</view>
			</view>
		</view>
		<view v-else class="loading-panel">好运加载中…</view>

		<view v-if="resultDialog.visible" class="result-mask">
			<view class="result-dialog">
				<view class="result-dialog__spark result-dialog__spark--left">✦</view>
				<view class="result-dialog__spark result-dialog__spark--right">✦</view>
				<view class="result-dialog__badge">恭喜中奖</view>
				<view class="result-dialog__icon">
					<PrizeIcon v-if="resultDialog.prize" :type="resultDialog.prize.prize_type" size="large" />
				</view>
				<view class="result-dialog__prize">{{ resultDialog.prize?.reward_text || resultDialog.prize?.title }}</view>
				<view class="result-dialog__message">{{ resultDialog.message }}</view>
				<view class="result-dialog__button" @click="confirmResultDialog">开心收下</view>
			</view>
		</view>
	</view>
</template>

<style lang="scss" scoped>
.lottery-page {
	--theme-color: #f0442f;
	--accent-color: #ffb321;
	--page-color: #fff1d0;
	min-height: 100vh;
	padding-bottom: calc(40rpx + env(safe-area-inset-bottom));
	background-color: var(--page-color);
	background-position: top center;
	background-size: cover;
	color: #71200e;
}
.safe-top { height: env(safe-area-inset-top); }
.topbar { position: relative; z-index: 8; display: flex; align-items: center; height: 88rpx; padding: 0 26rpx; background: var(--theme-color); color: #fff; }
.topbar__back { font-size: 72rpx; line-height: 70rpx; }
.topbar__cart { margin-left: auto; font-size: 39rpx; }
.topbar__rules { margin-left: 22rpx; padding: 12rpx 24rpx; border: 3rpx solid rgba(255,255,255,.9); border-radius: 34rpx; font-size: 25rpx; font-weight: 700; }
.hero { position: relative; overflow: hidden; height: 430rpx; padding-top: 34rpx; background: radial-gradient(circle at 50% 28%, #ff7f43 0, var(--theme-color) 56%, #e51d1d 100%); background-position: center; background-size: cover; text-align: center; color: #fff; }
.hero::after { content: ''; position: absolute; right: -80rpx; bottom: -95rpx; left: -80rpx; height: 190rpx; border-radius: 50% 50% 0 0; background: linear-gradient(#ffd462, #61a635); opacity: .72; }
.hero__badge { display: inline-block; padding: 7rpx 26rpx; border: 2rpx solid #ffe8aa; border-radius: 30rpx; background: rgba(167,16,11,.28); font-size: 24rpx; font-weight: 700; letter-spacing: 5rpx; }
.hero__title { position: relative; z-index: 2; margin: 24rpx auto 0; width: 650rpx; padding: 27rpx 12rpx; border: 8rpx solid #ffab25; border-radius: 62rpx 62rpx 46rpx 46rpx; background: linear-gradient(#fffcef, #ffe6ae); box-shadow: inset 0 0 0 5rpx #fff6c9, 0 9rpx 0 #d82610; color: #d51b17; font-size: 49rpx; font-weight: 1000; text-shadow: 0 4rpx 0 #fff; }
.hero__ribbon { position: relative; z-index: 3; margin: -7rpx auto 0; width: 460rpx; padding: 12rpx 20rpx; border-radius: 0 0 34rpx 34rpx; background: linear-gradient(90deg, #f23a19, #ff6b22, #e82b16); box-shadow: 0 6rpx 0 #bd1d0e; font-size: 29rpx; font-weight: 900; }
.hero__scene { position: absolute; z-index: 4; right: 0; bottom: 14rpx; left: 0; display: flex; align-items: flex-end; justify-content: space-around; font-size: 76rpx; }
.hero__road { font-size: 92rpx; transform: translateY(5rpx); }
.hero__glow { position: absolute; width: 130rpx; height: 130rpx; border-radius: 50%; background: radial-gradient(circle, #ffe27a 0 8%, transparent 10% 100%); opacity: .5; }
.hero__glow--left { top: 30rpx; left: 40rpx; }.hero__glow--right { top: 90rpx; right: 25rpx; }
.content-shell { position: relative; z-index: 5; margin-top: -8rpx; padding: 0 20rpx; }
.section-label { position: relative; z-index: 2; margin: -15rpx auto -6rpx; width: 390rpx; padding: 16rpx 30rpx; border: 5rpx solid #ffcf64; border-radius: 45rpx; background: linear-gradient(#ff8730, #f23819); box-shadow: inset 0 0 0 3rpx #ffb23c, 0 7rpx 0 #c62a12; color: #fff; text-align: center; font-size: 34rpx; font-weight: 900; }
.section-label text { margin: 0 22rpx; color: #fff0af; font-size: 20rpx; }
.prize-pool { box-sizing: border-box; height: 210rpx; overflow: hidden; padding: 30rpx 18rpx 18rpx; border: 7rpx solid #ffbd42; border-radius: 38rpx; background: rgba(255,247,210,.96); box-shadow: inset 0 0 0 4rpx #fff8dc, 0 8rpx 0 #e25a20; white-space: nowrap; }
.prize-pool__row { display: inline-flex; gap: 14rpx; height: 150rpx; will-change: transform; }
.prize-pool__row--moving { animation-name: poolGlide; animation-timing-function: ease-in-out; animation-iteration-count: infinite; animation-direction: alternate; }
@keyframes poolGlide { 0%, 6% { transform: translateX(0); } 94%, 100% { transform: translateX(calc(-100% + 620rpx)); } }
.pool-prize { display: inline-flex; flex-direction: column; align-items: center; justify-content: center; width: 148rpx; height: 142rpx; border: 3rpx solid #ffd18a; border-radius: 20rpx; background: linear-gradient(#fffdf2, #fff0c2); box-shadow: 0 6rpx 10rpx rgba(167,57,8,.12); }
.pool-prize__name { max-width: 135rpx; overflow: hidden; color: #df321e; font-size: 23rpx; font-weight: 800; text-overflow: ellipsis; }
.pool-prize--empty { width: 660rpx; color: #ba6c33; }
.winner-bar { display: flex; align-items: center; height: 72rpx; margin: 24rpx 2rpx 18rpx; padding: 0 20rpx; border: 4rpx solid #ffab39; border-radius: 36rpx; background: linear-gradient(90deg, #f14220, #ff6b22, #e8241d); box-shadow: inset 0 0 0 2rpx #ffcf62; color: #fff; }
.winner-bar__speaker { font-size: 34rpx; }.winner-bar__swiper { flex: 1; height: 70rpx; margin-left: 10rpx; }
.winner-bar__line { overflow: hidden; line-height: 70rpx; font-size: 23rpx; white-space: nowrap; text-overflow: ellipsis; }.winner-bar__line text { color: #fff165; font-weight: 900; }
.machine { position: relative; padding: 36rpx 28rpx; border: 10rpx solid #f04a1b; border-radius: 42rpx; background: linear-gradient(#ff9c38, #ff672b); box-shadow: inset 0 0 0 6rpx #ffcf66, 0 10rpx 0 #cb2c14; }
.reels { display: flex; gap: 12rpx; }.reel { display: flex; flex: 1; flex-direction: column; align-items: center; justify-content: center; height: 245rpx; overflow: hidden; border: 7rpx solid #ffc968; border-radius: 25rpx; background: linear-gradient(#fffef0, #ffe9b5); box-shadow: inset 0 -40rpx 0 #f13e24, 0 0 0 3rpx #fff3cb; }
.reel__name { position: relative; z-index: 3; width: 100%; margin-top: 15rpx; overflow: hidden; color: #fff; font-size: 25rpx; font-weight: 900; text-align: center; text-overflow: ellipsis; white-space: nowrap; }
.reel--rolling :deep(.prize-icon) { animation: reelPulse .18s linear infinite; }
.reel--stopped { box-shadow: inset 0 -40rpx 0 #f13e24, 0 0 0 4rpx #fff3cb, 0 0 28rpx rgba(255,245,118,.9); }
@keyframes reelPulse { 0% { transform: translateY(-14rpx) scale(1.1); opacity: .6; } 100% { transform: translateY(14rpx) scale(1.18); opacity: 1; } }
.machine__light-row { position: absolute; top: 9rpx; right: 25rpx; left: 25rpx; display: flex; justify-content: space-around; }.machine__light-row--bottom { top: auto; bottom: 9rpx; }.machine__light { width: 10rpx; height: 10rpx; border-radius: 50%; background: #fff28c; box-shadow: 0 0 8rpx #fff; }
.chance { margin: 27rpx auto 20rpx; width: 390rpx; padding: 13rpx 25rpx; border: 3rpx solid #fff; border-radius: 40rpx; background: #c9f3bc; box-shadow: 0 4rpx 10rpx rgba(70,133,39,.2); text-align: center; font-size: 28rpx; font-weight: 800; }.chance text { margin: 0 10rpx; color: #e72816; font-size: 42rpx; }
.action-row { display: flex; align-items: center; justify-content: center; gap: 14rpx; }
.side-action { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 150rpx; height: 130rpx; border: 5rpx solid #ffd06c; border-radius: 50rpx 50rpx 38rpx 38rpx; background: linear-gradient(#ffbd26, #ff7919); box-shadow: inset 0 0 0 3rpx #fff1a8, 0 8rpx 0 #d84a17; color: #fff; }.side-action text { font-size: 42rpx; }.side-action b { font-size: 22rpx; }
.draw-button { display: flex; flex: 1; flex-direction: column; align-items: center; justify-content: center; height: 142rpx; border: 7rpx solid #ff9470; border-radius: 70rpx; background: linear-gradient(#ff6946, #ed1719 70%); box-shadow: inset 0 0 0 4rpx #ffb18f, 0 10rpx 0 #be2116, 0 12rpx 22rpx rgba(188,33,13,.3); color: #fff; text-shadow: 0 4rpx 0 #c92417; }.draw-button text { font-size: 48rpx; font-weight: 1000; }.draw-button small { margin-top: 2rpx; font-size: 20rpx; }.draw-button--disabled { pointer-events: none; filter: grayscale(.35); opacity: .72; }
.rules-card { margin-top: 34rpx; padding: 26rpx 28rpx; border: 4rpx solid #ffd589; border-radius: 34rpx; background: rgba(255,252,235,.94); box-shadow: 0 7rpx 18rpx rgba(162,67,11,.13); }.rules-card__title { display: inline-block; margin-bottom: 12rpx; padding: 8rpx 20rpx; border-radius: 25rpx; background: #fff0bd; color: #d92a17; font-size: 28rpx; font-weight: 900; }.rules-card__line { display: flex; align-items: flex-start; padding: 5rpx 0; color: #6d361d; font-size: 24rpx; line-height: 1.55; }.rules-card__dot { flex: 0 0 auto; width: 12rpx; height: 12rpx; margin: 12rpx 14rpx 0 0; border-radius: 50%; background: linear-gradient(#ffbc26, #f15316); }
.loading-panel { padding-top: 200rpx; text-align: center; color: #b85124; }
.result-mask { position: fixed; z-index: 99; top: 0; right: 0; bottom: 0; left: 0; display: flex; align-items: center; justify-content: center; padding: 40rpx; background: rgba(92,18,5,.68); backdrop-filter: blur(5px); }
.result-dialog { position: relative; width: 560rpx; padding: 64rpx 42rpx 40rpx; border: 8rpx solid #ffc955; border-radius: 50rpx; background: radial-gradient(circle at 50% 22%, #fffde0 0, #fff1b9 48%, #ffce66 100%); box-shadow: inset 0 0 0 5rpx #fff5be, 0 14rpx 0 #c92d16, 0 24rpx 54rpx rgba(84,14,2,.38); text-align: center; }
.result-dialog::before { content: ''; position: absolute; top: -25rpx; right: 42rpx; left: 42rpx; height: 54rpx; border: 5rpx solid #ffbd42; border-radius: 50%; background: linear-gradient(#ff6540, #df1f18); box-shadow: inset 0 0 0 3rpx #ff9c56; }
.result-dialog__badge { position: relative; z-index: 2; display: inline-block; margin-top: -69rpx; padding: 16rpx 58rpx; border: 4rpx solid #ffd671; border-radius: 42rpx; background: linear-gradient(#ff7650, #e62b1d); box-shadow: 0 6rpx 0 #bd2115; color: #fff; font-size: 38rpx; font-weight: 1000; text-shadow: 0 3rpx 0 #b31e15; }
.result-dialog__icon { display: flex; align-items: center; justify-content: center; height: 164rpx; margin-top: 28rpx; }
.result-dialog__prize { color: #d92a17; font-size: 38rpx; font-weight: 1000; text-shadow: 0 3rpx 0 #fff; }
.result-dialog__message { margin-top: 18rpx; color: #873719; font-size: 27rpx; line-height: 1.55; }
.result-dialog__button { margin-top: 32rpx; padding: 22rpx 30rpx; border: 5rpx solid #ff9b62; border-radius: 44rpx; background: linear-gradient(#ff6643, #e5231c); box-shadow: inset 0 0 0 3rpx #ffac80, 0 7rpx 0 #b92116; color: #fff; font-size: 32rpx; font-weight: 900; text-shadow: 0 3rpx 0 #b51f15; }
.result-dialog__spark { position: absolute; color: #fff2a2; font-size: 56rpx; animation: spark 1.2s ease-in-out infinite alternate; }.result-dialog__spark--left { top: 92rpx; left: 42rpx; }.result-dialog__spark--right { top: 130rpx; right: 42rpx; animation-delay: .35s; }
@keyframes spark { from { transform: scale(.65) rotate(-12deg); opacity: .5; } to { transform: scale(1.15) rotate(12deg); opacity: 1; } }
</style>

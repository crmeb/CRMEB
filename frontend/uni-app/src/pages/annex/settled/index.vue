<template>
	<view v-if="status == -1 && !inloading" :style="colorStyle">
			<view class='merchantsSettled'>
				<image mode="widthFix" class="merchantBg" :src="headerBg" alt="" />
					<view class='list'>
						<view class="item">
							<view class="acea-row row-middle row-between">
								<!-- <i class="icon iconfont icon-qiye"></i> -->
								<text class="item-name">{{$t(`用户昵称`)}}</text>
								<view class="text-right">{{ form.nickname }}</view>
							</view>
						</view>
						<view class="item">
							<view class="acea-row row-middle row-between">
								<!-- <i class="icon iconfont icon-yonghu3"></i> -->
								<text class="item-name">{{$t(`用户ID`)}}</text>
								<view class="fs-28 text-right">{{ form.uid }}</view>
							</view>
						</view>
						<view class="item">
							<view class="acea-row row-middle row-between">
								<!-- <i class="icon iconfont icon-shoujihao"></i> -->
								<text class="item-name">{{$t(`分销员姓名`)}}</text>
								<input class="text-right" type="text" :placeholder="$t(`请输入分销员姓名`)" v-model="form.real_name" placeholder-class='placeholder' />
							</view>
						</view><view class="item">
							<view class="acea-row row-middle row-between">
								<!-- <i class="icon iconfont icon-shoujihao"></i> -->
								<text class="item-name">{{$t(`联系电话`)}}</text>
								<input class="text-right" type="text" :placeholder="$t(`请输入手机号`)" v-model="form.phone" placeholder-class='placeholder' />
							</view>
						</view>
						<view class="item rel">
							<view class="acea-row row-middle">
								<!-- <i class="icon iconfont icon-yanzhengma"></i> -->
								<text class="item-name">{{$t(`验证码`)}}</text>
								<input type="text" :placeholder="$t(`填写验证码`)" v-model="form.code" class="codeIput" placeholder-class='placeholder' />
								<button class="code" :disabled="disabled" :class="disabled === true ? 'on' : ''"
									@click="code">
									{{ codeText }}
								</button>
						
							</view>
						</view>
						<view class="item">
							<view class="acea-row row-middle row-between">
								<!-- <i class="icon iconfont icon-shoujihao"></i> -->
								<text class="item-name">{{$t(`申请理由`)}}</text>
								<textarea class="text-area" :placeholder="$t(`请输入申请理由`)" v-model="form.content" cols="3" rows="4" placeholder-class='placeholder'></textarea>
							</view>
						</view>
						<view class="item no-border  acea-row row-middle">
							<checkbox-group @change='ChangeIsAgree'>
								<checkbox class="checkbox" :checked="isAgree ? true : false" backgroundColor="#ffffff" activeBackgroundColor="var(--view-theme, #E93323)" activeBorderColor="var(--view-theme, #E93323)" iconColor="#ffffff" />{{$t(`已阅读并同意`)}}
							</checkbox-group>
							<button class="settleAgree" @click="openProtocol">《{{$t(`分销员协议`)}}》</button>
						</view>
						<button class='submitBtn' :class="isAgree === true ? 'on':''"
							@click="formSpeadSubmit">{{$t(`提交申请`)}}</button>
					</view>
			</view>

		<view class="settlementAgreement" v-if="showProtocol">
			<view class="setAgCount">
				<i class="icon iconfont icon-cha" @click="showProtocol = false"></i>
				<div class="title">{{ $t(`分销说明`)}}</div>
				<view class="content">
					<mp-html :content="protocol" :tag-style="tagStyle" />
				</view>
			</view>
		</view>
		<view class='loadingicon acea-row row-center-wrapper' v-if="loading">
			<text class='loading iconfont icon-jiazai' :hidden='loading==false'></text>
		</view>
		<!-- #ifdef MP -->
		<authorize @onLoadFun="onLoadFun" :isAuto="isAuto" :isShowAuth="isShowAuth" @authColse="authColse"></authorize>
		<!-- #endif -->
		<Verify ref="verify" @success="successVerify" :captchaType="captchaType" :imgSize="{ width: '330px', height: '155px' }"
			></Verify>
	</view>
	<view class="settledSuccessMain" v-else-if='status == 0'>
		<view class="settledSuccessful">
			<image class="image" src="../static/success.png" alt="" />
				<view class="title">{{$t(`恭喜，您的资料提交成功！`)}}</view>
				<view class="goHome" hover-class="none" @click="goHome">
					{{$t(`返回首页`)}}
				</view>
		</view>
	</view>
	<view class="settledSuccessMain" v-else-if='status == 1'>
		<view class="settledSuccessful">
			<image class="image" src="../static/success.png" alt="" />
				<view class="title">{{$t(`恭喜，您的资料通过审核！`)}}</view>
				<view class="goHome" hover-class="none" @click="goHome">
					{{$t(`返回首页`)}}
				</view>
		</view>
	</view>
	<view class="settledSuccessMain" v-else-if='status == 2'>
		<view class="settledSuccessful">
			<image class="image" src="../static/error.png" alt="" />
				<view class="title">{{$t(`您的申请未通过！`)}}</view>
				<view class="info" v-if="refusal_reason">{{refusal_reason}}</view>
				<view class="again" hover-class="none" @click="applyAgain">
					{{$t(`重新申请`)}}
				</view>
				<view class="goHome" hover-class="none" @click="goHome">
					{{$t(`返回首页`)}}
				</view>
		</view>
		
	</view>
</template>
<script setup>
	import {
		toLogin
	} from '@/libs/login.js';
	import {
		getCodeApi,
		registerVerify,
		userSpreadInfo,
		spreadCreateApi
	} from '@/api/store.js';
	import {
		ref,
		computed
	} from 'vue';
	import {
		onLoad
	} from '@dcloudio/uni-app';
	import {
		useAppStore
	} from '@/store/modules/app';
	import {
		storeToRefs
	} from 'pinia';
	// #ifdef MP
	import authorize from '@/components/Authorize';
	// #endif
	import {
		useColorTheme
	} from '@/composables/useColorTheme';
	import Verify from '@/components/Verify/index.vue';
	import {
		useSendVerifyCode
	} from '@/composables/useSendVerifyCode';
	import util from '@/utils/util.js';
	import i18n from '@/utils/lang.js';
	import { HTTP_REQUEST_URL } from '@/config/app';
	const app = getApp();

	const {
		colorStyle
	} = useColorTheme();

	// SendVerifyCode mixin 的验证码倒计时（原 data.text 现名 codeText）
	const {
		disabled,
		codeText,
		captchaType,
		sendCode
	} = useSendVerifyCode();

	const appStore = useAppStore();
	const {
		isLogin
	} = storeToRefs(appStore);

	// ---------- data ----------
	const inloading = ref(true);
	const status = ref(-1);
	const isAuto = ref(false); //没有授权的不会自动授权
	const isShowAuth = ref(false); //是否隐藏授权
	const isAgree = ref(false);
	const showProtocol = ref(false);
	const loading = ref(false);
	const form = ref({
		nickname: '',
		uid: '',
		phone: '',
		code: '',
		real_name: '',
		content: ''
	});
	const keyCode = ref("");
	const protocol = ref(app.globalData.sys_intention_agree);
	const tagStyle = ref({
		img: 'width:100%;display:block;',
		table: 'width:100%',
		video: 'width:100%'
	});
	const id = ref(0);
	const refusal_reason = ref("");
	// 短信验证码场景标识（与后端 register/verify 的 type 参数对应）
	const type = ref('agent');
	// 模板 ref：验证码弹层
	const verify = ref(null);

	// ---------- computed ----------
	const headerBg = computed(() => {
		return HTTP_REQUEST_URL + '/statics/images/spread_apply.jpg';
	});

	onLoad((options) => {
		if (options.id) {
			id.value = options.id
			uni.showLoading({
				title: i18n.t(`正在加载中`),
			});
		}
		if (isLogin.value) {
			getInfo()
		} else {
			// #ifdef H5 || APP-PLUS
			toLogin();
			// #endif 
			// #ifdef MP
			isAuto.value = true;
			isShowAuth.value = true
			// #endif
		}

	});

	// ---------- methods ----------
	// 打开协议弹层（分销说明）
	function openProtocol() {
		showProtocol.value = true;
	}
	function code() {
		let phone = form.value.phone
		if (!phone) return util.Tips({
			title: i18n.t(`请填写手机号码`)
		});
		if (!/^1(3|4|5|7|8|9|6)\d{9}$/i.test(phone)) return util.Tips({
			title: i18n.t(`请输入正确的手机号码`)
		});
		verify.value.show()
	}
	function successVerify(data) {
		verify.value.hide()
		getCodeApi()
			.then(res => {
				keyCode.value = res.data.key;
				getCode(data);
			})
			.catch(res => {
				util.Tips({
					title: res
				});
			});
	}
	async function getCode(data) {
		await registerVerify({
				phone: form.value.phone,
				type: type.value,
				key: keyCode.value,
				captchaType: captchaType,
				captchaVerification: data.captchaVerification
			})
			.then(res => {
				sendCode()
				util.Tips({
					title: res.msg
				});
			})
			.catch(res => {
				util.Tips({
					title: res
				});
			});
	}
	// 授权回调
	function onLoadFun() {
		isShowAuth.value = false;
	}
	// 授权关闭
	function authColse(e) {
		isShowAuth.value = e
	}
	// 首页
	function goHome() {
		uni.switchTab({
			url: '/pages/index/index'
		});
	}
	function applyAgain() {
		status.value = -1
	}
	function ChangeIsAgree(e) {
		isAgree.value = !isAgree.value
	}
	function getInfo() {
		userSpreadInfo()
			.then((res) => {
				let data = res.data.user;
				id.value = data.id || 0;
				form.value.nickname = data.nickname || '';
				form.value.uid = data.uid || '';
				form.value.phone = data.phone || '';
				form.value.real_name = data.real_name || '';
				form.value.content = data.content || '';
				status.value = data.status;
				refusal_reason.value = data.refusal_reason;
				protocol.value = res.data.agreement.content
				inloading.value = false
			})
			.catch((err) => {
				return util.Tips({
					title: err
				});
			});
	}
	function formSpeadSubmit() {
		if (!isAgree.value) return util.Tips({
			title: i18n.t(`请阅读并同意分销员协议`)
		});
		if (!form.value.real_name) return util.Tips({
			title: i18n.t(`请输入分销员姓名`)
		});
		if (!form.value.phone) return util.Tips({
			title: i18n.t(`请输入手机号`)
		});
		if (!form.value.code) return util.Tips({
			title: i18n.t(`请填写验证码`)
		});
		spreadCreateApi(id.value, form.value)
			.then((res) => {
				getInfo()
			})
			.catch((err) => {
				return util.Tips({
					title: err
				});
			});
	}
</script>

<style scoped lang="scss">
	.uni-input-placeholder {
		color: #B2B2B2;
	}

	.item-name {
		width: 190rpx;
	}

	.uni-list-cell {
		position: relative;

		.iconfont {
			font-size: 14px;
			color: #7a7a7a;
			position: absolute;
			right: 15px;
			top: 7rpx;
		}

		.icon-guanbi2 {
			right: 35px;
		}
	}

	.merchantsSettled {
		height: 100vh;
		overflow-y: scroll;
		background: linear-gradient(#fd3d1d 0%, #fd151b 100%);
		padding-bottom: 30px;
	}

	.merchantsSettled .merchantBg {
		width: 750rpx;
		width: 100%;
	}

	.merchantsSettled .list {
		background-color: #fff;
		border-radius: 12px;
		padding: 22px 0;
		margin: 0 15px;
		// position: absolute;
		// top: 300rpx;
		position: sticky;
		margin-top: -60px;
		width: calc(100% - 30px);
	}


	.merchantsSettled .list .item {
		padding: 50rpx 0 20rpx;
		border-bottom: 1rpx solid #eee;
		position: relative;
		margin: 0 20px;
		.text-area{
			height: 200rpx;
			margin-top: 10rpx;
			font-size: 24rpx;
		}
		&.no-border {
			border-bottom: none;
			padding-left: 0;
			padding-right: 0;
		}


	}

	.acea-row {
		display: -webkit-box;
		display: -moz-box;
		display: -webkit-flex;
		display: -ms-flexbox;
		display: flex;
		-webkit-box-lines: multiple;
		-moz-box-lines: multiple;
		-o-box-lines: multiple;
		-webkit-flex-wrap: wrap;
		-ms-flex-wrap: wrap;
		flex-wrap: wrap;
	}


	.acea-row.row-middle {
		-webkit-box-align: center;
		-moz-box-align: center;
		-o-box-align: center;
		-ms-flex-align: center;
		-webkit-align-items: center;
		align-items: center;
		padding-left: 2px;
	}

	.acea-row.row-column {
		-webkit-box-orient: vertical;
		-moz-box-orient: vertical;
		-o-box-orient: vertical;
		-webkit-flex-direction: column;
		-ms-flex-direction: column;
		flex-direction: column;
	}

	.acea-row.row-center-wrapper {
		-webkit-box-align: center;
		-moz-box-align: center;
		-o-box-align: center;
		-ms-flex-align: center;
		-webkit-align-items: center;
		align-items: center;
		-webkit-box-pack: center;
		-moz-box-pack: center;
		-o-box-pack: center;
		-ms-flex-pack: center;
		-webkit-justify-content: center;
		justify-content: center;
	}


	.uni-list-cell-db {
		position: relative;
	}

	.wenhao {
		width: 34rpx;
		height: 34rpx;
		display: flex;
		align-items: center;
		justify-content: center;
		font-size: 28rpx;
		border-radius: 50%;
		background: #E3E3E3;
		color: #ffffff !important;
		margin-left: 4rpx;
		position: absolute;
		left: 122rpx;
	}

	.merchantsSettled .list .item .imageCode {
		position: absolute;
		top: 7px;
		right: 0;
	}

	.merchantsSettled .list .item .icon {
		font-size: 40rpx;
		color: #b4b1b4;
	}

	.merchantsSettled .list .item input {
		width: 400rpx;
		font-size: 28rpx;
		// margin-left: 30px;
	}

	.merchantsSettled .list .item .placeholder {
		color: #b2b2b2;
		font-size: 28rpx
	}

	.merchantsSettled .default {
		padding: 0 30rpx;
		height: 90rpx;
		background-color: #fff;
		margin-top: 23rpx;
	}

	.merchantsSettled .default checkbox {
		margin-right: 15rpx;
	}

	.merchantsSettled .acea-row uni-image {
		width: 20px;
		height: 20px;
		display: block;
	}

	.merchantsSettled .list .item .codeIput {
		width: 125px;
	}

	.uni-input-input {
		display: block;
		height: 100%;
		background: none;
		color: inherit;
		opacity: 1;
		-webkit-text-fill-color: currentcolor;
		font: inherit;
		line-height: inherit;
		letter-spacing: inherit;
		text-align: inherit;
		text-indent: inherit;
		text-transform: inherit;
		text-shadow: inherit;
	}

	.merchantsSettled .list .item .code {
		position: absolute;
		width: 93px;
		line-height: 27px;
		border: 1px solid #E93323;
		border-radius: 15px;
		color: #E93323;
		text-align: center;
		bottom: 8px;
		right: 0;
		font-size: 12px;
	}

	.merchantsSettled .list .item .code.on {
		background-color: #bbb;
		color: #fff;
		border-color: #bbb;
	}

	.merchantsSettled .submitBtn {
		width: 588rpx;
		margin: 0 auto;
		height: 86rpx;
		border-radius: 25px;
		text-align: center;
		line-height: 86rpx;
		font-size: 15px;
		color: #fff;
		background: #E3E3E3;
		margin-top: 25px;
	}

	.merchantsSettled .submitBtn.on {
		background: #E93323;
	}

	uni-checkbox-group,
	.settleAgree {
		display: inline-block;
		font-size: 24rpx;
	}

	uni-checkbox-group {
		color: #b2b2b2;
	}

	.settleAgree {
		color: #E93323;
		// position: relative;
		// top: 2px;
		// left: 8px;
	}

	.merchantsSettled uni-checkbox .uni-checkbox-wrapper {
		width: 30rpx;
		height: 30rpx;
		border: 2rpx solid #C3C3C3;
		border-radius: 15px;
	}

	.settlementAgreement {
		width: 100%;
		height: 100%;
		position: fixed;
		top: 0;
		left: 0;
		background: rgba(0, 0, 0, .5);
		z-index: 10;
	}

	.settlementAgreement .setAgCount {
		background: #fff;
		width: 656rpx;
		height: 458px;
		position: absolute;
		top: 50%;
		left: 50%;
		border-radius: 12rpx;
		-webkit-border-radius: 12rpx;
		padding: 52rpx;
		-webkit-transform: translate(-50%, -50%);
		-moz-transform: translate(-50%, -50%);
		transform: translate(-50%, -50%);
		overflow: hidden;

		.content {
			height: 900rpx;
			overflow-y: scroll;

:deep(p){
				font-size: 13px;
				line-height: 22px;
			}

:deep(img){
				max-width: 100%;
			}
		}
	}

	.settlementAgreement .setAgCount .icon {
		font-size: 42rpx;
		color: #b4b1b4;
		position: absolute;
		top: 15rpx;
		right: 15rpx;

	}

	.settlementAgreement .setAgCount .title {
		color: #333;
		font-size: 32rpx;
		text-align: center;
		font-weight: bold;
	}

	.settlementAgreement .setAgCount .content {
		margin-top: 32rpx;
		color: #333;
		font-size: 26rpx;
		line-height: 22px;
		text-align: justify;
		text-justify: distribute-all-lines;
		height: 756rpx;
		overflow-y: scroll;
	}

	.settledSuccessMain {
		height: 100vh;
		display: flex;
		flex-direction: column;
		background: #fff;
	}

	.settledSuccessful {
		flex: 1;
		width: 100%;
		padding: 0 56px;
		height: auto;
		background: #fff;
		text-align: center;
	}

	.settledSuccessful .image {
		width: 189px;
		height: 157px;
		margin-top: 66px;
	}

	.settledSuccessful .title {
		color: #333333;
		font-size: 16px;
		font-weight: bold;
		margin-top: 35px;
	}

	.settledSuccessful .info {
		color: #999;
		font-size: 26rpx;
		margin-top: 18rpx;
	}

	.settledSuccessful .goHome {
		margin: 20px auto 0;
		line-height: 43px;
		color: #282828;
		font-size: 15px;
		border: 1px solid #B4B4B4;
		border-radius: 60px;
	}

	.settledSuccessful .again {
		margin: 30px auto 0;
		line-height: 43px;
		color: #fff;
		font-size: 15px;
		background-color: #E93323;
		border-radius: 60px;
	}

:deep(uni-checkbox .uni-checkbox-input){
		width: 15px;
		height: 15px;
		position: relative;
	}

:deep(uni-checkbox .uni-checkbox-input.uni-checkbox-input-checked:before){
		font-size: 14px;
	}

:deep(uni-checkbox .uni-checkbox-input-checked){
		background-color: #fd151b !important;
	}

	.loadingicon {
		height: 100vh;
		overflow: hidden;
		position: absolute;
		top: 0;
		left: 0;
	}

	.icon-xiangyou {
		font-size: 22rpx;
	}

	// #ifdef MP
	checkbox-group {
		display: inline-block;
	}

	// #endif
	.setAgCount {
:deep(table){
			border: 1rpx solid #DDD;
			border-bottom: none;
			border-right: none;
		}

:deep(td),
		th {
			padding: 5rpx 10rpx;
			border-bottom: 1rpx solid #DDD;
			border-right: 1rpx solid #DDD;
		}
	}
</style>

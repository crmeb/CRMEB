<template>
	<view class="personal-data" :style="colorStyle">
		<form @submit="formSubmit">
			<view class="section-title">
				<text>{{$t(`个人资料`)}}</text>
				<text v-if="userInfo.uid" class="user-id">{{$t(`ID：`)}}{{userInfo.uid}}</text>
			</view>
			<view class="list">
				<view class="item">
					<view>{{$t(`头像`)}}</view>
					<view class="avatar-box" v-if="!mp_is_new" @click.stop='uploadpic'>
						<image :src="userInfo.avatar"></image>
					</view>
					<button v-else class="avatar-box" open-type="chooseAvatar" @chooseavatar="onChooseAvatar">
						<image :src="userInfo.avatar"></image>
					</button>
				</view>
				<view class="item">
					<view>{{$t(`昵称`)}}</view>
					<view class="input">
						<!-- #ifdef MP-WEIXIN -->
						<input type="nickname" name="nickname" :maxlength="10"
							:value="userInfo.nickname" @input="onNicknameInput" />
						<!-- #endif -->
						<!-- #ifndef MP-WEIXIN -->
						<input type="text" name="nickname" :maxlength="10"
							v-model="userInfo.nickname" />
						<!-- #endif -->
					</view>
				</view>
				<view class="item">
					<view>{{$t(`邮箱`)}}</view>
					<view class="input">
						<input type="text" name="email" :maxlength="64" v-model="userInfo.email"
							:placeholder="$t(`请输入邮箱`)" />
					</view>
				</view>
				<view class="item">
					<view>{{$t(`真实姓名`)}}</view>
					<view class="input">
						<input type="text" name="real_name" :maxlength="25" v-model="userInfo.real_name"
							:placeholder="$t(`请输入真实姓名`)" />
					</view>
				</view>
				<view class="item">
					<view>{{$t(`身份证号`)}}</view>
					<view class="input">
						<input type="text" name="card_id" :maxlength="18"
							:placeholder="userInfo.card_id || $t(`请输入身份证号`)" />
					</view>
				</view>
			</view>

			<view class="section-title">{{$t(`账号与安全`)}}</view>
			<view class="list">
				<navigator v-if="userInfo.phone" :render-link="false" url="/pages/users/user_phone/index?type=1"
					hover-class="none" class="item link">
					<text>{{$t(`更换手机号码`)}}</text>
					<text class="value">{{userInfo.phone}}</text>
				</navigator>
				<!-- #ifdef MP -->
				<button v-if="!userInfo.phone" class="item link bind-phone" open-type="getPhoneNumber" @getphonenumber="getphonenumber">
					<text>{{$t(`手机号码`)}}</text>
					<text class="value">{{$t(`点击绑定手机号`)}}</text>
				</button>
				<!-- #endif -->
				<!-- #ifndef MP -->
				<navigator v-if="!userInfo.phone" :render-link="false" url="/pages/users/user_phone/index" hover-class="none" class="item link">
					<text>{{$t(`手机号码`)}}</text>
					<text class="value">{{$t(`点击绑定手机号`)}}</text>
				</navigator>
				<!-- #endif -->
				<!-- #ifdef H5 || APP-PLUS -->
				<navigator v-if="userInfo.phone && !isWeixin" :render-link="false" url="/pages/users/user_pwd_edit/index"
					hover-class="none" class="item link">
					<text>{{$t(`修改密码`)}}</text>
				</navigator>
				<!-- #endif -->
				<navigator :render-link="false" url="/pages/users/user_cancellation/index" hover-class="none" class="item link">
					<text>{{$t(`账号注销`)}}</text>
					<text class="value">{{$t(`注销后无法恢复`)}}</text>
				</navigator>
			</view>

			<view class="section-title">{{$t(`常用设置`)}}</view>
			<view class="list">
				<navigator :render-link="false" url="/pages/users/user_address_list/index" hover-class="none" class="item link">
					<text>{{$t(`地址管理`)}}</text>
				</navigator>
				<navigator v-if="userInfo.invioce_func" :render-link="false" url="/pages/users/user_invoice_list/index"
					hover-class="none" class="item link">
					<text>{{$t(`发票管理`)}}</text>
				</navigator>
				<!-- #ifdef MP -->
				<view class="item link" @click="Setting">
					<text>{{$t(`权限设置`)}}</text>
				</view>
				<!-- #endif -->
				<picker v-if="array.length > 1" class="language" @change="bindPickerChange" range-key="name" :value="setIndex" :range="array">
					<view class="item link">
						<text>{{$t(`语言切换`)}}</text>
						<text class="value">{{array[setIndex].name}}</text>
					</view>
				</picker>
				<!-- #ifdef APP-PLUS -->
				<view class="item link" @click="initData">
					<text>{{$t(`缓存大小`)}}</text>
					<text class="value">{{fileSizeString}}</text>
				</view>
				<view class="item link" @click="updateApp">
					<text>{{$t(`当前版本`)}}</text>
					<text class="value">{{version}}</text>
				</view>
				<!-- #endif -->
			</view>

			<view class="section-title">{{$t(`协议与隐私`)}}</view>
			<view class="list">
				<navigator :render-link="false" url="/pages/users/privacy/index?type=4" hover-class="none" class="item link">
					<text>{{$t(`用户协议`)}}</text>
				</navigator>
				<navigator :render-link="false" url="/pages/users/privacy/index?type=3" hover-class="none" class="item link">
					<text>{{$t(`隐私协议`)}}</text>
				</navigator>
			</view>

			<button class="modifyBnt" formType="submit">{{$t(`保存修改`)}}</button>
		</form>

		<!-- #ifdef H5 || APP-PLUS || MP -->
		<view class="logOut" @click="outLogin">{{$t(`退出登录`)}}</view>
		<!-- #endif -->
		<!-- #ifdef APP-PLUS -->
		<app-update ref="appUpdateRef" :force="true" :tabbar="false" :getVer='true' @isNew="isNew"></app-update>
		<!-- #endif -->
		<!-- #ifdef MP -->
		<!-- <authorize @onLoadFun="onLoadFun" :isAuto="isAuto" :isShowAuth="isShowAuth" @authColse="authColse"></authorize> -->
		<!-- #endif -->
		<canvas canvas-id="canvas" v-if="canvasStatus"
			:style="{width: canvasWidth + 'px', height: canvasHeight + 'px',position: 'absolute',left:'-100000px',top:'-100000px'}"></canvas>

	</view>
</template>

<script setup>
import { ref, watch, nextTick } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { storeToRefs } from 'pinia';
import {
	getUserInfo as getUserInfoApi,
	userEdit,
	getLogout,
	getLangList as getLangListApi,
	getLangJson,
	mpBindingPhone
} from '@/api/user.js';
import {
	switchH5Login,
} from '@/api/api.js';
import {
	toLogin
} from '@/libs/login.js';
import dayjs from "@/plugin/dayjs/dayjs.min.js";
import Cache from '@/utils/cache';
import { useColorTheme } from '@/composables/useColorTheme';
import { useAppStore } from '@/store/modules/app';
import util from '@/utils/util.js';
import i18n from '@/utils/lang.js';
import appUpdate from "@/components/update/app-update.vue";
// #ifdef MP
import authorize from '@/components/Authorize';
import Routine from '@/libs/routine';
// #endif
// #ifdef H5
import Auth from '@/libs/wechat';
// #endif

const { colorStyle } = useColorTheme();
let isWeixin = false;
// #ifdef H5
isWeixin = Auth.isWeixin();
// #endif
const appStore = useAppStore();
const { isLogin } = storeToRefs(appStore);

// ---------- data ----------
const userInfo = ref({});
const loginType = 'h5'; //app.globalData.loginType
const userIndex = ref(0);
const switchUserInfo = ref([]);
const isAuto = ref(false); //没有授权的不会自动授权
const isShowAuth = ref(false); //是否隐藏授权
const canvasWidth = ref("");
const canvasHeight = ref("");
const canvasStatus = ref(false);
const fileSizeString = ref('');
const version = ref('');
const array = ref([]);
const setIndex = ref(0);
const mp_is_new = Boolean(Cache.get('MP_VERSION_ISNEW'));
const appUpdateRef = ref(null);

// ---------- watch ----------
watch(isLogin, (newV, oldV) => {
	if (newV) {
		getUserInfo();
	}
}, { deep: true });

// ---------- 生命周期 ----------
onLoad(() => {
	if (isLogin.value) {
		getUserInfo();
		getLangList()
		// #ifdef APP-PLUS
		formatSize()
		// 获取版本号
		plus.runtime.getProperty(plus.runtime.appid, (inf) => {
			version.value = inf.version;
		});
		// #endif
	} else {
		toLogin();
	}
});

// ---------- methods ----------
function getLangList() {
	getLangListApi().then(res => {
		array.value = res.data
		setLang();
	})
}
function isNew() {
	util.Tips({
		title: i18n.t(`当前为最新版本`)
	});
}
function getphonenumber(e) {
	if (e.detail.errMsg == 'getPhoneNumber:ok') {
		Routine.getCode()
			.then(code => {
				let data = {
					code,
					iv: e.detail.iv,
					encryptedData: e.detail.encryptedData,
				}
				mpBindingPhone(data).then(res => {
					getUserInfo()
					util.Tips({
						title: res.msg,
						icon: 'success'
					});
				}).catch(err => {
					return util.Tips({
						title: err
					});
				})
			})
			.catch(error => {
				uni.hideLoading();
			});
	}
}
function setLang() {
	array.value.map((item, i) => {
		if (i18n.global.locale == item.value) {
			setIndex.value = i
		}
	})
}
function bindPickerChange(e, item) {
	setIndex.value = e.detail.value
	Cache.set('locale', array.value[setIndex.value].value)
	getLangJson().then(res => {
		uni.setStorageSync('localeJson', res.data);
		i18n.global.setLocaleMessage(array.value[setIndex.value].value, res.data[array.value[
			setIndex.value].value]);
		nextTick(e => {
			i18n.global.locale = array.value[setIndex.value].value;
		})
	})
}

function updateApp() {
	appUpdateRef.value.update(); //调用子组件 检查更新
}
function formatSize() {
	plus.cache.calculate(function(size) {
		let sizeCache = parseInt(size);
		if (sizeCache == 0) {
			fileSizeString.value = "0B";
		} else if (sizeCache < 1024) {
			fileSizeString.value = sizeCache + "B";
		} else if (sizeCache < 1048576) {
			fileSizeString.value = (sizeCache / 1024).toFixed(2) + "KB";
		} else if (sizeCache < 1073741824) {
			fileSizeString.value = (sizeCache / 1048576).toFixed(2) + "MB";
		} else {
			fileSizeString.value = (sizeCache / 1073741824).toFixed(2) + "GB";
		}
	});
}

function initData() {
	uni.showModal({
		title: i18n.t(`清除缓存`),
		content: i18n.t(`确定清楚本地缓存数据吗`),
		success: (res) => {
			if (res.confirm) {
				clearCache()
				formatSize()
			} else if (res.cancel) {
				// 原代码此处误用未定义的 that，修正为直接提示
				return util.Tips({
					title: i18n.t(`取消`)
				});
			}
		}
	});
}
function clearCache() {
	let os = plus.os.name;
	if (os == 'Android') {
		let main = plus.android.runtimeMainActivity();
		let sdRoot = main.getCacheDir();
		let files = plus.android.invoke(sdRoot, "listFiles");
		let len = files.length;
		for (let i = 0; i < len; i++) {
			let filePath = '' + files[i]; // 没有找到合适的方法获取路径，这样写可以转成文件路径
			plus.io.resolveLocalFileSystemURL(filePath, function(entry) {
				if (entry.isDirectory) {
					entry.removeRecursively(function(entry) { //递归删除其下的所有文件及子目录
						uni.showToast({
							title: i18n.t(`缓存清理完成`),
							duration: 2000
						});
						formatSize(); // 重新计算缓存
					}, function(e) {
						console.log(e.message)
					});
				} else {
					entry.remove();
				}
			}, function(e) {});
		}
	} else {
		clearIosCache();
	}
}
// iOS 的 plus.cache.clear 对 WKWebView 无效且会报错。清 NSURLCache，并删除 Library/Caches 下的内容。
function clearIosCache() {
	const done = () => {
		uni.showToast({
			title: i18n.t(`缓存清理完成`),
			duration: 2000
		});
		formatSize();
	};
	try {
		const NSURLCache = plus.ios.import('NSURLCache');
		const sharedCache = NSURLCache.sharedURLCache();
		sharedCache.removeAllCachedResponses();
		plus.ios.deleteObject(sharedCache);
		plus.ios.deleteObject(NSURLCache);
	} catch (e) {}
	let cachePath = '';
	try {
		const NSFileManager = plus.ios.import('NSFileManager');
		const fileManager = NSFileManager.defaultManager();
		const urls = fileManager.URLsForDirectoryinDomains(13, 1);
		if (urls && urls.count() > 0) {
			const cacheUrl = urls.objectAtIndex(0);
			cachePath = cacheUrl.path();
			plus.ios.deleteObject(cacheUrl);
		}
		plus.ios.deleteObject(urls);
		plus.ios.deleteObject(fileManager);
		plus.ios.deleteObject(NSFileManager);
	} catch (e) {
		cachePath = '';
	}
	if (!cachePath) {
		done();
		return;
	}
	plus.io.resolveLocalFileSystemURL(cachePath, (entry) => {
		entry.createReader().readEntries((entries) => {
			if (!entries.length) {
				done();
				return;
			}
			let pending = entries.length;
			const finishOne = () => {
				pending -= 1;
				if (pending === 0) done();
			};
			entries.forEach((item) => {
				if (item.isDirectory) item.removeRecursively(finishOne, finishOne);
				else item.remove(finishOne, finishOne);
			});
		}, done);
	}, done);
}
/**
 * 授权回调
 */
function onLoadFun() {
	getUserInfo();
}
// 授权关闭
function authColse(e) {
	isShowAuth.value = e
}
/**
 * 小程序设置
 */
function Setting() {
	uni.openSetting({
		success: function(res) {}
	});
}
function switchAccounts(index) {
	let userInfoItem = switchUserInfo.value[index];
	userIndex.value = index;
	if (switchUserInfo.value.length <= 1) return true;
	if (userInfoItem === undefined) return util.Tips({
		title: i18n.t(`切换的账号不存在`)
	});
	if (userInfoItem.user_type === 'h5') {
		uni.showLoading({
			title: i18n.t(`正在切换中`)
		});
		switchH5Login().then(res => {
			uni.hideLoading();
			appStore.LOGIN({
				'token': res.data.token,
				'time': Cache.strTotime(res.data.expires_time) - Cache.time()
			});
			getUserInfo();
		}).catch(err => {
			uni.hideLoading();
			return util.Tips({
				title: err
			});
		})
	} else {
		appStore.LOGOUT();
		uni.showLoading({
			title: i18n.t(`正在切换中`)
		});
		toLogin();
	}
}
/**
 * 退出登录
 *
 */
function outLogin() {
	if (loginType == 'h5') {
		uni.showModal({
			title: i18n.t(`提示`),
			content: i18n.t(`确认退出登录`),
			success: function(res) {
				if (res.confirm) {
					getLogout()
						.then(res => {
							// uni.clearStorage()
							appStore.LOGOUT();
							uni.reLaunch({
								url: '/pages/index/index'
							})
						})
						.catch(err => {});
				} else if (res.cancel) {}
			}
		});
	}
}
/**
 * 获取用户详情
 */
function getUserInfo() {
	getUserInfoApi().then(res => {
		userInfo.value = res.data;
		let switchUserInfoNew = res.data.switchUserInfo || [];
		for (let i = 0; i < switchUserInfoNew.length; i++) {
			if (switchUserInfoNew[i].uid == userInfo.value.uid) userIndex.value = i;
			// 切割h5用户；user_type状态：h5、routine（小程序）、wechat（公众号）；注：只有h5未注册手机号时，h5才可和小程序或是公众号数据想通；
			//#ifdef H5
			if (
				!isWeixin &&
				switchUserInfoNew[i].user_type != "h5" &&
				switchUserInfoNew[i].phone === ""
			)
				switchUserInfoNew.splice(i, 1);
			//#endif
		}
		switchUserInfo.value = switchUserInfoNew;
	});
}
/**
 * 上传文件
 *
 */
function uploadpic() {
	canvasStatus.value = true
	util.uploadImageChange('upload/image', (res) => {
		let userInfoItem = switchUserInfo.value[userIndex.value];
		if (userInfoItem !== undefined) {
			userInfo.value.avatar = res.data.url;
		}
		switchUserInfo.value[userIndex.value] = userInfoItem;
		canvasStatus.value = false
	}, (res) => {
		canvasStatus.value = false
	}, (res) => {
		canvasWidth.value = res.w
		canvasHeight.value = res.h
	});
}
// 微信头像获取
function onChooseAvatar(e) {
	const avatarUrl = e?.detail?.avatarUrl;
	if (!avatarUrl) return;
	util.uploadImgs('upload/image', avatarUrl, (res) => {
		userInfo.value.avatar = res.data.url
	}, (err) => {
		console.log(err)
	})
}
function onNicknameInput(e) {
	const nickname = e?.detail?.value;
	if (typeof nickname === 'string') userInfo.value.nickname = nickname;
}
/**
 * 提交修改
 */
function formSubmit(e) {
	let value = e.detail.value,
		userInfoItem = switchUserInfo.value[userIndex.value];
	if (!value.nickname) return util.Tips({
		title: i18n.t(`请输入昵称`)
	});
	if (value.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.email)) return util.Tips({
		title: i18n.t(`邮箱格式错误`)
	});
	value.card_id = (value.card_id || '').trim().toUpperCase();
	if (!value.card_id) {
		delete value.card_id;
	} else if (!/^\d{17}[\dX]$/.test(value.card_id)) {
		return util.Tips({ title: i18n.t(`请输入正确的身份证号`) });
	}
	value.avatar = userInfo.value.avatar;
	userEdit(value).then(res => {
		return util.Tips({
			title: res.msg,
			icon: 'success'
		}, {
			tab: 3,
			url: 1
		});
	}).catch(msg => {
		return util.Tips({
			title: msg || i18n.t(`保存失败`)
		});
	});
}
</script>

<style scoped lang="scss">
	.personal-data {
		padding: 0 24rpx 50rpx;
		padding-bottom: calc(50rpx + env(safe-area-inset-bottom));
		color: #282828;
	}

	.section-title {
		display: flex;
		align-items: center;
		justify-content: space-between;
		padding: 32rpx 8rpx 16rpx;
		font-size: 30rpx;
		font-weight: 600;
	}

	.user-id {
		color: #888;
	}

	.list {
		padding: 0 28rpx;
		background-color: #fff;
		border-radius: 24rpx;
	}

	.item {
		display: flex;
		align-items: center;
		justify-content: space-between;
		min-height: 96rpx;
		font-size: 28rpx;
	}

	.item + .item, .item + .language, .language + .item {
		border-top: 1rpx solid #f2f2f2;
	}

	.bind-phone {
		margin: 0;
		padding: 0;
		color: inherit;
		background: transparent;
		border-radius: 0;
	}

	.input, .value {
		flex: 1;
		min-width: 0;
		margin-left: 24rpx;
		text-align: right;
		font-size: 28rpx;
		color: #666;
	}

	.input input, :deep(.uni-input-input) {
		font-size: 28rpx;
	}

	.avatar-box {
		width: 96rpx;
		height: 96rpx;
		margin: 20rpx 0;
		padding: 0;
		border-radius: 50%;
		background: #f5f5f5;

		image {
			width: 100%;
			height: 100%;
			border-radius: 50%;
		}
	}

	.link {
		justify-content: flex-start;

		&::after {
			content: '';
			position: static;
			width: 12rpx;
			height: 12rpx;
			margin-left: auto;
			border: 0;
			border-radius: 0;
			border-top: 2rpx solid #bbb;
			border-right: 2rpx solid #bbb;
			transform: rotate(45deg);
		}

		.value {
			padding-right: 16rpx;
			color: #888;
		}
	}

	.modifyBnt, .logOut {
		margin-top: 28rpx;
		line-height: 88rpx;
		font-size: 30rpx;
		text-align: center;
		border-radius: 44rpx;
	}

	.modifyBnt {
		background-color: var(--view-theme, #e93323);
		color: #fff;
	}

	.logOut {
		background-color: #fff;
	}
</style>

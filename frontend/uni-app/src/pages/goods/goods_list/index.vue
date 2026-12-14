<template>
	<view class="wrapper" :style="colorStyle">
		<view class='productList'>
			<view class='search bg-color acea-row row-between-wrapper'>
				<view class='input acea-row row-between-wrapper'><text class='iconfont icon-sousuo'></text>
					<input :placeholder='$t(`搜索商品名称`)' placeholder-class='placeholder' confirm-type='search'
						name="search" :value='where.keyword' @confirm="searchSubmit"></input>
				</view>
				<view class='iconfont' :class='is_switch==true?"icon-pailie":"icon-tupianpailie"' @click='Changswitch'>
				</view>
			</view>

			<view class='nav acea-row row-middle'>
				<view class='item line1' :class='title ? "font-num":""' @click='set_where(1)'>
					{{title ? $t(title) : $t(`默认`)}}
				</view>
				<view class='item' @click='set_where(2)'>
					{{$t(`价格`)}}
					<image v-if="price==1" src='../../../static/images/up.png'></image>
					<image v-else-if="price==2" src='../../../static/images/down.png'></image>
					<image v-else src='../../../static/images/horn.png'></image>
				</view>
				<view class='item' @click='set_where(3)'>
					{{$t(`销量`)}}
					<image v-if="stock==1" src='../../../static/images/up.png'></image>
					<image v-else-if="stock==2" src='../../../static/images/down.png'></image>
					<image v-else src='../../../static/images/horn.png'></image>
				</view>
				<!-- down -->
				<view class='item' :class='nows ? "font-color":""' @click='set_where(4)'>{{$t(`新品`)}}</view>
			</view>
			<scroll-view :scroll-top="scrollTop" scroll-y="true" class="scroll-Y" @scroll="scroll"
				@scrolltolower="scrolltolower">
				<view class='list acea-row row-between-wrapper' :class='is_switch==true?"":"on"'>
					<view class='item' :class='is_switch==true?"":"on"' hover-class='none'
						v-for="(item,index) in productList" :key="index" @click="godDetail(item)">
						<view class='pictrue' :class='is_switch==true?"":"on"'>
							<image :src='item.image' :class='is_switch==true?"":"on"'></image>
							<image
								v-if="item.extensions?.product_card?.image_border"
								:src="item.extensions.product_card.image_border"
								:class="{ on: !is_switch }"
								class="product-image-border"
								mode="scaleToFill"
							></image>
							<span class="pictrue_log_class"
								:class="is_switch === true ? 'pictrue_log_big' : 'pictrue_log'"
								v-if="item.activity && item.activity.type === '1' && $permission('seckill')">{{$t(`秒杀`)}}</span>
							<span class="pictrue_log_class"
								:class="is_switch === true ? 'pictrue_log_big' : 'pictrue_log'"
								v-if="item.activity && item.activity.type === '2' && $permission('bargain')">{{$t(`砍价`)}}</span>
							<span class="pictrue_log_class"
								:class="is_switch === true ? 'pictrue_log_big' : 'pictrue_log'"
								v-if="item.activity && item.activity.type === '3' && $permission('combination')">{{$t(`拼团`)}}</span>
						</view>
						<view class='text' :class='is_switch==true?"":"on"'>
							<view class='name line2'>{{item.store_name}}</view>
							<view class='money font-color' :class='is_switch==true?"":"on"'>{{$t(`￥`)}}<text
									class='num'>{{item.price}}</text></view>
							<view class='vip acea-row row-between-wrapper' :class='is_switch==true?"":"on"'>
								<view class='vip-money' v-if="item.vip_price && item.vip_price > 0">
									{{$t(`￥`)}}{{item.vip_price}}
									<image src='../../../static/images/vip.png'></image>
								</view>
								<view v-else></view>
								<view>{{$t(`已售`)}} {{item.sales}}{{$t(item.unit_name) || $t(`件`)}}</view>
							</view>
						</view>
					</view>
					<view class='loadingicon acea-row row-center-wrapper' v-if='productList.length > 0'>
						<text class='loading iconfont icon-jiazai' :hidden='loading==false'></text>{{loadTitle}}
					</view>
				</view>

			</scroll-view>

		</view>
		<view class='noCommodity' v-if="productList.length==0 && where.page > 1">
			<view class='emptyBox'>
				<image :src="imgHost + '/statics/images/no-thing.png'"></image>
				<view class="tips">{{$t(`暂无商品，去看点别的吧`)}}</view>
			</view>
			<recommend :hostProduct="hostProduct"></recommend>
		</view>
		<!-- #ifndef MP -->
		<home></home>
		<!-- #endif -->
		<view v-if="scrollTopShow" class="back-top" @click="goTop">
			<text class="iconfont icon-xiangshang"></text>
		</view>
	</view>
</template>

<script setup>
	import { ref, nextTick } from 'vue';
	import { onLoad, onPullDownRefresh, onReachBottom, onPageScroll } from '@dcloudio/uni-app';
	import { storeToRefs } from 'pinia';
	import home from '@/components/home';
	import {
		getProductslist,
		getProductHot
	} from '@/api/store.js';
	import recommend from '@/components/recommend';
	import { useAppStore } from '@/store/modules/app';
	import { useColorTheme } from '@/composables/useColorTheme';
	import {
		goShopDetail
	} from '@/libs/order.js'
	import {
		HTTP_REQUEST_URL
	} from '@/config/app';
	import util from '@/utils/util.js';
	import i18n from '@/utils/lang.js';

	const { colorStyle } = useColorTheme();

	const appStore = useAppStore();
	const { uid } = storeToRefs(appStore);

	const imgHost = HTTP_REQUEST_URL;
	const productList = ref([]);
	const is_switch = ref(true);
	const where = ref({
		sid: 0,
		keyword: '',
		priceOrder: '',
		salesOrder: '',
		news: 0,
		page: 1,
		limit: 20,
		cid: 0,
		coupon_category_id: '',
		productId: '',
	});
	const price = ref(0);
	const stock = ref(0);
	const nows = ref(false);
	const loadend = ref(false);
	const loading = ref(false);
	const loadTitle = ref(i18n.t(`加载更多`));
	const title = ref('');
	const hostProduct = ref([]);
	const hotPage = ref(1);
	const hotLimit = ref(10);
	const hotScroll = ref(false);
	const scrollTop = ref(0);
	const old = ref({
		scrollTop: 0
	});
	const scrollTopShow = ref(false);

	onLoad((options) => {
		where.value.cid = options.cid || 0;
		where.value.coupon_category_id = options.coupon_category_id || '';
		where.value['sid'] = options.sid || 0;
		try {
			title.value = options.title ? decodeURIComponent(options.title) : '';
		} catch (e) {
			title.value = options.title || '';
		}
		where.value['keyword'] = options.searchValue || '';
		where.value['productId'] = options.productId || '';
		get_product_list();
	});

	function scroll(e) {
		scrollTopShow.value = e.detail.scrollTop > 150
		old.value.scrollTop = e.detail.scrollTop
	}
	function goTop(e) {
		// 解决view层不同步的问题
		scrollTop.value = old.value.scrollTop
		nextTick(() => {
			scrollTop.value = 0
		});
	}
	// 去详情页
	function godDetail(item) {
		goShopDetail(item, uid.value).then(res => {
			uni.navigateTo({
				url: `/pages/goods_details/index?id=${item.id}`
			})
		})
	}
	function Changswitch() {
		is_switch.value = !is_switch.value
	}
	function searchSubmit(e) {
		where.value['keyword'] = e.detail.value;
		loadend.value = false;
		where.value['page'] = 1
		get_product_list(true);
	}
	/**
	 * 获取我的推荐
	 */
	function get_host_product() {
		if (hotScroll.value) return
		getProductHot(
			hotPage.value,
			hotLimit.value,
		).then(res => {
			hotPage.value++
			hotScroll.value = res.data.length < hotLimit.value
			hostProduct.value = hostProduct.value.concat(res.data)
			// hostProduct.value = res.data
		});
	}
	//点击事件处理
	function set_where(e) {
		switch (e) {
			case 1:
				// #ifdef H5
				return history.back();
				// #endif
				// #ifndef H5
				return uni.navigateBack({
					delta: 1,
				})
				// #endif
				break;
			case 2:
				if (price.value == 0) price.value = 1;
				else if (price.value == 1) price.value = 2;
				else if (price.value == 2) price.value = 0;
				stock.value = 0;
				break;
			case 3:
				if (stock.value == 0) stock.value = 1;
				else if (stock.value == 1) stock.value = 2;
				else if (stock.value == 2) stock.value = 0;
				price.value = 0
				break;
			case 4:
				nows.value = !nows.value;
				break;
		}
		loadend.value = false;
		where.value['page'] = 1;
		get_product_list(true);
	}
	//设置where条件
	function setWhere() {
		if (price.value == 0) where.value.priceOrder = '';
		else if (price.value == 1) where.value.priceOrder = 'asc';
		else if (price.value == 2) where.value.priceOrder = 'desc';
		if (stock.value == 0) where.value.salesOrder = '';
		else if (stock.value == 1) where.value.salesOrder = 'asc';
		else if (stock.value == 2) where.value.salesOrder = 'desc';
		where.value.news = nows.value ? 1 : 0;
	}
	//查找产品
	function get_product_list(isPage) {
		setWhere();
		if (loadend.value) return;
		if (loading.value) return;
		if (isPage === true) productList.value = [];
		loading.value = true;
		loadTitle.value = '';
		getProductslist(where.value).then(res => {
			let list = res.data;
			let newList = util.SplitArray(list, productList.value);
			let loadendVal = list.length < where.value.limit;
			loadend.value = loadendVal;
			loading.value = false;
			loadTitle.value = loadendVal ? i18n.t(`没有更多内容啦~`) : i18n.t(`加载更多`);
			productList.value = newList;
			where.value['page'] = where.value.page + 1;
			if (!productList.value.length) get_host_product();
		}).catch(err => {
			loading.value = false;
			loadTitle.value = i18n.t(`加载更多`);
		});
	}
	function scrolltolower() {
		if (productList.value.length > 0) {
			get_product_list();
			uni.$emit('scroll');
		} else {
			get_host_product();
			uni.$emit('scroll');
		}
	}

	onPullDownRefresh(() => {});
	onReachBottom(() => {});
	// 滚动监听
	onPageScroll((e) => {
		// 传入scrollTop值并触发所有easy-loadimage组件下的滚动监听事件
		uni.$emit('scroll');
	});
</script>

<style scoped lang="scss">
	.scroll-Y {
		margin-top: 86rpx;
		height: calc(100vh - 43rpx);
	}

	.wrapper {
		position: relative;
		max-height: 100vh;
		overflow: hidden;

		.back-top {
			position: absolute;
			right: 40rpx;
			bottom: 60rpx;
			width: 60rpx;
			height: 60rpx;
			border-radius: 50%;
			display: flex;
			justify-content: center;
			align-items: center;
			border: 1rpx solid #ccc;
			background-color: #fff;

			.icon-xiangshang {
				color: #ccc;
				font-weight: bold;
			}
		}
	}

	.productList .search {
		width: 100%;
		height: 86rpx;
		padding-left: 23rpx;
		box-sizing: border-box;
		position: fixed;
		left: 0;
		top: 0;
		z-index: 9;
	}

	.productList .search .input {
		width: 640rpx;
		height: 60rpx;
		background-color: #fff;
		border-radius: 50rpx;
		padding: 0 20rpx;
		box-sizing: border-box;
	}

	.productList .search .input input {
		width: 548rpx;
		height: 100%;
		font-size: 26rpx;
	}

	.productList .search .input .placeholder {
		color: #999;
	}

	.productList .search .input .iconfont {
		font-size: 35rpx;
		color: #555;
	}

	.productList .search .icon-pailie,
	.productList .search .icon-tupianpailie {
		color: #fff;
		width: 62rpx;
		font-size: 40rpx;
		height: 86rpx;
		line-height: 86rpx;
	}

	.productList .nav {
		height: 86rpx;
		color: #454545;
		position: fixed;
		left: 0;
		width: 100%;
		font-size: 28rpx;
		background-color: #fff;
		margin-top: 86rpx;
		top: 0;
		z-index: 9;
	}

	.productList .nav .item {
		width: 25%;
		text-align: center;
	}

	.productList .nav .item.font-color {
		font-weight: bold;
	}

	.productList .nav .item image {
		width: 15rpx;
		height: 19rpx;
		margin-left: 10rpx;
	}

	.productList .list {
		padding: 0 20rpx 30rpx 20rpx;
		margin-top: 86rpx;
	}

	.productList .list.on {
		background-color: #fff;
		border-top: 1px solid #f6f6f6;
	}

	.productList .list .item {
		width: 345rpx;
		margin-top: 20rpx;
		background-color: #fff;
		border-radius: 20rpx;
	}

	.productList .list .item.on {
		width: 100%;
		display: flex;
		border-bottom: 1rpx solid #f6f6f6;
		padding: 30rpx 0;
		margin: 0;
	}

	.productList .list .item .pictrue {
		position: relative;
		width: 100%;
		height: 345rpx;

	}

	.productList .list .item .name {
		line-height: 42rpx;
		height: 84rpx;
	}

	.productList .list .item .pictrue.on {
		width: 180rpx;
		height: 180rpx;
	}

	.productList .list .item .pictrue image {
		width: 100%;
		height: 100%;
		border-radius: 20rpx 20rpx 0 0;
	}

	.productList .list .item .pictrue image.on {
		border-radius: 6rpx;
	}

	.productList .list .item .pictrue .product-image-border {
		position: absolute;
		top: 0;
		left: 0;
		pointer-events: none;
	}

	.productList .list .item .text {
		padding: 20rpx 17rpx 26rpx 17rpx;
		font-size: 30rpx;
		color: #222;
	}

	.productList .list .item .text.on {
		width: 508rpx;
		padding: 0 0 0 22rpx;
	}

	.productList .list .item .text .money {
		display: inline-block;
		font-size: 26rpx;
		font-weight: bold;
		margin-top: 8rpx;
		white-space: nowrap;
		/* 覆盖偶发全局 .money { flex-direction:column } 污染（如优惠券页未 scoped） */
		flex-direction: row;
		align-items: baseline;
	}

	.productList .list .item .text .money.on {
		margin-top: 50rpx;
	}

	.productList .list .item .text .money .num {
		display: inline;
		font-size: 34rpx;
	}

	.productList .list .item .text .vip {
		font-size: 22rpx;
		color: #aaa;
		margin-top: 7rpx;
	}

	.productList .list .item .text .vip.on {
		margin-top: 12rpx;
	}

	.productList .list .item .text .vip .vip-money {
		font-size: 24rpx;
		color: #282828;
		font-weight: bold;
		display: flex;
		align-items: center;
	}

	.productList .list .item .text .vip .vip-money image {
		width: 64rpx;
		height: 26rpx;
		margin-left: 4rpx;
	}

	.noCommodity {
		background-color: #fff;
		padding-bottom: 30rpx;

		.emptyBox {
			text-align: center;
			padding-top: 20rpx;

			.tips {
				color: #aaa;
				font-size: 26rpx;
			}

			image {
				width: 414rpx;
				height: 304rpx;
			}
		}
	}
</style>

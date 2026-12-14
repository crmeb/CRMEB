<template>
  <div>
    <el-dialog
      v-model="addressModal"
      title="选择可配送区域"
      width="1000px"
      append-to-body
      :close-on-click-modal="false"
    >
      <div class="city-toolbar">
        <div class="city-toolbar__summary">
          已选 <span class="city-toolbar__num">{{ selectedCount }}</span> 个地区，悬停省份可精确选择城市
        </div>
        <div class="city-toolbar__actions">
          <el-checkbox v-model="iSselect" @change="allCheckbox">全选</el-checkbox>
          <span class="city-toolbar__divider"></span>
          <el-button link type="primary" @click="empty">清空</el-button>
        </div>
      </div>
      <div class="city-list" v-loading="loading">
        <template v-for="(item, index) in cityList" :key="index">
          <el-popover v-if="item.isShow" placement="top-start" :width="520" :offset="0" trigger="hover" :show-after="500">
            <div class="city-popover__head">
              <span class="city-popover__title">{{ item.name }}</span>
              <span class="city-popover__tip">已选 {{ item.count || 0 }}/{{ item.childNum }}</span>
            </div>
            <div class="city-popover__list">
              <el-checkbox
                v-for="(city, indexn) in item.children"
                :key="indexn"
                v-show="city.isShow"
                v-model="city.checked"
                :label="city.name"
                @change="primary(index, indexn)"
              >
                {{ city.name }}
              </el-checkbox>
            </div>
            <template #reference>
              <div class="city-list__item">
                <el-checkbox v-model="item.checked" :label="item.name" @change="checkedClick(index)">
                  {{ item.name }}
                </el-checkbox>
                <span class="city-list__count" :class="{ 'is-active': item.count > 0 }">
                  {{ item.count || 0 }}/{{ item.childNum }}
                </span>
              </div>
            </template>
          </el-popover>
        </template>
      </div>
      <template #footer>
        <div>
          <el-button @click="close">取消</el-button>
          <el-button type="primary" v-db-click @click="confirm">确定</el-button>
        </div>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { templatesCityListApi } from '@/api/freight';

defineOptions({ name: 'city' });

const emit = defineEmits(['selectCity']);

const props = defineProps({
  type: {
    type: Number,
    default: 0,
  },
  selectArr: {
    type: Array,
    default: [],
  },
});

const iSselect = ref(false);
const addressModal = ref(false);
const cityList = ref([]);
const activeCity = ref(-1);
const loading = ref(false);
// 弹窗顶部汇总：当前已勾选的市/区数量
const selectedCount = computed(() => cityList.value.reduce((total, item) => total + (item.count || 0), 0));

function enter(index) {
  activeCity.value = index;
}
function leave() {
  activeCity.value = null;
}
function getCityList() {
  loading.value = true;
  templatesCityListApi().then((res) => {
    loading.value = false;
    const selectArr = [];
    res.data.forEach((el, index, arr) => {
      el.isShow = true;
      el.children.forEach((child, j) => {
        child.isShow = true;
        if (selectArr.length > 0) {
          selectArr.forEach((sel, sindex) => {
            sel.children.forEach((sitem, sj) => {
              if (child.city_id == sitem.city_id) {
                child.isShow = false;
              }
            });
          });
        }
      });
    });
    res.data.forEach((el, index, arr) => {
      let num = 0;
      let oldNum = 0;
      el.children.forEach((child, j) => {
        if (!child.isShow) {
          num++;
        } else {
          oldNum++;
        }
      });
      if (num == el.children.length) {
        el.isShow = false;
      }
      el.childNum = oldNum;
    });
    cityList.value = res.data;
    iSselect.value = false;
  });
}
/**
 * 全选或者反选
 * @param checked
 */
function allCheckbox() {
  const checked = iSselect.value;
  cityList.value.forEach(function (item, key) {
    cityList.value[key]['checked'] = checked;
    if (checked) {
      cityList.value[key]['count'] = cityList.value[key].children.length;
    } else {
      cityList.value[key]['count'] = 0;
    }
    cityList.value[key].children.forEach(function (val, k) {
      cityList.value[key].children[k]['checked'] = checked;
    });
  });
  // render();
}
// 清空；
function empty() {
  cityList.value.forEach(function (item, key) {
    cityList.value[key]['checked'] = false;
    cityList.value[key].children.forEach(function (val, k) {
      cityList.value[key].children[k]['checked'] = false;
    });
    cityList.value[key]['count'] = 0;
  });
  iSselect.value = false;
}
/**
 * 点击省
 * @param index
 */
function checkedClick(index) {
  if (cityList.value[index].checked) {
    cityList.value[index]['count'] = cityList.value[index].childNum;
    cityList.value[index].children.forEach(function (item, key) {
      cityList.value[index].children[key]['checked'] = true;
    });
  } else {
    cityList.value[index]['count'] = 0;
    cityList.value[index]['checked'] = false;
    cityList.value[index].children.forEach(function (item, key) {
      cityList.value[index].children[key]['checked'] = false;
    });
    iSselect.value = false;
  }
  // render();
}
/**
 * 点击市区
 * @param index
 * @param ind
 */
function primary(index, ind) {
  let checked = false,
    count = 0;
  cityList.value[index].children.forEach(function (item, key) {
    if (item.checked) {
      checked = true;
      count++;
    }
  });
  cityList.value[index]['count'] = count;
  cityList.value[index]['checked'] = checked;
  // render();
}
// 确定;
function confirm() {
  // 被选中的省市；
  let selectList = [];
  cityList.value.forEach(function (item, key) {
    let data = {};
    if (item.checked) {
      data = {
        name: item.name,
        city_id: item.city_id,
        children: [],
      };
    }
    cityList.value[key].children.forEach(function (i, k) {
      if (i.checked) {
        data.children.push({
          city_id: i.city_id,
        });
      }
    });
    if (data.city_id !== undefined) {
      selectList.push(data);
    }
  });
  if (selectList.length === 0) {
    return ElMessage.error('至少选择一个省份或者城市');
  } else {
    emit('selectCity', selectList, props.type);
    addressModal.value = false;
    cityList.value = [];
  }
  // parent.selectCity(selectList,type);
  // var index = parent.layer.getFrameIndex(window.name);
  // parent.layer.close(index);
}
function close() {
  addressModal.value = false;
  cityList.value = [];
}

// freightTemplate 通过 $refs.city.getCityList() / $refs.city.addressModal 驱动
defineExpose({ getCityList, addressModal });
</script>

<style lang="scss" scoped>
.city-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding-bottom: 10px;
  margin-bottom: 12px;
  border-bottom: 1px solid var(--prev-border-color-lighter);

  &__summary {
    font-size: 12px;
    color: var(--prev-color-text-secondary);
  }

  &__num {
    margin: 0 2px;
    font-weight: 500;
    color: var(--prev-color-primary);
  }

  &__actions {
    display: flex;
    flex-shrink: 0;
    align-items: center;
  }

  &__divider {
    width: 1px;
    height: 12px;
    margin: 0 12px;
    background: var(--prev-border-color-lighter);
  }
}

.city-list {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 2px 8px;
  min-height: 120px;
}

.city-list__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  min-width: 0;
  padding: 6px 8px;
  border-radius: 4px;
  transition: background-color 0.2s;

  &:hover {
    background: var(--prev-bg-color);
  }

  :deep(.el-checkbox) {
    min-width: 0;
    margin-right: 0;
  }

  :deep(.el-checkbox__label) {
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }
}

.city-list__count {
  flex-shrink: 0;
  font-size: 12px;
  color: var(--prev-color-text-placeholder);
  font-variant-numeric: tabular-nums;

  &.is-active {
    color: var(--prev-color-primary);
  }
}

.city-popover__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-bottom: 8px;
  margin-bottom: 10px;
  border-bottom: 1px solid var(--prev-border-color-lighter);
}

.city-popover__title {
  font-size: 12px;
  font-weight: 500;
  color: var(--prev-color-text-regular);
}

.city-popover__tip {
  font-size: 12px;
  color: var(--prev-color-text-secondary);
}

.city-popover__list {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 6px 12px;
  max-height: 264px;
  overflow-y: auto;

  :deep(.el-checkbox) {
    margin-right: 0;
  }
}
</style>

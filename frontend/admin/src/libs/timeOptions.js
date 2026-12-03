import dayjs from 'dayjs';

/**
 * 系统日期范围快捷项（唯一真源，Element Plus 格式）
 * @description 供 el-date-picker 的 shortcuts 及 dateRadio 等组件使用；
 * value 返回原生 Date 数组（[start, end]），与 libs 时间语义保持一致。
 * 「最近N天」按自然日闭区间计：含今天共 N 天，起点 today-(N-1)——后端 timeKey 的 days 是日期差 +1、
 * 统计页默认区间也是 today-29 起的 30 个自然日，快捷项多减一天会整体多统计一天。
 */
export default {
  shortcuts: [
    { text: '今天', value: () => [dayjs().startOf('day').toDate(), new Date()] },
    {
      text: '昨天',
      value: () => [
        dayjs().subtract(1, 'day').startOf('day').toDate(),
        dayjs().subtract(1, 'day').endOf('day').toDate(),
      ],
    },
    { text: '本月', value: () => [dayjs().startOf('month').toDate(), new Date()] },
    {
      text: '上月',
      value: () => [
        dayjs().subtract(1, 'month').startOf('month').toDate(),
        dayjs().subtract(1, 'month').endOf('month').toDate(),
      ],
    },
    // 含今天共 N 天：起点取 today-(N-1)，起点落在当天 0 点
    { text: '最近7天', value: () => [dayjs().subtract(6, 'day').startOf('day').toDate(), new Date()] },
    { text: '最近30天', value: () => [dayjs().subtract(29, 'day').startOf('day').toDate(), new Date()] },
    { text: '最近90天', value: () => [dayjs().subtract(89, 'day').startOf('day').toDate(), new Date()] },
    // 最近1年同样含今天：减一年后补回当天，避免多出闰年/平年的一天
    { text: '最近1年', value: () => [dayjs().subtract(1, 'year').add(1, 'day').startOf('day').toDate(), new Date()] },
    { text: '本年', value: () => [dayjs().startOf('year').toDate(), new Date()] },
    {
      text: '去年',
      value: () => [
        dayjs().subtract(1, 'year').startOf('year').toDate(),
        dayjs().subtract(1, 'year').endOf('year').toDate(),
      ],
    },
  ],
};

// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2026 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------
import { ElMessage } from 'element-plus';
import { export_json_to_excel } from '../vendor/Export2Excel';

// 勾选导出按 ID 分批，避免 GET 参数被 PHP 截断。每批不超过接口单页上限。
export async function exportPagedExcel(request, { ids = [], ...filters }, limit = 100) {
  const selected = [...new Set(ids)];
  const rows = [];
  let columns;
  try {
    for (let page = 1; ; page++) {
      const params = { ...filters, page, limit };
      if (selected.length) {
        params.ids = selected.slice((page - 1) * limit, page * limit);
        if (!params.ids.length) break;
        params.page = 1;
      }
      const { data } = await request(params);
      // 一个商品可展开为多条规格，不能根据导出行数是否小于 limit 判断末页。
      if (!selected.length && !(data.pageProductCount ?? data.export.length)) break;
      if (data.export.length) {
        if (!columns) columns = data;
        for (const row of data.export) rows.push(row);
      }
    }
    if (!rows.length) {
      ElMessage.info('暂无数据可导出');
      return;
    }
    exportExcel(columns.header, columns.fileKey, columns.filename, rows);
  } catch (error) {
    ElMessage.error(error.msg || '导出失败');
  }
}

/**
 * @method exportExcel
 * @param {Array} header   表头
 * @param {Array} filterVal 表头属性字段
 * @param {String} filename 文件名称
 * @param {Array} tableData 列表数据
 **/
export default function exportExcel(header, filterVal, filename, tableData) {
  var data = formatJson(filterVal, tableData);
  export_json_to_excel(header, data, filename);
}

function formatJson(filterVal, tableData) {
  return tableData.map((v) => {
    return filterVal.map((j) => {
      return v[j];
    });
  });
}

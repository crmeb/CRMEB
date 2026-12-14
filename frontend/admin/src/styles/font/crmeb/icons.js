// CRMEB 官方图标库（iconfont 项目 5121724）清单模块，资源文件见同目录 README.md。
// 图标清单从 crmeb_iconfont.json（官方下载包元数据）自动生成，官方图标更新时
// 覆盖同目录 crmeb_iconfont.* 文件即可，无需修改本模块。
import iconfontData from './crmeb_iconfont.json';

// 类名中的序号（如 CRMEB-950-jiantou-xianxing → 950），作为展示排序依据
function iconNumber(fontClass) {
  const matched = fontClass.match(/\d+/);
  return matched ? Number(matched[0]) : Number.MAX_SAFE_INTEGER;
}

// 中文名：官方 name 形如「CRMEB-950-箭头-线性」「690-企业通讯录-线性」，
// 去除项目前缀、类名序号与线性/面性后缀
function iconLabel(name) {
  return name
    .replace(/\s+/g, '')
    .replace(/^(?:a-)?CRME[BD]-\d+-/, '')
    .replace(/^a-\d+-/, '')
    .replace(/^\d+-/, '')
    .replace(/-(线性|线形|面性|面形)$/, '');
}

// 图标清单：value 为字体类名，name 为中文名，num 为序号；按序号从小到大排序
export const crmebIcons = iconfontData.glyphs
  .map((glyph) => ({
    value: glyph.font_class,
    name: iconLabel(glyph.name),
    num: iconNumber(glyph.font_class),
  }))
  .sort((a, b) => a.num - b.num || a.value.localeCompare(b.value));

const iconSet = new Set(crmebIcons.map((item) => item.value));

// 去掉类名前缀后的核心名：官方库历次更新会在 CRMEB-序号- 与 a-序号- 之间切换，
// 存量菜单值必须按核心名兼容，否则换库后会整片变空图标。
function coreName(name) {
  return String(name).replace(/^(?:a-)?(?:CRME[BD]-\d+-|\d+-)/i, '');
}

// 去掉线性/面性后缀（含官方个别 mianxing1 命名）
function plainName(name) {
  return String(name).replace(/-(?:xianxing|mianxing)\d*$/i, '');
}

// 解析官方图标类名（存量菜单等存储值可能非当前官方类名），无匹配返回空串：
// 1. 精确匹配；2. 唯一前缀匹配（兼容存储值被截断/缺样式后缀）；
// 3. 去掉 a-/CRMEB-序号- 前缀后唯一匹配（兼容官方前缀调整，如 CRMEB-866- → a-866-）；
// 4. 官方调整线性/面性后缀时，按去掉样式后缀的核心名唯一匹配
export function resolveIconfontIcon(name) {
  if (!name) return '';
  if (iconSet.has(name)) return name;
  const prefixHits = crmebIcons.filter((item) => item.value.startsWith(name));
  if (prefixHits.length === 1) return prefixHits[0].value;
  const core = coreName(name);
  if (core) {
    const coreHits = crmebIcons.filter((item) => coreName(item.value) === core);
    if (coreHits.length === 1) return coreHits[0].value;
    const plain = plainName(core);
    const styleHits = crmebIcons.filter((item) => plainName(coreName(item.value)) === plain);
    if (styleHits.length === 1) return styleHits[0].value;
  }
  const normalized = name.replace(/^a-/, '');
  if (iconSet.has(normalized)) return normalized;
  const suffixHits = crmebIcons.filter((item) => item.value.endsWith(normalized));
  return suffixHits.length === 1 ? suffixHits[0].value : '';
}

export default crmebIcons;

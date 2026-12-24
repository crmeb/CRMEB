import { HTTP_REQUEST_URL } from "@/config/app";

// 已保存的主题可能仍指向后台开发目录，移动端直接读取对应的公共标题图。
export function getActivityTitleImage(config, prefix) {
  const imageMode = config.styleConfig.tabVal;
  const url = (imageMode ? config.imgConfig : config.imgColorConfig)?.url;
  const file = `${prefix}${imageMode ? "02" : "01"}.png`;
  if (url && url !== `/admin/src/assets/images/${file}`) return url;
  return `${HTTP_REQUEST_URL}/statics/images/${file}`;
}

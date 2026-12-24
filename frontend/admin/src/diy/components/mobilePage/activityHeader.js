import Setting from '@/setting';

export const imageBaseUrl = Setting.apiBaseURL.replace(/\/adminapi\/?$/, '') + '/statics/images/';

// 旧主题曾将后台开发服务器的资源路径写入标题图，编辑时一并修正两种风格。
export function restoreActivityTitleImages(config, defaults) {
  for (const key of ['imgConfig', 'imgColorConfig']) {
    const defaultUrl = defaults[key].url;
    if (config[key].url === defaultUrl.replace(imageBaseUrl, '/admin/src/assets/images/')) {
      config[key].url = defaultUrl;
    }
  }
}

export function getActivityHeader(config) {
  const { styleConfig, imgBgConfig, headerBgColor, fillet, titleText, titleColor, titleNumber } = config;
  const [left, right] = headerBgColor.color;
  const imageMode = styleConfig.tabVal;
  const font = titleText.tabList[titleText.tabVal].style;
  return {
    style: {
      backgroundImage: imageMode
        ? `url("${imgBgConfig.url}")`
        : `linear-gradient(90deg, ${left.item} 0%, ${right.item} 100%)`,
      borderRadius: fillet.type
        ? `${fillet.valList[0].val}px ${fillet.valList[1].val}px 0 0`
        : `${fillet.val}px ${fillet.val}px 0 0`,
    },
    titleImage: imageMode ? config.imgConfig.url : config.imgColorConfig.url,
    titleStyle: {
      fontStyle: font === 'italic' ? 'italic' : 'normal',
      fontWeight: font === 'bold' ? 'bold' : 'normal',
      color: titleColor.color[0].item,
      fontSize: titleNumber.val + 'px',
    },
  };
}

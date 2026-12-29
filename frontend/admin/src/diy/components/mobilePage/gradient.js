// 方向序号与通用样式一致。旧配置不写入方向，保留各组件原来的角度。
export function gradientAngle(direction, defaultAngle = 90) {
  const angles = [90, 180, 135, 200];
  return `${angles[direction?.tabVal] ?? defaultAngle}deg`;
}

export function getGradient(colors, direction, defaultAngle = 90, start = 0) {
  if (!colors[0] && !colors[1]) return '';
  const angle = gradientAngle(direction, defaultAngle);
  return `linear-gradient(${angle}, ${colors[0] || colors[1]} ${start}%, ${colors[1] || colors[0]} 100%)`;
}

// 同一组颜色和方向一起读取。单色也能用于只接受图片的 background-image。
export function colorGradient(group, defaultAngle = 90, start = 0) {
  const colors = (group?.color || []).map((color) => color.item).filter(Boolean);
  return colors.length ? getGradient(colors, group.colorDirection, defaultAngle, start) : '';
}

// 外层背景按有效色值回退，保留单色背景和底色各自的方向。
export function outerBackground(config) {
  for (const group of [config.moduleColor, config.bottomBgColor]) {
    const colors = (group?.color || []).map((color) => color.item).filter(Boolean);
    if (colors.length > 1) return getGradient(colors, group.colorDirection);
    if (colors.length) return colors[0];
  }
  return '';
}

export function contentGradient(config) {
  return colorGradient(config?.bgColor) || colorGradient(config?.moduleColor);
}

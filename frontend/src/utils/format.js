export function formatDate(iso) {
  return new Date(iso).toLocaleDateString('el-GR');
}

export function formatNumber(value) {
  return Number(value).toLocaleString('el-GR');
}

export function decadeLabel(decade) {
  return `${decade}s`;
}

export function signed(value) {
  if (value > 0) {
    return `+${value}`;
  }
  return value < 0 ? `−${Math.abs(value)}` : '0';
}

export function barPercent(value, max) {
  if (!max) {
    return 0;
  }
  return Math.round((value / max) * 100);
}

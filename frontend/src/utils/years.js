export const MIN_YEAR = 1850;
export const MAX_YEAR = 1999;
export const START_YEAR = 1925;

export function clampYear(year) {
  return Math.min(MAX_YEAR, Math.max(MIN_YEAR, Math.round(year)));
}

export function yearToPercent(year) {
  return ((clampYear(year) - MIN_YEAR) / (MAX_YEAR - MIN_YEAR)) * 100;
}

export function distanceText(diff, labels) {
  if (diff === 0) {
    return labels.exact;
  }
  return `${diff} ${diff === 1 ? labels.yearAway : labels.yearsAway}`;
}

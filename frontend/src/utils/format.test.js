import { describe, expect, it } from 'vitest';
import { barPercent, decadeLabel, formatNumber, signed } from './format';

describe('formatNumber', () => {
  it('γράφει τους αριθμούς με ελληνική μορφή', () => {
    expect(formatNumber(7840)).toBe('7.840');
    expect(formatNumber(9.4)).toBe('9,4');
  });
});

describe('signed', () => {
  it('βάζει πρόσημο στην τάση', () => {
    expect(signed(17)).toBe('+17');
    expect(signed(-4)).toBe('−4');
    expect(signed(0)).toBe('0');
  });
});

describe('barPercent και decadeLabel', () => {
  it('υπολογίζει το ύψος της μπάρας χωρίς διαίρεση με το 0', () => {
    expect(barPercent(12, 24)).toBe(50);
    expect(barPercent(5, 0)).toBe(0);
    expect(decadeLabel(1950)).toBe('1950s');
  });
});

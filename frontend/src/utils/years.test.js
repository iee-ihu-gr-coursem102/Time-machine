import { clampYear, distanceText, yearToPercent } from './years';
import { secondsLeft } from '../hooks/useCountdown';
import { text } from '../i18n/el';

describe('clampYear', () => {
  it('κρατάει τη χρονιά μέσα στα όρια 1850-1999', () => {
    expect(clampYear(1700)).toBe(1850);
    expect(clampYear(2050)).toBe(1999);
    expect(clampYear(1950.4)).toBe(1950);
  });
});

describe('yearToPercent', () => {
  it('το 1850 είναι στην αρχή και το 1999 στο τέλος της γραμμής', () => {
    expect(yearToPercent(1850)).toBe(0);
    expect(yearToPercent(1999)).toBe(100);
  });
});

describe('distanceText', () => {
  it('γράφει «Ακριβώς!», «1 χρόνο» και «N χρόνια»', () => {
    expect(distanceText(0, text.reveal)).toBe(text.reveal.exact);
    expect(distanceText(1, text.reveal)).toBe(`1 ${text.reveal.yearAway}`);
    expect(distanceText(7, text.reveal)).toBe(`7 ${text.reveal.yearsAway}`);
  });
});

describe('secondsLeft', () => {
  it('μετράει με την ώρα του server (διορθωμένη με το clockOffset)', () => {
    expect(secondsLeft(100_000 + 20_000, 5_000, 95_000)).toBe(20);
  });
  it('δεν πέφτει ποτέ κάτω από 0', () => {
    expect(secondsLeft(1_000, 0, 50_000)).toBe(0);
    expect(secondsLeft(null, 0, 50_000)).toBe(0);
  });
});

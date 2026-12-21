import { describe, it, expect } from 'vitest';
import { splitByWeight } from './transportSplit';

describe('splitByWeight', () => {
  it('splits by weight and adds up to the total', () => {
    const s = splitByWeight(600, [1000, 500, 500, 100]);
    expect(s.reduce((a, b) => a + b, 0)).toBeCloseTo(600, 2);
    expect(s[0]).toBeGreaterThan(s[1]);
    expect(s[1]).toBe(s[2]);
  });
  it('never loses a cent on awkward splits', () => {
    const s = splitByWeight(100, [1, 1, 1]);
    expect(s.reduce((a, b) => a + b, 0)).toBeCloseTo(100, 2);
  });
  it('gives 0 when there is no weight or no total', () => {
    expect(splitByWeight(500, [0, 0])).toEqual([0, 0]);
    expect(splitByWeight(0, [5, 5])).toEqual([0, 0]);
  });
});

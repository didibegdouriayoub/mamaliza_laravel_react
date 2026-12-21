/** Split a truck's transport fee between its lots, in proportion to weight. Shares add up exactly to the total. */
export function splitByWeight(total: number, kgs: number[]): number[] {
  const sum = kgs.reduce((s, k) => s + (k > 0 ? k : 0), 0);
  if (sum <= 0 || !(total > 0)) return kgs.map(() => 0);
  const cents = Math.round(total * 100);
  const raw = kgs.map(k => (k > 0 ? (k / sum) * cents : 0));
  const out = raw.map(Math.floor);
  let left = cents - out.reduce((s, v) => s + v, 0);
  const order = raw.map((r, i) => ({ i, f: r - Math.floor(r) })).sort((a, b) => b.f - a.f);
  for (let n = 0; left > 0 && n < order.length; n++, left--) out[order[n].i]++;
  return out.map(v => v / 100);
}

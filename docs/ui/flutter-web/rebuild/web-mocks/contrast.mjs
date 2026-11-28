// WCAG 2.x contrast for every text/background pair used in mai-gida-web.html. Run: node contrast.mjs
const lum = h => { const c = [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16) / 255).map(v => v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4); return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; };
const mix = (a, b, t) => '#' + [1, 3, 5].map(i => Math.round(parseInt(a.slice(i, i + 2), 16) * t + parseInt(b.slice(i, i + 2), 16) * (1 - t)).toString(16).padStart(2, '0')).join('');
const cr = (f, b) => { const [x, y] = [lum(f), lum(b)].sort((p, q) => q - p); return (x + .05) / (y + .05); };
const P = [
  ['Body text on plaster', '#24160e', '#f4ece0'], ['Body text on paper (cards)', '#24160e', '#fbf8f2'], ['Muted text on plaster', '#655346', '#f4ece0'], ['Muted text on paper', '#655346', '#fbf8f2'], ['Muted text on white (inputs)', '#655346', '#ffffff'],
  ['Muted on plaster-deep (skeleton, seg)', '#655346', '#e8dcc8'], ['White on tubali (rail, primary button)', '#ffffff', '#8d3314'], ['Rail sub text on tubali', '#f8e2d6', '#8d3314'], ['Rail text on tubali', '#fbf8f2', '#8d3314'],
  ['Active rail item: tubali-deep on plaster', '#6e260d', '#f4ece0'], ['White on tubali-deep (button hover)', '#ffffff', '#6e260d'], ['Chip ok', '#15623a', '#e4f3ea'], ['Chip brass', '#4a3206', '#fbf3d9'], ['Chip stop', '#b42318', '#fdecec'],
  ['Chip indigo', '#1e3a52', '#e8eff5'], ['Chip tubali', '#6e260d', '#f8e8e0'], ['Chip mut', '#382419', '#e8dcc8'], ['Sandbox pill', '#4a3206', '#fbf3d9'], ['Kohl on tubali-soft (selected row)', '#24160e', '#f8e8e0'],
  ['Muted on tubali-soft', '#655346', '#f8e8e0'], ['Next-action caption', '#5b2a14', '#f8e8e0'], ['Stop caption on stop-soft', '#7a1a12', '#fdecec'], ['Ok caption on ok-soft', '#0f4a2b', '#e4f3ea'], ['Muted on ok-soft', '#655346', '#e4f3ea'],
  ['Tubali label on tubali-soft', '#6e260d', '#f8e8e0'], ['Stop label on stop-soft', '#b42318', '#fdecec'], ['Ok label on ok-soft', '#15623a', '#e4f3ea'], ['White on ok (button)', '#ffffff', '#15623a'], ['Stop text on stop-soft (button)', '#b42318', '#fdecec'],
  ['Disabled button text', '#6f5e50', '#ece3d5'], ['Seg on: plaster on kohl', '#f4ece0', '#24160e'], ['Offline bar white on kohl', '#ffffff', '#24160e'], ['Bank card sub text', '#e5d2c0', '#3c2518'], ['Bank card number', '#fbf8f2', '#3c2518'],
  ['Mono code on ok-soft', '#15623a', '#e4f3ea'], ['Mono code on stop-soft', '#b42318', '#fdecec'], ['Glass bar text (84% paper over tubali backdrop, worst)', '#24160e', mix('#fbf8f2', '#8d3314', .84)], ['Glass muted over tubali backdrop, worst', '#655346', mix('#fbf8f2', '#8d3314', .84)],
  ['Glass modal muted over kohl scrim, worst', '#655346', mix('#fbf8f2', '#24160e', .90)], ['Focus ring indigo on plaster (non-text, needs 3:1)', '#1e3a52', '#f4ece0'], ['Tubali peak on plaster (non-text 3:1)', '#8d3314', '#f4ece0'],
];
console.log('| Pair | Text | Background | Ratio | Need | Result |\n|---|---|---|---|---|---|');
let bad = 0;
for (const [n, f, b] of P) { const r = cr(f, b); const need = n.includes('non-text') ? 3 : 4.5; const ok = r >= need; if (!ok) bad++; console.log(`| ${n} | ${f} | ${b} | ${r.toFixed(2)} | ${need} | ${ok ? 'pass' : 'FAIL'} |`); }
console.log('\nfailures: ' + bad);

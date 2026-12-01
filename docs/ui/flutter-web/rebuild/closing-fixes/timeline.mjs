// Closing fixes: the timeline of one dev letting as the tenant sees it (times as the API sends them). Never prints a token.
import { call, login } from '../fix-7-flutter/api.mjs';
const t = await login('08030000001');
const v = (await call('GET', `/lettings/${process.argv[2] || 'MG-KD-5C840A'}`, t)).j?.data;
for (const r of v.timeline.slice(-6)) console.log(r.at, r.label);

// A tiny chat-completions server for the InputRun UI tests. It plays the buying agent: search, then draft 10 bags from the
// first mill that is Kano Feed Mill, then say what it did. It never sees a real model; the app reaches it through
// AGENT_API_URL exactly as it would reach a real provider.
import { createServer } from 'node:http';

const port = Number(process.env.MOCK_AGENT_PORT ?? 8190);

const reply = (res, message) => {
    res.writeHead(200, { 'content-type': 'application/json' });
    res.end(JSON.stringify({ choices: [{ message }] }));
};

const call = (name, args) => ({ role: 'assistant', content: null, tool_calls: [{ id: `call_${name}`, type: 'function', function: { name, arguments: JSON.stringify(args) } }] });

createServer((req, res) => {
    if (req.method === 'GET') {
        res.writeHead(200).end('ok');
        return;
    }
    let body = '';
    req.on('data', (c) => (body += c));
    req.on('end', () => {
        const { messages = [] } = JSON.parse(body || '{}');
        const last = messages[messages.length - 1] ?? {};
        if (last.role === 'user') return reply(res, call('search_catalog', { query: 'layer feed' }));
        if (last.role === 'tool' && last.tool_call_id === 'call_search_catalog') {
            const items = JSON.parse(last.content).items ?? [];
            const kano = items.find((i) => i.mill === 'Kano Feed Mill') ?? items[0];
            return reply(res, call('draft_order', { lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard' }));
        }
        if (last.role === 'tool' && last.tool_call_id === 'call_draft_order') {
            const r = JSON.parse(last.content);
            return reply(res, { role: 'assistant', content: `I drafted 10 bags of layer feed from ${r.mill} for ${r.order_total}. Open the order to check it and approve it.` });
        }
        return reply(res, { role: 'assistant', content: 'I could not do that.' });
    });
}).listen(port, '127.0.0.1');

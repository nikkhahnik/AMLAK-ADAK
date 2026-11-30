// Public, read-only MCP endpoint. Only allowlisted fields of published listings leave this function.
import properties from '../../properties.json' with { type: 'json' };

const PUBLIC_FIELDS = ['slug', 'title', 'summary', 'category', 'area_m2', 'bedrooms', 'city', 'public_area', 'cover', 'tour_url', 'code'];
const listings = properties.filter(item => item.is_published === true).map(item =>
  Object.fromEntries(PUBLIC_FIELDS.map(key => [key, item[key] ?? null]))
);
const tools = [
  { name: 'list_public_properties', description: 'List published Adak properties using public listing fields only.', inputSchema: { type: 'object', properties: {}, additionalProperties: false } },
  { name: 'get_public_property', description: 'Get one published Adak property by slug.', inputSchema: { type: 'object', properties: { slug: { type: 'string' } }, required: ['slug'], additionalProperties: false } }
];
const json = (body, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff' } });
const error = (id, code, message) => ({ jsonrpc: '2.0', id, error: { code, message } });

export default async function handler(request) {
  if (request.method !== 'POST') return json({ error: 'POST required' }, 405);
  const origin = request.headers.get('origin');
  if (origin) {
    try { if (new URL(origin).host !== new URL(request.url).host) return json({ error: 'Origin not allowed' }, 403); }
    catch { return json({ error: 'Origin not allowed' }, 403); }
  }
  let call;
  try { call = await request.json(); } catch { return json(error(null, -32700, 'Invalid JSON'), 400); }
  if (!call || call.jsonrpc !== '2.0' || Array.isArray(call) || typeof call.method !== 'string') return json(error(call?.id ?? null, -32600, 'Invalid request'), 400);
  if (call.method === 'notifications/initialized') return new Response(null, { status: 202 });
  const id = call.id ?? null;
  if (call.method === 'initialize') return json({ jsonrpc: '2.0', id, result: { protocolVersion: '2025-06-18', capabilities: { tools: {} }, serverInfo: { name: 'adak-public', version: '1.0.0' } } });
  if (call.method === 'ping') return json({ jsonrpc: '2.0', id, result: {} });
  if (call.method === 'tools/list') return json({ jsonrpc: '2.0', id, result: { tools } });
  if (call.method === 'tools/call') {
    const name = call.params?.name;
    const args = call.params?.arguments ?? {};
    let result;
    if (name === 'list_public_properties') result = listings;
    else if (name === 'get_public_property' && typeof args.slug === 'string') result = listings.find(item => item.slug === args.slug) ?? null;
    else return json(error(id, -32602, 'Unknown tool or invalid arguments'), 400);
    return json({ jsonrpc: '2.0', id, result: { content: [{ type: 'text', text: JSON.stringify(result) }] } });
  }
  return json(error(id, -32601, 'Method not found'), 404);
}

export const config = { path: '/mcp' };

// Network first, public GET navigations only. No cookies, tokens, private
// documents, map searches or warnings go into Cache Storage.
const pages = new Set(['/', '/informasi-banjir', '/informasi-longsor', '/panduan-kesiapsiagaan', '/maps']);
const guides = '/api/preparedness';
const name = 'siaganow-public-guides-v1';
async function update() {
    const response = await fetch(guides, {credentials:'omit', redirect:'error', cache:'no-store'});
    if (!response.ok) throw Error('guides');
    const {topics, reviewed} = await response.json();
    if (!topics?.banjir?.sections || !topics?.longsor?.sections) throw Error('content');
    const cache = await caches.open(name);
    await cache.put(guides, Response.json({topics, reviewed, saved:Date.now()}));
}
self.addEventListener('install', event => event.waitUntil(update()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
const escape = value => String(value).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
async function offline() {
    const stored = await (await caches.open(name)).match(guides);
    if (!stored) return Response.error();
    const {topics, saved} = await stored.json();
    const content = Object.values(topics).map(topic =>
        '<details><summary>' + escape(topic.title) + '</summary><p>' + escape(topic.summary) + '</p>' +
        topic.sections.map(s => '<h3>' + escape(s.title) + '</h3><ul>' +
            s.items.map(item => '<li>' + escape(item) + '</li>').join('') + '</ul>').join('') + '</details>').join('');
    return new Response(`<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Panduan luring · SiagaNow</title>
<style>
:root{color-scheme:light dark;--bg:#edf6f3;--card:white;--ink:#122b24;--green:#067455}
@media(prefers-color-scheme:dark){:root{--bg:#081512;--card:#10231e;--ink:#eef8f5;--green:#34d399}}
body{margin:0 auto;max-width:46rem;padding:1.5rem 1rem;background:var(--bg);color:var(--ink);font:1rem/1.6 Poppins,system-ui,sans-serif}
header,summary,a{color:var(--green);font-weight:700}header small{display:block}h1{font-size:1.5rem}
details{background:var(--card);padding:1rem;border-radius:1rem;margin-block:.75rem}summary{cursor:pointer}
</style><header>SiagaNow<small>Siaga Bencana, Selamat Bersama</small></header>
<main><h1>Panduan kesiapsiagaan luring</h1>
<p>Disimpan pada ${new Date(saved).toLocaleString('id-ID')}. Kondisi terkini dan peringatan tidak tersedia.</p>
<a href="">Coba sambungkan kembali</a>${content}</main></html>`, {headers:{
        'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store',
        'Content-Security-Policy':"default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'"
    }});
}
self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || request.mode !== 'navigate' || url.origin !== self.location.origin || !pages.has(url.pathname)) return;
    if (url.pathname === '/panduan-kesiapsiagaan') event.waitUntil(update().catch(() => {}));
    event.respondWith(fetch(request).catch(offline));
});

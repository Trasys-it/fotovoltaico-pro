import assert from 'node:assert/strict';
import {readFile,stat} from 'node:fs/promises';
const html=await readFile('dist/index.html','utf8');
assert.equal((html.match(/<h1(?:\s|>)/g)||[]).length,1);
for(const token of ['noindex,nofollow','https://fotovoltaicopro.it/','og:image','twitter:card','srcset=','application/ld+json','Trasys S.r.l.']) assert.ok(html.includes(token),token);
for(const match of html.matchAll(/\/foto\/[\w-]+\.webp/g)) assert.ok((await stat('dist'+match[0])).size>0,match[0]);
assert.match(await readFile('dist/robots.txt','utf8'),/Disallow: \//);
assert.match(await readFile('dist/sitemap.xml','utf8'),/https:\/\/fotovoltaicopro\.it\//);
console.log('SEO preflight OK');

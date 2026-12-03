// Build standard gettext MO catalogs from the project's singular PO messages.
import {readFileSync, writeFileSync, readdirSync} from 'node:fs';
import {resolve, dirname} from 'node:path';
import {fileURLToPath} from 'node:url';
import {identity} from './identity.mjs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
for (const [component, domain] of [['themes', identity.theme], ['plugins', identity.plugin]]) {
  const base = resolve(root, 'wp-content', component, domain);
  for (const locale of ['en_US', 'fr_FR']) {
  const messages = new Map();
  let id, value;
  let field;
  const finish = () => {if (id !== undefined) messages.set(id, value ?? ''); id = value = field = undefined;};
  const source = readFileSync(resolve(base, `languages/${locale}.po`), 'utf8');
  for (const line of source.split(/\r?\n/)) {
    if (!line.trim()) {finish(); continue;}
    if (line.startsWith('#')) continue;
    if (/^(?:msgid_plural|msgstr\[|msgctxt)/.test(line)) throw Error('Plural/context messages require extending this catalog builder.');
    const match = /^(msgid|msgstr) (".*")$/.exec(line);
    if (match) {field = match[1]; if (field === 'msgid') id = JSON.parse(match[2]); else value = JSON.parse(match[2]);}
    else if (line.startsWith('"')) {if (field === 'msgid') id += JSON.parse(line); else if (field === 'msgstr') value += JSON.parse(line);}
    else throw Error('Invalid PO syntax.');
  }
  finish();
  const required = new Set();
  const scan = directory => {
    for (const entry of readdirSync(directory, {withFileTypes:true})) {
      const path = resolve(directory, entry.name);
      if (entry.isDirectory() && !['tests','tools','languages'].includes(entry.name)) scan(path);
      else if (entry.isFile() && path.endsWith('.php')) {
        for (const match of readFileSync(path, 'utf8').matchAll(/\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*'((?:\\.|[^'])*)'\s*,\s*'([^']+)'\s*\)/g)) {
          if (match[2] === domain) required.add(match[1].replaceAll("\\'", "'").replaceAll('\\\\', '\\'));
        }
      }
    }
  };
  scan(base);
  for (const id of required) {
    const translation = messages.get(id);
    if (!translation) throw Error(`Missing ${locale} translation in ${domain}: ${id}`);
    const tokens = text => [...text.matchAll(/%(?:\d+\$)?[sd]/g)].map(m=>m[0]).sort();
    if (JSON.stringify(tokens(id)) !== JSON.stringify(tokens(translation))) throw Error(`Mismatched translation placeholders: ${id}`);
  }
  const sorted = [...messages].sort(([a],[b])=>Buffer.compare(Buffer.from(a),Buffer.from(b)));
  const count = sorted.length;
  const originalTable = Buffer.alloc(count * 8), translatedTable = Buffer.alloc(count * 8);
  let position = 28 + count * 16;
  const originals = [], translations = [];
  for (const [index,[id]] of sorted.entries()) {
    const bytes = Buffer.from(id); originalTable.writeUInt32LE(bytes.length,index*8);originalTable.writeUInt32LE(position,index*8+4);originals.push(bytes,Buffer.from([0]));position+=bytes.length+1;
  }
  for (const [index,[,text]] of sorted.entries()) {
    const bytes = Buffer.from(text);translatedTable.writeUInt32LE(bytes.length,index*8);translatedTable.writeUInt32LE(position,index*8+4);translations.push(bytes,Buffer.from([0]));position+=bytes.length+1;
  }
  const header = Buffer.alloc(28);header.writeUInt32LE(0x950412de);header.writeUInt32LE(count,8);header.writeUInt32LE(28,12);header.writeUInt32LE(28+count*8,16);
  writeFileSync(resolve(base, 'languages', component === 'themes' ? `${locale}.mo` : `${domain}-${locale}.mo`),Buffer.concat([header,originalTable,translatedTable,...originals,...translations]));
  console.log(`${domain}: ${required.size} source strings covered; standard ${locale}.mo built.`);
  }
}

const fs = require('node:fs');
for (const file of process.argv.slice(2)) {
  const source = fs.readFileSync(file, 'utf8');
  const scripts = [...source.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi)];
  let checked = 0;
  for (const match of scripts) {
    const attrs = match[1] || '';
    if (/\bsrc\s*=/.test(attrs) || /application\/ld\+json/i.test(attrs)) continue;
    const js = match[2].trim();
    if (!js) continue;
    try { new Function(js); }
    catch (error) { throw new Error(file + ': inline script ' + (checked + 1) + ': ' + error.message); }
    checked++;
  }
  console.log(file + ': ' + checked + ' inline script(s) passed syntax validation');
}

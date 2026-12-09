// usage: node render.js travel preview|full
const { chromium } = require('playwright'); const fs = require('fs'); const path = require('path');
const [name, mode = 'preview'] = process.argv.slice(2);
const tl = JSON.parse(fs.readFileSync(`${name}_timeline.json`)); const sc = JSON.parse(fs.readFileSync('script.json'))[name];
tl.scenes.forEach(s => s.say = sc.lines.find(l => l.id === s.id).say);
(async () => {
  const br = await chromium.launch(); const p = await (await br.newContext({ viewport: { width: 1080, height: 1920 }, deviceScaleFactor: 1 })).newPage();
  const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('console', m => { if (m.type() === 'error') errs.push(m.text()); });
  await p.goto('file://' + path.resolve('reel.html') + '?v=' + name); await p.evaluate(tl => init(tl), tl);
  await p.evaluate(() => document.fonts.ready);
  if (mode === 'preview') {
    fs.mkdirSync(`prev_${name}`, { recursive: true });
    for (const s of tl.scenes) {
      const t = Math.min(s.end - .05, s.v1 - .1);
      await p.evaluate(t => render(t), t); await p.screenshot({ path: `prev_${name}/${s.id}.jpg`, type: 'jpeg', quality: 70 });
    }
  } else {
    const dir = `frames_${name}`; fs.rmSync(dir, { recursive: true, force: true }); fs.mkdirSync(dir);
    const N = Math.round(tl.total * 30);
    for (let i = 0; i < N; i++) {
      await p.evaluate(t => render(t), i / 30);
      await p.screenshot({ path: `${dir}/f${String(i).padStart(5, '0')}.jpg`, type: 'jpeg', quality: 93 });
      if (i % 300 === 0) console.log(name, i, '/', N);
    }
  }
  console.log('errors:', JSON.stringify(errs)); await br.close();
})();

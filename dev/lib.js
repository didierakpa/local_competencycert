const {chromium} = require('playwright');
const B = process.env.BASE || 'http://localhost:8088', L = B + '/local/planclasse';
let ok = 0, ko = 0; const errors = [];
const check = (c, m) => { if (c) ok++; else { ko++; console.log('FAIL', m); } };
async function session(br, user, vp = {width: 1366, height: 900}, scale = 1) {
  const ctx = await br.newContext({viewport: vp, deviceScaleFactor: scale}); const pg = await ctx.newPage();
  pg.on('pageerror', e => errors.push(user + ' js: ' + e.message));
  pg.on('console', m => { if (m.type() === 'error' && !m.text().includes('404')) errors.push(user + ' console: ' + m.text()); });
  await pg.goto(B + '/login/index.php'); await pg.waitForLoadState('networkidle'); await pg.waitForTimeout(800);
  await pg.fill('#username', user); await pg.fill('#password', 'Test123!');
  await Promise.all([pg.waitForURL(u => !u.pathname.endsWith('/login/index.php'), {timeout: 60000}), pg.click('#loginbtn')]);
  await pg.waitForLoadState('networkidle'); return pg;
}
const clean = async (pg, m) => check(!(await pg.content()).match(/Debug info:|Fatal error|Warning<\/b>|Notice<\/b>|\[\[[a-z_:]+\]\]|debuggingmessage|Exception -/), m + ' has no PHP message ' + pg.url());
module.exports = {chromium, B, L, check, session, clean, result: () => { console.log('ok', ok, 'fail', ko); console.log(errors.slice(0, 12).join('\n')); }};

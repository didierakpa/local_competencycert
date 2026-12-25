// Suivi par groupe, échéances et vue de l'apprenant. À lancer après seed_screenshots.php.
const {chromium, B, check, session, clean, result} = require('./lib');
const L = B + '/local/competencycert';
const cp = require('child_process');
const php = c => cp.execSync(`php -r 'define("CLI_SCRIPT",true);require "${process.env.CFGROOT}/config.php"; ${c}'`).toString().trim();
const SEED = JSON.parse(require('fs').readFileSync('/tmp/seedids.json'));
(async () => {
  const br = await chromium.launch();
  const p = await session(br, 'prof', {width: 1366, height: 1000});
  const T = L + '/track.php?id=' + SEED.pid;
  const certs = () => Number(php('echo $DB->count_records("local_competencycert_cert");'));
  const evid = () => Number(php('echo $DB->count_records("competency_evidence");'));
  const ready = () => p.locator('[data-cc=ready]').innerText();
  await p.goto(T); await clean(p, 'track'); await p.waitForTimeout(1000);
  check(await p.evaluate(() => { const t = document.querySelector('#cc-levels .table-responsive, #cc-levels'); return t.scrollWidth <= t.clientWidth + 1; }), 'table fits the screen');
  check(await ready() === '2', 'two ready ' + await ready());
  check(await p.locator('[data-cc=save]').isDisabled(), 'save disabled at start');
  const row = p.locator('#cc-levels tr', {hasText: 'Olivia Turner'});
  const sel = row.locator('select').nth(1);
  await sel.selectOption('3');
  check(await ready() === '3', 'three ready after change ' + await ready());
  check(await row.locator('[data-cc=achieved]').innerText() === '5', 'achieved updated');
  check(await row.locator('[data-cc=eligible]').isVisible(), 'row ready');
  check(await p.locator('[data-cc=unsaved]').isVisible(), 'unsaved message');
  await sel.selectOption('2');
  check(await ready() === '2' && await p.locator('[data-cc=save]').isDisabled(), 'change undone');
  // Enregistrer : une seule écriture
  await sel.selectOption('3'); let e0 = evid(), c0 = certs();
  await Promise.all([p.waitForNavigation(), p.click('[data-cc=save]')]); await clean(p, 'saved');
  check((await p.content()).includes('Levels saved: 1.'), 'saved message'); check(evid() === e0 + 1, 'one evidence written');
  check(certs() === c0, 'no certificate issued by save');
  // Délivrer à tous, avec une modification en attente
  await p.waitForTimeout(800);
  await p.locator('#cc-levels tr', {hasText: 'Mia Patel'}).locator('select').first().selectOption('2');
  await Promise.all([p.waitForNavigation(), p.click('[data-cc=issueall]')]); await clean(p, 'issued');
  const html = await p.content();
  check(html.includes('Levels saved: 1.') && html.includes('Certificates issued: 3.'), 'group issue message');
  check(certs() === c0 + 3, 'three certificates'); check(await p.locator('[data-cc=issueall]').isDisabled(), 'nothing left');
  // Délivrer à une personne depuis la ligne, avec modifications non enregistrées
  await p.waitForTimeout(800);
  const noah = p.locator('#cc-levels tr', {hasText: 'Noah Bennett'});
  for (const k of [1, 2, 3]) await noah.locator('select').nth(k).selectOption('3');
  await Promise.all([p.waitForNavigation(), noah.locator('button[name=issue]').click()]);
  check(/Levels saved: 3\. Certificate CC-\d{4}-\d{5} issued/.test(await p.content()), 'row issue saves first');
  // Révoquer : la personne ne revient pas dans la délivrance groupée
  await noah.locator('summary').click(); await noah.locator('input[name=reason]').fill('Mistake');
  await Promise.all([p.waitForNavigation(), noah.locator('button:has-text("Revoke")').click()]); await clean(p, 'revoked');
  check(await ready() === '0' && await noah.locator('button[name=issue]').isVisible(), 'revoked person: row button only');
  await p.goto(T + '&show=ready'); await clean(p, 'ready'); check((await p.content()).includes('Nobody is waiting'), 'empty ready list');
  // Échéances
  await p.goto(T + '&show=expiring'); await clean(p, 'expiring');
  check(await p.locator('button[name=renew]').count() === 4, 'four to renew');
  check((await p.content()).includes('Expired 9 days ago') && (await p.content()).includes('In 12 days'), 'delays');
  await p.screenshot({path: '/tmp/shots/exp.png', fullPage: true});
  await Promise.all([p.waitForNavigation(), p.locator('tr', {hasText: 'Oscar Reid'}).locator('button[name=renew]').click()]);
  await clean(p, 'renewed'); check(await p.locator('button[name=renew]').count() === 3 && p.url().includes('expiring'), 'renewed, same view');
  await p.goto(T); await p.screenshot({path: '/tmp/shots/track.png', fullPage: true});
  check(await p.locator('tr', {hasText: 'Grace Palmer'}).locator('select').count() === 0, 'former participant not editable');
  const csv = await (await p.request.get(T + '&download=1')).text(); check(/Palmer.*Expired/.test(csv), 'csv shows expired');
  // Mention sous le commentaire
  await p.goto(L + '/assess.php?id=' + SEED.pid + '&userid=' + SEED.olivia); await clean(p, 'assess');
  check((await p.content()).includes('can read this comment'), 'visible comment notice');
  // Évaluateur : enregistre, ne délivre pas
  const a = await session(br, 'assesseur'); await a.goto(T); await clean(a, 'assessor');
  check(await a.locator('[data-cc=issueall], button[name=issue], button[name=renew]').count() === 0, 'assessor cannot issue');
  c0 = certs(); const key = await a.evaluate(() => M.cfg.sesskey);
  await a.request.post(T, {form: {sesskey: key, grid: 1, issueall: 1}}); check(certs() === c0, 'assessor post refused');
  // Apprenant
  const s = await session(br, 'learner3'); await s.goto(L + '/index.php'); await clean(s, 'learner');
  let t = await s.content(); check(t.includes('My pathways') && t.includes('Check the credit balances again.'), 'learner sees comments');
  await s.screenshot({path: '/tmp/shots/learner.png', fullPage: true});
  const s2 = await session(br, 'learner5'); await s2.goto(L + '/index.php'); await clean(s2, 'learner 5');
  t = await s2.content(); check(t.includes('Required competencies still to master: Record journal entries (ACC1), Prepare a trial balance (ACC2).') && t.includes('Other competencies still to master: 2.'), 'what is missing');
  php('set_config("learnerview",0,"local_competencycert");');
  await s2.goto(L + '/index.php'); check(!(await s2.content()).includes('My pathways'), 'hidden when disabled');
  await p.goto(L + '/assess.php?id=' + SEED.pid + '&userid=' + SEED.olivia); check(!(await p.content()).includes('can read this comment'), 'no notice when disabled');
  php('set_config("learnerview",1,"local_competencycert");');
  await br.close(); result();
})();

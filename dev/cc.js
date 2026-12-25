const {chromium, B, check, session, clean, result} = require('./lib');
const L = B + '/local/competencycert';
(async () => {
  const br = await chromium.launch();
  const prof = await session(br, 'prof', {width: 1366, height: 900}, 1);
  await prof.goto(L + '/index.php'); await clean(prof, 'index');
  check((await prof.content()).includes('Add a pathway'), 'add button');
  await prof.screenshot({path: '/tmp/shots/cc-1-index-empty.png'});

  // create the pathway
  await prof.goto(L + '/pathway.php'); await clean(prof, 'pathway form');
  await prof.fill('#id_name', 'Attestation de comptabilite');
  await prof.fill('#id_description', 'Competences de saisie et d analyse comptable.');
  await prof.selectOption('#id_cohortid', {label: await prof.locator('#id_cohortid option:nth-child(2)').innerText()});
  await prof.fill('#id_mincount', '3'); await prof.fill('#id_validity', '24');
  await Promise.all([prof.waitForNavigation(), prof.click('#id_submitbutton')]);
  await prof.waitForLoadState('networkidle'); await clean(prof, 'pathway edit');
  check(/id=\d+/.test(prof.url()), 'redirected to edit ' + prof.url());
  const selects = await prof.locator('select[id^=id_level_]').count();
  check(selects === 4, 'four competencies listed: ' + selects);
  const ids = await prof.locator('select[id^=id_level_]').evaluateAll(e => e.map(x => x.id));
  await prof.selectOption('#' + ids[0], '2'); await prof.selectOption('#' + ids[1], '1');
  await prof.selectOption('#' + ids[2], '1'); await prof.selectOption('#' + ids[3], '1');
  await prof.screenshot({path: '/tmp/shots/cc-2-pathway.png', fullPage: false});
  await Promise.all([prof.waitForNavigation(), prof.click('#id_submitbutton')]);
  await clean(prof, 'index after save');
  check((await prof.content()).includes('3 of 4 competencies'), 'rule summary on index');
  await prof.screenshot({path: '/tmp/shots/cc-3-index.png'});
  const pid = await prof.locator('a[href*="track.php?id="]').first().getAttribute('href').then(h => h.match(/id=(\d+)/)[1]);

  // assess two students
  const students = [];
  for (let i = 1; i <= 2; i++) {
    await prof.goto(L + '/track.php?id=' + pid); await clean(prof, 'track');
    await prof.goto(B + '/user/index.php?id=1'); // no-op, just ensures session
  }
  await prof.goto(L + '/track.php?id=' + pid);
  check((await prof.content()).includes('Assess another person'), 'add person form');
  await prof.screenshot({path: '/tmp/shots/cc-4-track-empty.png'});
  const uids = await prof.evaluate(async () => []);
  // pick two cohort members through the database ids written by a PHP helper
  const fs = require('fs'); const ids2 = fs.readFileSync('/tmp/cc_users.txt', 'utf8').trim().split(',');
  for (const [n, uid] of ids2.entries()) {
    await prof.goto(L + '/assess.php?id=' + pid + '&userid=' + uid); await clean(prof, 'assess');
    const grades = await prof.locator('select[id^=id_grade_]').evaluateAll(e => e.map(x => x.id));
    const levels = n === 0 ? ['3', '3', '4', '2'] : ['3', '2', '0', '0'];
    for (let k = 0; k < grades.length; k++) await prof.selectOption('#' + grades[k], levels[k]);
    console.log('URL', prof.url()); await prof.screenshot({path:'/tmp/shots/dbg3.png'}); const notes = await prof.locator('input[id^=id_note_]').first();
    await notes.fill('Bon travail en atelier.');
    if (n === 0) await prof.screenshot({path: '/tmp/shots/cc-5-assess.png', fullPage: true});
    await Promise.all([prof.waitForNavigation(), prof.click('#id_submitbutton')]);
    await clean(prof, 'after assess'); check((await prof.content()).includes('competencies updated'), 'assess message');
  }
  await prof.screenshot({path: '/tmp/shots/cc-6-track.png', fullPage: true});
  check((await prof.content()).includes('Ready to be certified'), 'student 1 eligible');
  check((await prof.content()).includes('In progress'), 'student 2 in progress');

  // csv export
  const csv = await prof.request.get(L + '/track.php?id=' + pid + '&download=1');
  check(csv.status() === 200 && (await csv.text()).includes('s0@example.com'), 'csv export ' + csv.status());

  // issue
  await Promise.all([prof.waitForNavigation(), prof.click('button:has-text("Issue the certificate")')]);
  await clean(prof, 'after issue');
  check((await prof.content()).includes('Certificates issued: 1.'), 'issued message');
  const num = (await prof.content()).match(/CC-\d{4}-\d{5}/)[0];
  await prof.screenshot({path: '/tmp/shots/cc-7-issued.png', fullPage: true});
  // pdf
  const href = await prof.locator('a[href*="certificate.php"]').first().getAttribute('href');
  const resp = await prof.request.get(href);
  check(resp.status() === 200 && (resp.headers()['content-type'] || '').includes('pdf'), 'pdf served ' + resp.status());
  require('fs').writeFileSync('/tmp/shots/certificate.pdf', await resp.body());
  // verify page without login
  const code = (await require('child_process').execSync(`php -r 'define("CLI_SCRIPT",true);require "${process.env.CFGROOT}/config.php"; echo $DB->get_field("local_competencycert_cert","code",["number"=>"${num}"]);'`)).toString().trim();
  const anon = await (await br.newContext({viewport: {width: 1000, height: 800}})).newPage();
  await anon.goto(L + '/verify.php?code=' + code.toLowerCase().replace(/-/g, ' ')); await clean(anon, 'verify');
  check((await anon.content()).includes('genuine and valid'), 'verify valid');
  await anon.screenshot({path: '/tmp/shots/cc-8-verify.png'});
  await anon.goto(L + '/verify.php?code=ZZZZ-ZZZZ-ZZZZ');
  check((await anon.content()).includes('No certificate matches'), 'verify unknown');
  // revoke
  await prof.goto(L + '/track.php?id=' + pid);
  await prof.click('summary:has-text("Revoke")'); await prof.fill('input[name=reason]', 'Erreur de saisie');
  await Promise.all([prof.waitForNavigation(), prof.click('button:has-text("Revoke")')]);
  await anon.goto(L + '/verify.php?code=' + code);
  check((await anon.content()).includes('has been revoked'), 'verify revoked');
  const r2 = await prof.request.get(href); check(r2.status() !== 200, 'revoked pdf refused');
  // eligible again => re-issue
  await prof.goto(L + '/track.php?id=' + pid);
  check((await prof.content()).includes('Issue the certificate'), 'can reissue after revoke');

  // assessor: sees tracking, cannot issue or edit
  const ass = await session(br, 'assesseur');
  await ass.goto(L + '/track.php?id=' + pid); await clean(ass, 'assessor track');
  check(!(await ass.content()).includes('Issue the certificate'), 'assessor has no issue button');
  check(await ass.locator('summary, button:has-text("Revoke")').count() === 0, 'assessor has no revoke');
  const denied = await ass.goto(L + '/pathway.php'); check((await ass.content()).match(/Sorry, but you do not currently have permissions|nopermissions/i) !== null, 'assessor cannot edit');
  await ass.goto(L + '/assess.php?id=' + pid + '&userid=' + ids2[0]); check((await ass.content()).includes('Saisir'), 'assessor can assess');

  // student sees nothing of pathways, only own certificates
  const su = await session(br, process.argv[2] || 'eleve1');
  await su.goto(L + '/index.php'); await clean(su, 'student index');
  check(!(await su.content()).includes('Pathways'), 'student has no pathway list');
  const s = await su.goto(L + '/track.php?id=' + pid); check(s.status() >= 400 || (await su.content()).match(/permission/i), 'student cannot open tracking');
  await su.goto(L + '/index.php'); await su.screenshot({path: '/tmp/shots/cc-9-student.png'});
  await br.close(); result();
})();

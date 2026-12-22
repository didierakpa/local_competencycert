const {chromium, B, check, session, clean, result} = require('./lib');
const L = B + '/local/competencycert';
const sh = c => require('child_process').execSync(c).toString().trim();
(async () => {
  const br = await chromium.launch();
  const pid = sh(`php -r 'define("CLI_SCRIPT",true);require "${process.env.CFGROOT||'/srv/moodle'}/config.php"; echo $DB->get_field_sql("SELECT MAX(id) FROM {local_competencycert_path}");'`);
  const prof = await session(br, 'prof', {width: 1366, height: 1000});
  await prof.goto(L + '/assess.php?id=' + pid + '&userid=' + (process.env.UID_T || 37)); await clean(prof, 'assess form');
  await prof.waitForSelector('.fp-btn-add', {timeout: 20000}).catch(() => {}); await prof.waitForTimeout(1500); check(await prof.locator('.fp-btn-add').count() >= 4, 'file managers shown ' + await prof.locator('.fp-btn-add').count());
  await prof.locator('.fp-btn-add a').first().click();
  await prof.click('.fp-repo-area >> text=Upload a file'); await prof.waitForSelector('input[name=repo_upload_file]', {timeout: 10000});
  await prof.setInputFiles('input[name=repo_upload_file]', '/tmp/preuve.txt');
  await prof.click('.fp-upload-btn');
  await prof.waitForSelector('.fp-filename:has-text("preuve.txt")', {timeout: 20000});
  await prof.waitForTimeout(500);
  const g = await prof.locator('select[id^=id_grade_]').first().getAttribute('id');
  await prof.selectOption('#' + g, '3');
  await prof.screenshot({path: '/tmp/shots/cc-10-file.png'});
  await Promise.all([prof.waitForNavigation(), prof.click('#id_submitbutton')]);
  await clean(prof, 'after save'); check((await prof.content()).includes('competencies updated'), 'saved');
  const url = sh(`php -r 'define("CLI_SCRIPT",true);require "${process.env.CFGROOT||'/srv/moodle'}/config.php"; echo $DB->get_field_sql("SELECT e.url FROM {competency_evidence} e JOIN {competency_usercomp} uc ON uc.id=e.usercompetencyid WHERE uc.userid=${process.env.UID_T||37} AND e.url IS NOT NULL ORDER BY e.id DESC LIMIT 1");'`);
  console.log('url', url); check(url.includes('pluginfile.php') && url.includes('local_competencycert/evidence'), 'evidence links to the file');
  const r = await prof.request.get(url); check(r.status() === 200 && (await r.text()).includes('Releve'), 'assessor reads file ' + r.status());
  const own = await session(br, 's3'); const r2 = await own.request.get(url); check(r2.status() === 200, 'holder reads own file ' + r2.status());
  const other = await session(br, 's4'); const r3 = await other.request.get(url); check(r3.status() !== 200, 'other student refused ' + r3.status());
  // appears in the learning evidence of the core
  await own.goto(B + '/admin/tool/lp/user_evidence_list.php?userid=${process.env.UID_T||37}').catch(() => {});
  // privacy export / delete
  const out = sh(`cd ${process.env.CFGROOT||'/srv/moodle'} && php -r 'define("CLI_SCRIPT",true);require "config.php"; $c=\\local_competencycert\\privacy\\provider::get_contexts_for_userid(${process.env.UID_T||37}); echo count($c->get_contextids());'`);
  check(parseInt(out) >= 1, 'privacy contexts include the file: ' + out);
  await br.close(); result();
})();

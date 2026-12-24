const {chromium, B, session, clean} = require('./lib');
const fs = require('fs'); const cp = require('child_process');
const php = c => cp.execSync(`php -r 'define("CLI_SCRIPT",true);require "${process.env.CFGROOT}/config.php"; ${c}'`).toString().trim();
const L = B + '/local/competencycert', O = '/tmp/market/';
const SEED = JSON.parse(fs.readFileSync('/tmp/seedids.json'));
const VP = {width: 1280, height: 760};
async function login(br, user, vp) {
  const p = await session(br, user, vp || VP, 2);
  p.on('load', () => p.addStyleTag({content: '#page-footer{display:none !important}'}).catch(() => {}));
  return p;
}
const upload = async (p, idx, file) => {
  await p.locator('.fp-btn-add').nth(idx).click();
  await p.click('.fp-repo-area >> text=Upload a file >> visible=true');
  await p.waitForSelector('input[name=repo_upload_file]', {state: 'attached', timeout: 10000}).catch(() => {});
  await p.locator('input[name=repo_upload_file]').last().setInputFiles(file);
  await p.locator('.fp-upload-btn').locator('visible=true').first().click();
  await p.waitForSelector('.fp-filename:has-text("' + file.split('/').pop() + '")', {timeout: 20000}); await p.waitForTimeout(600);
};
(async () => {
  const br = await chromium.launch();
  // Settings (admin) with logo and signature
  const adm = await login(br, 'admin', {width: 1280, height: 900});
  await adm.goto(B + '/admin/settings.php?section=local_competencycert');
  await upload(adm, 0, '/tmp/logo2.png'); await upload(adm, 1, '/tmp/sign2.png');
  await adm.fill('[name="s_local_competencycert_issuer"]', 'Riverside Training Centre');
  await adm.fill('[name="s_local_competencycert_signer"]', 'Dr Helen Carter, Director');
  await adm.fill('[name="s_local_competencycert_colour"]', '#1d4e89');
  await adm.fill('[name="s_local_competencycert_footer"]', 'Riverside Training Centre - Registered training provider no. 2026-0417');
  await Promise.all([adm.waitForNavigation(), adm.click('button:has-text("Save changes")')]);
  await adm.goto(B + '/admin/settings.php?section=local_competencycert'); await adm.waitForTimeout(1500);
  await adm.screenshot({path: O + '08-site-settings.png', fullPage: true});

  const prof = await login(br, 'prof');
  await prof.goto(L + '/index.php'); await prof.waitForTimeout(500); await prof.screenshot({path: O + '01-pathways.png'});
  await prof.goto(L + '/pathway.php?id=' + SEED.pid + ''); await prof.waitForTimeout(800);
  await prof.screenshot({path: O + '02-pathway-competencies.png', fullPage: true});
  await prof.click('a[href="#id_certheadercontainer"]'); await prof.waitForTimeout(600);
  await prof.evaluate(() => window.scrollTo(0, 0));
  await prof.screenshot({path: O + '03-pathway-certificate-options.png', fullPage: true});
  await prof.goto(L + '/track.php?id=' + SEED.pid + ''); await prof.waitForTimeout(1200);
  await prof.screenshot({path: O + '04-tracking.png', fullPage: true});
  // assess Olivia with a file
  await prof.goto(L + '/assess.php?id=' + SEED.pid + '&userid=' + SEED.olivia + ''); await prof.waitForSelector('.fp-btn-add');
  await upload(prof, 0, '/tmp/observation-sheet.pdf');
  await prof.fill('#id_note_' + SEED.acc1, 'Accurate and fast in the workshop.').catch(() => {});
  await prof.screenshot({path: O + '05-assessment.png', clip: {x: 0, y: 0, width: 1280, height: 900}, fullPage: true});
  await prof.close();
  // PDF certificate (Emma, issued)
  const prof2 = await login(br, 'prof');
  const certid = php('echo $DB->get_field_sql("SELECT MAX(id) FROM {local_competencycert_cert}");');
  const code = php('echo $DB->get_field("local_competencycert_cert","code",["id"=>' + certid + ']);');
  // Built with an example address instead of the one of the test site.
  php('$CFG->wwwroot="https://moodle.example.org"; file_put_contents("' + O + 'certificate.pdf", \\local_competencycert\\local\\certificate::pdf($DB->get_record("local_competencycert_cert",["id"=>' + certid + ']))->Output("", "S"));');
  cp.execSync(`pdftoppm -r 130 -png -singlefile ${O}certificate.pdf ${O}06-certificate-pdf`);
  // public verification
  const anon = await (await br.newContext({viewport: {width: 1100, height: 700}, deviceScaleFactor: 2})).newPage();
  await anon.goto(L + '/verify.php?code=' + code); await anon.waitForTimeout(600); await anon.screenshot({path: O + '07-public-verification.png'});
  // learner view
  const emma = await login(br, 'learner1', {width: 1280, height: 640});
  await emma.goto(L + '/index.php'); await emma.waitForTimeout(500); await emma.screenshot({path: O + '09-my-certificates.png'});
  await br.close(); console.log('done');
})();

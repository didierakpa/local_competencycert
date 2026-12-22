const {chromium, B, check, session, clean, result} = require('./lib');
const fs = require('fs'); const cp = require('child_process');
const ROOT = process.env.CFGROOT || '/srv/moodle';
const php = c => cp.execSync(`php -r 'define("CLI_SCRIPT",true);require "${ROOT}/config.php"; ${c}'`).toString().trim();
const L = B + '/local/competencycert';
(async () => {
  const br = await chromium.launch();
  // --- 1. site settings as administrator
  const adm = await session(br, 'admin', {width: 1366, height: 1100});
  await adm.goto(B + '/admin/settings.php?section=local_competencycert'); await clean(adm, 'settings');
  for (const [n, f] of [[0, '/tmp/logo.png'], [1, '/tmp/sign.png']]) {
    await adm.locator('.fp-btn-add').nth(n).click();
    await adm.click('.fp-repo-area >> text=Upload a file >> visible=true');
    await adm.waitForSelector('input[name=repo_upload_file] >> visible=true', {timeout: 10000, state: 'attached'}).catch(() => {});
    await adm.locator('input[name=repo_upload_file]').last().setInputFiles(f);
    await adm.locator('.fp-upload-btn').locator('visible=true').first().click();
    await adm.waitForSelector('.fp-filename:has-text("' + f.split('/').pop() + '")', {timeout: 20000});
    await adm.waitForTimeout(500);
  }
  await adm.fill('[name="s_local_competencycert_issuer"]', 'Lycée des Métiers Sainte Marie');
  await adm.fill('[name="s_local_competencycert_signer"]', 'Le Chef d\'établissement');
  await adm.fill('[name="s_local_competencycert_colour"]', '#a02828');
  await adm.fill('[name="s_local_competencycert_footer"]', 'Organisme enregistré sous le n° 12 34 56789 12');
  await adm.screenshot({path: '/tmp/shots/cc-11-settings.png', fullPage: true});
  await Promise.all([adm.waitForNavigation(), adm.click('button:has-text("Save changes")')]);
  await clean(adm, 'settings saved');
  check(php('echo $DB->count_records("files",["component"=>"local_competencycert","filearea"=>"logo"]) > 1 ? 1 : 0;') === '1', 'logo stored');
  check(php('echo $DB->count_records("files",["component"=>"local_competencycert","filearea"=>"signature"]) > 1 ? 1 : 0;') === '1', 'signature stored');

  // --- 2. pathway customisation as manager
  const prof = await session(br, 'prof', {width: 1366, height: 1100});
  const pid = php('echo $DB->get_field_sql("SELECT MAX(id) FROM {local_competencycert_path}");');
  await prof.goto(L + '/pathway.php?id=' + pid); await clean(prof, 'pathway edit');
  await prof.click('a[href="#id_certheadercontainer"]');
  await prof.fill('#id_certtitle', 'Attestation de compétences professionnelles');
  await prof.fill('#id_certtext', 'pour avoir validé le parcours « {pathway} » et démontré son niveau de maîtrise.');
  await prof.waitForTimeout(400);
  await prof.screenshot({path: '/tmp/shots/cc-12-pathway-cert.png', fullPage: false});
  await Promise.all([prof.waitForNavigation(), prof.click('#id_submitbutton')]);
  await clean(prof, 'pathway saved');
  const saved = php('$p=$DB->get_record("local_competencycert_path",["id"=>' + pid + ']); echo $p->certtitle."|".$p->certtext."|".$p->showlist;');
  check(saved.startsWith('Attestation de compétences professionnelles|pour avoir validé'), 'custom fields saved: ' + saved);

  // --- 3. preview PDF
  const prev = await prof.request.get(L + '/certificate.php?preview=' + pid);
  check(prev.status() === 200 && (prev.headers()['content-type'] || '').includes('pdf'), 'preview served ' + prev.status());
  fs.writeFileSync('/tmp/shots/preview.pdf', await prev.body());
  const txt = cp.execSync('pdftotext -layout /tmp/shots/preview.pdf -').toString();
  check(txt.includes('Attestation de compétences professionnelles'), 'custom title in PDF');
  check(txt.includes('parcours « Test »') || /parcours «\s+\S+/.test(txt), 'custom text with pathway in PDF');
  check(txt.includes('Alex Example'), 'sample holder in PDF');
  check(txt.includes('Organisme enregistré sous le n°'), 'footer in PDF');
  check(txt.includes('Lycée des Métiers Sainte Marie'), 'issuer in PDF');
  check(!txt.includes('Certificate of competence'), 'default title replaced');
  const imgs = cp.execSync('pdfimages -list /tmp/shots/preview.pdf').toString().split('\n').filter(l => /^\s*\d+\s+\d+\s+image/.test(l)).length;
  check(imgs >= 2, 'logo and signature embedded: ' + imgs);
  // a student cannot preview
  const stu = await session(br, 's0'); const r = await stu.request.get(L + '/certificate.php?preview=' + pid);
  check(r.status() >= 400 || !(r.headers()['content-type'] || '').includes('pdf'), 'student cannot preview');

  // --- 4. issued certificate keeps its title after the pathway changes
  const uid = php('$u=$DB->get_record("user",["username"=>"s5"]); echo $u->id;');
  fs.writeFileSync('/tmp/issue.php', `<?php
define('CLI_SCRIPT', true); require '${ROOT}/config.php';
use core_competency\\api; use core_competency\\evidence;
\\core\\session\\manager::set_user(get_admin());
$path = \\local_competencycert\\local\\pathway::get(${pid});
foreach (\\local_competencycert\\local\\pathway::competencies(${pid}) as $cid => $i) {
    api::add_evidence(${uid}, $cid, context_user::instance(${uid}), evidence::ACTION_OVERRIDE, 'evidence_assessed', 'local_competencycert', 'T', false, null, count(\\local_competencycert\\local\\pathway::scale_items($i['competency'])));
}
$c = \\local_competencycert\\local\\certificate::issue($path, ${uid}, 2); echo $c->id;`);
  const num = cp.execSync('php /tmp/issue.php').toString().trim();
  php('$DB->set_field("local_competencycert_path","certtitle","Nouveau titre",["id"=>' + pid + ']);');
  const real = await prof.request.get(L + '/certificate.php?id=' + num);
  check(real.status() === 200, 'issued pdf served ' + real.status());
  fs.writeFileSync('/tmp/shots/issued.pdf', await real.body());
  const t2 = cp.execSync('pdftotext -layout /tmp/shots/issued.pdf -').toString();
  check(t2.includes('Attestation de compétences professionnelles') && !t2.includes('Nouveau titre'), 'issued certificate keeps its title');
  // showlist off
  php('$DB->set_field("local_competencycert_path","showlist",0,["id"=>' + pid + ']);');
  const p2 = await prof.request.get(L + '/certificate.php?preview=' + pid); fs.writeFileSync('/tmp/shots/preview2.pdf', await p2.body());
  const t3 = cp.execSync('pdftotext -layout /tmp/shots/preview2.pdf -').toString();
  const names = php('echo implode("|", array_map(fn($i)=>$i["competency"]->get("shortname"), \\local_competencycert\\local\\pathway::competencies(' + pid + ')));').split('|');
  check(!names.some(n => t3.includes(n + ' (')), 'competency list hidden when disabled');
  php('$DB->set_field("local_competencycert_path","certtitle","",["id"=>' + pid + ']);$DB->set_field("local_competencycert_path","showlist",1,["id"=>' + pid + ']);');
  await br.close(); result();
})();

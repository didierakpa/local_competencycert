# Competency pathways and certificates (local_competencycert)

## Short description (one line)
Assess competencies with or without a course, track each learner's progress towards a pathway, and issue numbered, verifiable PDF certificates.

## Full description

**Competency pathways and certificates** turns Moodle's built-in competency frameworks into a complete certification workflow for universities, training centres and in-company training.

Moodle already stores competency frameworks and learner ratings. This plugin adds what is missing around them: assessing people outside a course, defining what it takes to be certified, and issuing a certificate you can verify.

### What you can do

* **Assess without a course.** An assessor picks a person and a framework, rates each competency on the framework's own scale, adds a comment and attaches evidence (a file or a link). Ratings are written to the person's Moodle learning plan, so nothing is stored twice. Course activities remain optional.
* **Define a pathway.** Choose a framework, the competencies it contains, which ones are required, how many must be mastered, and how long the certificate stays valid. Limit a pathway to a cohort if you wish.
* **Track progress.** One table per pathway shows every learner, each competency level, how many are mastered and the status (in progress, ready to be certified, valid, expired, revoked). Export it as CSV.
* **Issue certificates.** One click issues a numbered PDF (for example CC-2026-00117) with a verification code and a QR code.
* **Verify and revoke.** Anyone can check a certificate on a public page using its code. A manager can revoke a certificate with a reason, and the verification page then says so.
* **Make it yours.** Logo, signature image, colour, footer text and signatory name in the site settings. Title, wording under the name and optional competency list for each pathway, with a layout preview. An issued certificate keeps the title and wording it was issued with.

### Privacy
The plugin implements Moodle's Privacy API: certificates and evidence files are included in a user's data export and removed when the data is deleted. Evidence files are only readable by assessors and by the person assessed.

### Permissions
* `local/competencycert:assess` – rate competencies and see tracking tables.
* `local/competencycert:manage` – create pathways, issue and revoke certificates, change settings.
* Learners see only their own certificates.

### Requirements
Moodle 5.0 to 5.3. Competencies must be enabled on the site (Site administration > Competencies). Moodle 5.3 itself requires PostgreSQL 17 or later.

### Good to know
A certificate issued with this plugin is a certificate of your organisation. The plugin does not give it any legal or regulatory status (for example a national qualification register); that depends on your organisation.

## Screenshots (in this order, with captions)
1. `01-pathways.png` – The list of pathways.
2. `02-pathway-competencies.png` – Choosing the competencies of a pathway and which are required.
3. `03-pathway-certificate-options.png` – Certificate options for a pathway, with preview.
4. `04-tracking.png` – Tracking table: levels, status, issue and revoke.
5. `05-assessment.png` – Assessing a person, with a comment and an evidence file.
6. `06-certificate-pdf.png` – The certificate (PDF) with logo, signature and QR code.
7. `07-public-verification.png` – Public verification page.
8. `08-site-settings.png` – Site settings: logo, signature, colour, footer.
9. `09-my-certificates.png` – A learner's own certificates.

## Release notes (1.0.3)
Fixes the CSV export, long competency lists on the certificate and ampersands in names; completes the privacy support. Compatible with Moodle 5.0 to 5.3. Continuous integration on PostgreSQL and MariaDB runs PHPUnit, Moodle code style, PHPDoc, plugin validation and upgrade savepoint checks.

## Links
* Source code and issue tracker: https://github.com/didierakpa/moodle-local_competencycert
* Licence: GNU GPL v3 or later. Copyright 2026 Didier AKPA.
* Language: English in the package; a French translation will be proposed on lang.moodle.org after approval.

## Before you submit (checklist)
1. Add the repository URL and, if asked, a documentation link (the README can serve).
2. Upload `local_competencycert_1.0.3_marketplace.zip` (English only).
3. Use the nine screenshots above.
4. Choose the category "Local plugins"; price: free.
5. Remember that review is done once for a free plugin and its delay is not guaranteed.

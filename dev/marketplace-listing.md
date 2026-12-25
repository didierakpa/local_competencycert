# Competency pathways and certificates (local_competencycert)

## Short description (one line)
Assess competencies with or without a course, track each learner's progress towards a pathway, and issue numbered, verifiable PDF certificates.

## Full description

**Competency pathways and certificates** turns Moodle's built-in competency frameworks into a complete certification workflow for universities, training centres and in-company training.

Moodle already stores competency frameworks and learner ratings. This plugin adds what is missing around them: assessing people outside a course, defining what it takes to be certified, and issuing a certificate you can verify.

### What you can do

* **Assess without a course.** An assessor picks a person and a framework, rates each competency on the framework's own scale, adds a comment and attaches evidence (a file or a link). Ratings are stored in Moodle's own competency system, so nothing is stored twice. Course activities remain optional.
* **Define a pathway.** Choose a framework, the competencies it contains, which ones are required, how many must be mastered, and how long the certificate stays valid. Limit a pathway to a cohort if you wish.
* **Track and assess a group.** One table per pathway shows every learner, each competency level, how many are mastered and the status. Set the levels directly in the table and export it as CSV.
* **Issue certificates.** One button issues the certificates of everybody who is ready: numbered PDFs (for example CC-2026-00117) with a verification code and a QR code.
* **Renew.** Find the certificates that have expired or expire within three months, and renew them in one click.
* **Keep learners informed.** Optionally, learners see their levels, what they still have to master, and the comments of their assessors.
* **Verify and revoke.** Anyone can check a certificate on a public page using its code. A manager can revoke a certificate with a reason, and the verification page then says so.
* **Make it yours.** Logo, signature image, colour, footer text and signatory name in the site settings. Title, wording under the name and optional competency list for each pathway, with a layout preview. An issued certificate keeps the title and wording it was issued with.

### Privacy
The plugin implements Moodle's Privacy API: certificates and evidence files are included in a user's data export and removed when the data is deleted. Evidence files are only readable by assessors and by the person assessed. The verification page is public: anybody who has the code of a certificate sees the holder's name, the pathway, the organisation, the number, the dates and the status.

### Permissions
* `local/competencycert:assess` – rate competencies and see tracking tables.
* `local/competencycert:manage` – create pathways, issue and revoke certificates. Site settings are changed by an administrator.
* Learners see only their own certificates and, if the site allows it, their own levels and comments.

### Requirements
Moodle 5.0 to 5.3, with PostgreSQL or MariaDB/MySQL. Competencies must be enabled on the site (Site administration > Competencies), with at least one framework. No other plugin and no external service is needed.

### Good to know
A certificate issued with this plugin is a certificate of your organisation. The plugin does not give it any legal or regulatory status (for example a national qualification register); that depends on your organisation.

## Installation and setup
1. Go to Site administration > Plugins > Install plugins and upload the ZIP file, then confirm the installation.
2. Enable competencies in Site administration > Competencies and create or import a competency framework.
3. Go to Site administration > Plugins > Local plugins > Competency pathways and certificates: organisation, logo, signature, colour and footer.
4. Select Certificates in the main navigation, add a pathway and choose its competencies.
5. Open Tracking, set the levels in the table, then select Issue the certificates.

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

## Release notes (1.1.0)
Group rating and issue in the tracking table, renewal of certificates, and an optional learner view.

## Links
* Source code and issue tracker: https://github.com/didierakpa/local_competencycert
* Licence: GNU GPL v3 or later. Copyright 2026 Didier AKPA.
* Language: English in the package; a French translation will be proposed on lang.moodle.org after approval.

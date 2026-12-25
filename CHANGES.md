# Changes

## 1.1.0 (2026-12-25)
- Tracking page: the levels of a group are set directly in the table; one button saves them and issues the certificates of
  everybody who is ready.
- Certificates that have expired or expire within three months are listed and can be renewed in one click.
- Learner view: levels, what is still to master, comments and evidence. New setting, on for a new site, off after an upgrade.
- CSV export: expired certificates are shown with their number and dates.

## 1.0.4 (2026-12-24)
- Tracking page: levels that are not mastered are readable. Pathway page: the site name no longer follows the title.
- README: installation, quick start, permissions, data stored and known limitations.

## 1.0.3 (2026-12-24)
- Tracking page: fixed the CSV export, which stopped on an error page.
- Certificate: competencies that do not fit are listed on a second page; long names and texts are printed smaller.
  The preview shows all the competencies of the pathway.
- Certificate, CSV export and verification page: an ampersand in a name is no longer printed as an HTML entity.
- Privacy: evidence files are covered by bulk deletion and removed with a deleted user; revocation reason and date declared
  and exported; the issuer is removed from the certificates when the data of that person is erased.

## 1.0.2 (2026-12-18)
- Compatible with Moodle 5.3. Continuous integration now also runs on 5.3 (PostgreSQL 17 and MariaDB).

## 1.0.1 (2026-12-17)
- Tracking page: issue and revoke controls on their own line; label fix.

## 1.0.0 (2026-12-17)
- Stable. Continuous integration passes on Moodle 5.0, 5.1 and 5.2 with PostgreSQL and MariaDB:
  PHPUnit, Moodle code style, PHPDoc, plugin validation and upgrade savepoints.

## 0.3.0 (2026-12-17)
- Customisable certificate: logo, signature image, colour and footer in the site settings; title, text under the name
  and optional competency list per pathway; preview of the layout. An issued certificate keeps its title and text.

## 0.2.0 (2026-12-17)
- Tested on Moodle 5.0 and 5.2 (PostgreSQL): full browser run, install/uninstall/reinstall, French interface.
- Mastered count shown over the number of competencies; person search labelled.
- Release candidate.

## 0.1.2 (2026-12-16)
- Code style fixes, PHPUnit tests (not yet run), beta maturity.

## 0.1.1 (2026-12-16)
- Evidence files can be attached to a rating, served only to assessors and to the person assessed.

## 0.1.0 (2026-12-16)
- First version: pathways, out-of-course assessment on the core competency API, tracking, PDF certificates
  with verification code and public verification page, revocation, CSV export, privacy API.

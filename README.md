# Competency pathways and certificates (local_competencycert)

Assess competencies with or without a course, track each person's progress towards a pathway, and issue numbered,
verifiable PDF certificates.

## Features
- **Pathways**: competencies of a Moodle framework, some of them required, a number to master, a validity in months,
  and an optional cohort.
- **Assessment**: an assessor rates a person on the scale of the framework, with a comment and a file or a link as evidence.
  Ratings are written with the core competency API; no second system is created.
- **Tracking**: one table per pathway, where the levels of a whole group are set directly, with CSV export.
- **Group issue**: one button saves the levels and issues the certificates of everybody who meets the rule for the first time.
- **Renewal**: list of the certificates that have expired or expire within three months, and renewal in one click.
- **Learner view** (optional): learners see their levels, what they still have to master, and the comments of their assessors.
- **Certificates**: PDF with a number, a verification code and a QR code; public verification page; revocation with a reason.
- **Layout**: logo, signature, colour and footer in the site settings; title and text for each pathway; preview.

## Requirements
- Moodle 5.0 to 5.3, with PostgreSQL or MariaDB/MySQL.
- Competencies enabled in *Site administration > Competencies*, and at least one competency framework.
- No other plugin and no external service is needed.

## Installation
1. Go to *Site administration > Plugins > Install plugins* and upload the ZIP file,
   or copy the folder to `local/competencycert` (`public/local/competencycert` from Moodle 5.1).
2. Go to *Site administration > Notifications* to finish the installation.
3. Fill in the organisation, logo and signature in *Site administration > Plugins > Local plugins >
   Competency pathways and certificates*.

## Quick start
1. Select *Certificates* in the main navigation and add a pathway.
2. Choose its competencies and mark the required ones.
3. Open *Tracking* and set the levels in the table. *Comments* opens the page of one person, with comments and evidence.
4. Select *Issue the certificates*. Each person finds the certificate under *My certificates*.

## Permissions
| Capability | Allows | Default |
| --- | --- | --- |
| `local/competencycert:assess` | Rate people and see the tracking tables | Manager |
| `local/competencycert:manage` | Edit pathways, issue and revoke certificates | Manager |

Both are given at system level. Learners see only their own certificates and, when *Show progress to learners* is on, their
own levels, comments and evidence. This setting is on for a new site and off after an upgrade from 1.0.

## Data stored
Pathways, issued certificates (holder, issuer, number, code, dates, revocation, and the names and levels on the day of issue)
and evidence files. The verification page is public: anybody who has the code of a certificate sees the name of its holder,
the pathway, the organisation, the number, the dates and the status. The Privacy API is implemented for export and deletion.

## Known limitations
- One evidence file per competency and per assessment.
- Renewing uses the current levels: assess the person again first if your rules require it.
- A certificate that was revoked is never issued again by the group button, only person by person.
- Logo, signature, colour and footer follow the current settings, also for certificates already issued.
- A certificate is that of your organisation. The plugin gives it no legal or regulatory status.

## Support
Report issues at https://github.com/didierakpa/local_competencycert/issues

## Licence
Copyright 2026 Didier AKPA. GNU GPL v3 or later, see `LICENSE`.

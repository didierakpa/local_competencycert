<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['achieved'] = 'Mastered';
$string['addpathway'] = 'Add a pathway';
$string['alreadyvalid'] = 'This person already holds a valid certificate for this pathway.';
$string['assess'] = 'Assess';
$string['assessed'] = 'Assessment saved ({$a} competencies updated).';
$string['assessperson'] = 'Assess another person';
$string['cannotassess'] = 'This person is not in the cohort of this pathway.';
$string['cannotdelete'] = 'A pathway with issued certificates cannot be deleted.';
$string['certificate'] = 'Certificate';
$string['certificates'] = 'Certificates';
$string['certtext'] = 'Text under the name';
$string['certtext_help'] = 'Optional. Replaces the default sentence and the pathway name. You can use {holder} and {pathway}. Leave empty for the default text.';
$string['certtitle'] = 'Title of the certificate';
$string['code'] = 'Verification code';
$string['cohort'] = 'Cohort';
$string['cohort_help'] = 'Only the members of this cohort can be assessed on the pathway. Leave "Everybody" to assess anyone.';
$string['colour'] = 'Certificate colour';
$string['colour_desc'] = 'Colour of the frame, the title and the pathway name.';
$string['comment'] = 'Comment';
$string['comments'] = 'Comments';
$string['commentvisible'] = 'The person assessed can read this comment.';
$string['competencies'] = 'Competencies';
$string['competencies_help'] = 'Choose the competencies of this pathway. A required competency must be mastered whatever the number of competencies asked.';
$string['competenciesdisabled'] = 'Competencies are disabled on this site. An administrator can enable them in Site administration > Competencies.';
$string['competencycert:assess'] = 'Assess people on pathways';
$string['competencycert:manage'] = 'Manage pathways and certificates';
$string['deletepathway'] = 'Delete this pathway';
$string['description'] = 'Description';
$string['downloadpdf'] = 'Download PDF';
$string['due'] = 'Due';
$string['dueago'] = 'Expired {$a} ago';
$string['duein'] = 'In {$a}';
$string['editpathway'] = 'Edit the pathway';
$string['eligible'] = 'Ready to be certified';
$string['err_negative'] = 'The value cannot be negative.';
$string['evaluatedon'] = 'Rated on';
$string['everybody'] = 'Everybody';
$string['evidence'] = 'Evidence';
$string['evidence_assessed'] = 'Assessed by {$a}.';
$string['evidencefile'] = 'Evidence (file)';
$string['evidenceurl'] = 'Evidence (link)';
$string['expires'] = 'Valid until';
$string['exportcsv'] = 'Export as CSV';
$string['filter'] = 'Filter';
$string['filter_all'] = 'All ({$a})';
$string['filter_expiring'] = 'Expires within 3 months ({$a})';
$string['filter_ready'] = 'Ready to be certified ({$a})';
$string['footer'] = 'Footer text';
$string['footer_desc'] = 'Optional lines printed at the bottom right of the certificates, for example the legal notice or the registration number of the organisation.';
$string['framework'] = 'Competency framework';
$string['holder'] = 'Holder';
$string['inprogress'] = 'In progress';
$string['issue'] = 'Issue the certificate';
$string['issueall'] = 'Issue the certificates';
$string['issued'] = 'Issued on';
$string['issuedby'] = 'Issued by';
$string['issuedcount'] = 'Certificates issued: {$a}.';
$string['issuedok'] = 'Certificate {$a} issued.';
$string['issuefor'] = 'Issue the certificate of {$a}';
$string['issueone'] = 'Issue';
$string['issuer'] = 'Organisation name';
$string['issuer_desc'] = 'Name printed on the certificates. The site name is used when empty.';
$string['learnerview'] = 'Show progress to learners';
$string['learnerview_desc'] = 'Learners see their levels, what they still have to master, and the comments and evidence of their assessors, including those already recorded.';
$string['level'] = 'Level';
$string['level_none'] = 'Not in the pathway';
$string['level_optional'] = 'Counts towards the certificate';
$string['level_required'] = 'Required';
$string['levelfor'] = '{$a->competency}: level of {$a->name}';
$string['levelssaved'] = 'Levels saved: {$a}.';
$string['logo'] = 'Logo';
$string['logo_desc'] = 'Image printed at the top left of the certificates (PNG or JPEG).';
$string['manageframeworks'] = 'Manage competency frameworks';
$string['mincount'] = 'Competencies to master';
$string['mincount_help'] = 'Number of competencies a person must master to earn the certificate. 0 means all of them. Required competencies must always be mastered.';
$string['missing_other'] = 'Other competencies still to master: {$a}.';
$string['missing_required'] = 'Required competencies still to master: {$a}.';
$string['mycertificates'] = 'My certificates';
$string['mypathways'] = 'My pathways';
$string['name'] = 'Name';
$string['nav'] = 'Certificates';
$string['nobodyexpiring'] = 'No certificate expires within 3 months.';
$string['nobodyready'] = 'Nobody is waiting for a certificate.';
$string['nocertificates'] = 'You have no certificate yet.';
$string['noframeworks'] = 'There is no competency framework yet. Create one first.';
$string['nopathways'] = 'There is no pathway yet.';
$string['noteligible'] = 'This person does not meet the rule of the pathway.';
$string['notrated'] = 'Not rated';
$string['notrenewable'] = 'This certificate cannot be renewed yet.';
$string['number'] = 'Number';
$string['pathway'] = 'Pathway';
$string['pathwaydeleted'] = 'Pathway deleted.';
$string['pathways'] = 'Pathways';
$string['pdf_awarded'] = 'is awarded to';
$string['pdf_code'] = 'Verification code: {$a}';
$string['pdf_expires'] = 'Valid until {$a}';
$string['pdf_for'] = 'for having demonstrated the competencies of the pathway';
$string['pdf_issued'] = 'Issued on {$a}';
$string['pdf_nextpage'] = 'The competencies mastered ({$a}) are listed on the next page.';
$string['pdf_number'] = 'Certificate number: {$a}';
$string['pdf_title'] = 'Certificate of competence';
$string['pdf_verify'] = 'Check this certificate at {$a}';
$string['pluginname'] = 'Competency pathways and certificates';
$string['previewcert'] = 'Preview the certificate';
$string['privacy:metadata:cert'] = 'Certificates issued to people who met the rule of a pathway.';
$string['privacy:metadata:cert:code'] = 'The verification code.';
$string['privacy:metadata:cert:issuedby'] = 'The user who issued the certificate.';
$string['privacy:metadata:cert:number'] = 'The certificate number.';
$string['privacy:metadata:cert:pathid'] = 'The pathway.';
$string['privacy:metadata:cert:revoked'] = 'Whether the certificate was revoked.';
$string['privacy:metadata:cert:revokedreason'] = 'The reason given when the certificate was revoked.';
$string['privacy:metadata:cert:snapshot'] = 'The name, the pathway and the levels as they were on the day of issue.';
$string['privacy:metadata:cert:timeexpires'] = 'The date the certificate stops being valid.';
$string['privacy:metadata:cert:timeissued'] = 'The date of issue.';
$string['privacy:metadata:cert:timerevoked'] = 'The date the certificate was revoked.';
$string['privacy:metadata:cert:userid'] = 'The holder of the certificate.';
$string['privacy:metadata:files'] = 'Evidence files attached to ratings.';
$string['progress_summary'] = '{$a->achieved} of {$a->total} competencies mastered';
$string['reassess'] = 'Assess again';
$string['renew'] = 'Renew';
$string['renew_legend'] = 'Includes former participants and expired certificates. Renewing issues a new certificate with the current levels. The previous one stays valid until its own date.';
$string['renewfor'] = 'Renew the certificate of {$a}';
$string['required'] = 'required';
$string['requiredlegend'] = '* required competency. Green levels are mastered.';
$string['revoke'] = 'Revoke';
$string['revokedcert'] = 'This certificate has been revoked.';
$string['revokedok'] = 'Certificate revoked.';
$string['revokedon'] = 'Revoked on';
$string['revokereason'] = 'Reason';
$string['rule'] = 'Rule';
$string['rule_summary'] = '{$a->needed} of {$a->total} competencies to master.';
$string['sampleholder'] = 'Alex Example';
$string['save'] = 'Save';
$string['saved'] = 'Pathway saved.';
$string['showlist'] = 'Print the competencies on the certificate';
$string['signature'] = 'Signature image';
$string['signature_desc'] = 'Image printed above the name of the signatory (PNG or JPEG, ideally on a transparent or white background).';
$string['signer'] = 'Name of the signatory';
$string['signer_desc'] = 'Printed under the signature line of the certificates. Leave empty for no line.';
$string['status'] = 'Status';
$string['status_expired'] = 'Expired';
$string['status_revoked'] = 'Revoked';
$string['status_valid'] = 'Valid';
$string['tracking'] = 'Tracking';
$string['unsaved'] = 'Unsaved changes';
$string['validity'] = 'Validity (months)';
$string['validity_help'] = 'How long a certificate stays valid. 0 means it never expires.';
$string['validity_summary'] = 'Certificates are valid {$a} months.';
$string['verify'] = 'Verify';
$string['verify_expired'] = 'This certificate was genuine but has expired.';
$string['verify_revoked'] = 'This certificate has been revoked and is no longer valid.';
$string['verify_unknown'] = 'No certificate matches this code.';
$string['verify_valid'] = 'This certificate is genuine and valid.';
$string['verifytitle'] = 'Verify a certificate';

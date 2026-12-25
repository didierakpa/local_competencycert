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
 * Certificates: issue, revoke, verify.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert\local;

use moodle_exception;
use moodle_url;
use stdClass;

/**
 * Certificates are issued once a person meets the rule of a pathway. The names and levels are kept as they were that day.
 */
class certificate {
    /** @var string Letters and digits that cannot be mistaken for one another. */
    const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Certificates of a user, latest first.
     *
     * @param int $userid
     * @return stdClass[]
     */
    public static function for_user(int $userid): array {
        global $DB;
        return $DB->get_records('local_competencycert_cert', ['userid' => $userid], 'timeissued DESC, id DESC');
    }

    /**
     * Certificates of a pathway.
     *
     * @param int $pathid
     * @return stdClass[] indexed by id
     */
    public static function for_path(int $pathid): array {
        global $DB;
        return $DB->get_records('local_competencycert_cert', ['pathid' => $pathid], 'timeissued DESC, id DESC');
    }

    /**
     * State of a certificate.
     *
     * @param stdClass $cert
     * @return string valid, expired or revoked
     */
    public static function status(stdClass $cert): string {
        if ($cert->revoked) {
            return 'revoked';
        }
        return $cert->timeexpires && $cert->timeexpires < time() ? 'expired' : 'valid';
    }

    /**
     * The certificate of a person in a pathway that is still valid.
     *
     * @param int $pathid
     * @param int $userid
     * @return stdClass|null
     */
    public static function active(int $pathid, int $userid): ?stdClass {
        foreach (self::for_user($userid) as $cert) {
            if ((int)$cert->pathid === $pathid && self::status($cert) === 'valid') {
                return $cert;
            }
        }
        return null;
    }

    /**
     * The certificate that counts for a person in a pathway: the latest valid one, or else the latest one.
     *
     * @param stdClass[] $certs certificates of one person in one pathway, latest first
     * @return stdClass|null
     */
    public static function current(array $certs): ?stdClass {
        foreach ($certs as $cert) {
            if (self::status($cert) === 'valid') {
                return $cert;
            }
        }
        return reset($certs) ?: null;
    }

    /**
     * The certificate that counts for each holder of a pathway.
     *
     * @param int $pathid
     * @return stdClass[] indexed by user id
     */
    public static function current_for_path(int $pathid): array {
        $byuser = [];
        foreach (self::for_path($pathid) as $cert) {
            $byuser[(int)$cert->userid][] = $cert;
        }
        return array_map([self::class, 'current'], $byuser);
    }

    /**
     * Has the certificate expired, or does it expire within three months?
     *
     * @param stdClass|null $cert
     * @return bool
     */
    public static function expiring(?stdClass $cert): bool {
        return $cert && !$cert->revoked && $cert->timeexpires && $cert->timeexpires < strtotime('+3 months');
    }

    /**
     * Situation of a person in a pathway.
     *
     * @param array $progress row of pathway::progress()
     * @param stdClass|null $current the certificate that counts
     * @return string valid, inprogress, ready (never certified), expired or revoked (both meet the rule again)
     */
    public static function state(array $progress, ?stdClass $current): string {
        if ($current && self::status($current) === 'valid') {
            return 'valid';
        }
        if (!$progress['eligible']) {
            return 'inprogress';
        }
        return $current ? self::status($current) : 'ready';
    }

    /**
     * A new random verification code, like K7QM-3XWD-9PTA.
     *
     * @return string
     */
    private static function new_code(): string {
        global $DB;
        do {
            $letters = '';
            for ($i = 0; $i < 12; $i++) {
                $letters .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = implode('-', str_split($letters, 4));
        } while ($DB->record_exists('local_competencycert_cert', ['code' => $code]));
        return $code;
    }

    /**
     * Clean what somebody typed as a code.
     *
     * @param string $code
     * @return string
     */
    public static function normalise(string $code): string {
        $letters = preg_replace('/[^A-Z0-9]/', '', strtoupper($code));
        return implode('-', str_split($letters, 4));
    }

    /**
     * Find a certificate from its code.
     *
     * @param string $code
     * @return stdClass|null
     */
    public static function by_code(string $code): ?stdClass {
        global $DB;
        return $DB->get_record('local_competencycert_cert', ['code' => self::normalise($code)]) ?: null;
    }

    /**
     * Issue a certificate to somebody who meets the rule of the pathway.
     *
     * @param stdClass $path
     * @param int $userid
     * @param int $issuer
     * @return stdClass the certificate
     * @throws moodle_exception
     */
    public static function issue(stdClass $path, int $userid, int $issuer): stdClass {
        if (self::active((int)$path->id, $userid)) {
            throw new moodle_exception('alreadyvalid', 'local_competencycert');
        }
        return self::create($path, $userid, $issuer);
    }

    /**
     * Issue a new certificate, with the current levels, to a person whose certificate has expired or expires soon.
     * The previous one is not changed: it stays valid until its own date.
     *
     * @param stdClass $path
     * @param int $userid
     * @param int $issuer
     * @return stdClass the new certificate
     * @throws moodle_exception
     */
    public static function renew(stdClass $path, int $userid, int $issuer): stdClass {
        $certs = array_filter(self::for_user($userid), fn($cert) => (int)$cert->pathid === (int)$path->id);
        if (!self::expiring(self::current($certs))) {
            throw new moodle_exception('notrenewable', 'local_competencycert');
        }
        return self::create($path, $userid, $issuer);
    }

    /**
     * Issue a certificate to everybody who meets the rule and never had one. Expired certificates are renewed
     * and revoked ones issued again person by person.
     *
     * @param stdClass $path
     * @param int $issuer
     * @return stdClass[] the certificates
     */
    public static function issue_ready(stdClass $path, int $issuer): array {
        $userids = array_keys(pathway::participants($path));
        $current = self::current_for_path((int)$path->id);
        $out = [];
        foreach (pathway::progress($path, $userids) as $userid => $progress) {
            if (self::state($progress, $current[$userid] ?? null) === 'ready') {
                $out[] = self::create($path, $userid, $issuer);
            }
        }
        return $out;
    }

    /**
     * Create the certificate of a person who meets the rule of the pathway.
     *
     * @param stdClass $path
     * @param int $userid
     * @param int $issuer
     * @return stdClass
     * @throws moodle_exception
     */
    private static function create(stdClass $path, int $userid, int $issuer): stdClass {
        global $DB;
        $progress = pathway::progress($path, [$userid])[$userid];
        if (!$progress['eligible']) {
            throw new moodle_exception('noteligible', 'local_competencycert');
        }
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
        $items = [];
        foreach (pathway::competencies((int)$path->id) as $id => $info) {
            if ($progress['items'][$id]['proficient']) {
                $items[] = ['name' => pathway::plain_label($info['competency']), 'level' => $progress['items'][$id]['level']];
            }
        }
        $now = time();
        $expires = 0;
        if ($path->validity) {
            $expires = (int)(new \DateTimeImmutable('@' . $now))->modify('+' . (int)$path->validity . ' months')->format('U');
        }
        $record = (object)[
            'pathid' => $path->id,
            'userid' => $userid,
            'number' => '',
            'code' => self::new_code(),
            'timeissued' => $now,
            'timeexpires' => $expires,
            'revoked' => 0,
            'timerevoked' => 0,
            'issuedby' => $issuer,
            'snapshot' => json_encode([
                'holder' => fullname($user),
                'pathway' => $path->name,
                'title' => trim((string)$path->certtitle),
                'text' => self::resolve_text((string)$path->certtext, fullname($user), $path->name),
                'showlist' => (int)$path->showlist,
                'items' => $items,
                'issuer' => self::issuer_name(),
                'signer' => trim((string)get_config('local_competencycert', 'signer')),
            ]),
        ];
        $record->id = (int)$DB->insert_record('local_competencycert_cert', $record);
        $record->number = sprintf('CC-%s-%05d', date('Y', $now), $record->id);
        $DB->set_field('local_competencycert_cert', 'number', $record->number, ['id' => $record->id]);
        return $record;
    }

    /**
     * Revoke a certificate.
     *
     * @param int $id
     * @param string $reason
     */
    public static function revoke(int $id, string $reason): void {
        global $DB;
        $DB->update_record('local_competencycert_cert', (object)[
            'id' => $id,
            'revoked' => 1,
            'revokedreason' => \core_text::substr(trim($reason), 0, 255),
            'timerevoked' => time(),
        ]);
    }

    /**
     * Name of the organisation on the certificates, as plain text.
     *
     * @return string
     */
    public static function issuer_name(): string {
        global $SITE;
        $name = trim((string)get_config('local_competencycert', 'issuer'));
        return $name !== '' ? $name : format_string($SITE->fullname, true, ['escape' => false]);
    }

    /**
     * What was kept on the day of issue, as plain text.
     *
     * @param stdClass $cert
     * @return array
     */
    public static function snapshot(stdClass $cert): array {
        $data = json_decode((string)$cert->snapshot, true) ?: [];
        // Up to version 1.0.2 these names were stored with HTML entities.
        $plain = fn($text) => html_entity_decode((string)$text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $data['issuer'] = $plain($data['issuer'] ?? '');
        $data['items'] = array_map(fn($item) => array_map($plain, $item), $data['items'] ?? []);
        return $data;
    }

    /**
     * Address of the public verification page.
     *
     * @param stdClass $cert
     * @return moodle_url
     */
    public static function verify_url(stdClass $cert): moodle_url {
        return new moodle_url('/local/competencycert/verify.php', ['code' => $cert->code]);
    }

    /**
     * Replace the placeholders of a text written by the manager.
     *
     * @param string $text
     * @param string $holder
     * @param string $pathway
     * @return string
     */
    public static function resolve_text(string $text, string $holder, string $pathway): string {
        return trim(strtr($text, ['{holder}' => $holder, '{pathway}' => $pathway]));
    }

    /**
     * An example certificate, to preview the layout of a pathway.
     *
     * @param stdClass $path
     * @return stdClass
     */
    public static function sample(stdClass $path): stdClass {
        $items = [];
        foreach (pathway::competencies((int)$path->id) as $info) {
            $items[] = ['name' => pathway::plain_label($info['competency']), 'level' => ''];
        }
        $holder = get_string('sampleholder', 'local_competencycert');
        return (object)[
            'id' => 0,
            'number' => 'CC-' . date('Y') . '-00000',
            'code' => 'XXXX-XXXX-XXXX',
            'timeissued' => time(),
            'timeexpires' => $path->validity ? time() + (int)$path->validity * 30 * DAYSECS : 0,
            'snapshot' => json_encode([
                'holder' => $holder,
                'pathway' => $path->name,
                'title' => trim((string)$path->certtitle),
                'text' => self::resolve_text((string)$path->certtext, $holder, $path->name),
                'showlist' => (int)$path->showlist,
                'items' => $items,
                'issuer' => self::issuer_name(),
                'signer' => trim((string)get_config('local_competencycert', 'signer')),
            ]),
        ];
    }

    /**
     * An image chosen in the settings, as a string.
     *
     * @param string $area logo or signature
     * @return string|null file content
     */
    private static function setting_image(string $area): ?string {
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            'local_competencycert',
            $area,
            0,
            'sortorder, itemid, filepath, filename',
            false
        );
        $file = reset($files);
        return $file ? $file->get_content() : null;
    }

    /**
     * Draw an image inside a box, keeping its proportions.
     *
     * @param \pdf $pdf
     * @param string|null $data
     * @param float $x
     * @param float $y
     * @param float $w
     * @param float $h
     * @param string $align horizontal alignment: L, C or R
     */
    private static function draw_image(\pdf $pdf, ?string $data, float $x, float $y, float $w, float $h, string $align): void {
        if ($data === null) {
            return;
        }
        try {
            $pdf->Image('@' . $data, $x, $y, $w, $h, '', '', '', false, 300, '', false, false, 0, $align . 'M');
        } catch (\Throwable $e) {
            debugging('Certificate image ignored: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Largest font size at which a text fits in a box. The font of the document is left at that size.
     *
     * @param \pdf $pdf
     * @param string $text
     * @param float $w width of the box
     * @param float $h height of the box
     * @param int $max preferred size
     * @param int $min smallest size
     * @return int|null null when the text does not fit, even at the smallest size
     */
    private static function fit(\pdf $pdf, string $text, float $w, float $h, int $max, int $min): ?int {
        for ($size = $max; $size >= $min; $size--) {
            $pdf->SetFont('freesans', '', $size);
            if ($pdf->getNumLines($text, $w) * $size / 2 <= $h) {
                return $size;
            }
        }
        return null;
    }

    /**
     * Send the certificate as a PDF to the browser.
     *
     * @param stdClass $cert
     */
    public static function send_pdf(stdClass $cert): void {
        self::pdf($cert)->Output($cert->number . '.pdf', 'I');
    }

    /**
     * Build the PDF of a certificate. Competencies that do not fit on the certificate are listed on a second page.
     *
     * @param stdClass $cert
     * @return \pdf
     */
    public static function pdf(stdClass $cert): \pdf {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');
        $data = self::snapshot($cert);
        $fmt = get_string('strftimedatefullshort', 'langconfig');
        $hex = (string)get_config('local_competencycert', 'colour');
        $colour = preg_match('/^#?([0-9a-f]{6})$/i', $hex, $m) ? array_map('hexdec', str_split($m[1], 2)) : [38, 70, 120];

        $pdf = new \pdf('L', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('Moodle');
        $pdf->SetTitle($cert->number);
        $pdf->SetMargins(20, 15, 20);
        $pdf->SetAutoPageBreak(false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $pdf->SetLineStyle(['width' => 0.8, 'color' => $colour]);
        $pdf->Rect(10, 10, 277, 190);
        $pdf->SetLineStyle(['width' => 0.2, 'color' => $colour]);
        $pdf->Rect(13, 13, 271, 184);

        $center = function (string $text, string $style, int $size, int $y, array $color = [30, 30, 30]) use ($pdf) {
            // A long name is printed smaller rather than out of the frame.
            while ($size > 8 && $pdf->GetStringWidth($text, 'freesans', $style, $size) > 250) {
                $size--;
            }
            $pdf->SetFont('freesans', $style, $size);
            $pdf->SetTextColor(...$color);
            $pdf->SetXY(20, $y);
            $pdf->Cell(257, $size / 2, $text, 0, 1, 'C');
        };
        self::draw_image($pdf, self::setting_image('logo'), 20, 16, 50, 20, 'L');
        $center($data['issuer'], '', 14, 24, [90, 90, 90]);
        $title = trim((string)($data['title'] ?? ''));
        $center($title !== '' ? $title : get_string('pdf_title', 'local_competencycert'), 'B', 34, 38, $colour);
        $center(get_string('pdf_awarded', 'local_competencycert'), '', 13, 62, [90, 90, 90]);
        $center($data['holder'] ?? '', 'B', 28, 72);

        $items = ($data['showlist'] ?? 1) ? $data['items'] : [];
        $names = array_map(fn($i) => $i['name'] . ($i['level'] !== '' ? ' — ' . $i['level'] : ''), $items);
        $text = trim((string)($data['text'] ?? ''));
        if ($text !== '') {
            $size = self::fit($pdf, $text, 237, $names ? 23 : 44, 14, 5) ?? 5;
            $pdf->SetTextColor(60, 60, 60);
            $pdf->SetXY(30, 92);
            $pdf->MultiCell(237, $size / 2, $text, 0, 'C', false, 1);
        } else {
            $center(get_string('pdf_for', 'local_competencycert'), '', 13, 92, [90, 90, 90]);
            $center($data['pathway'] ?? '', 'B', 20, 101, $colour);
        }

        $overflow = false;
        if ($names) {
            $list = implode('  ·  ', $names);
            $size = self::fit($pdf, $list, 237, 21, 10, 8);
            $overflow = $size === null;
            if ($overflow) {
                $center(get_string('pdf_nextpage', 'local_competencycert', count($names)), '', 10, 122, [60, 60, 60]);
            } else {
                $pdf->SetTextColor(60, 60, 60);
                $pdf->SetXY(30, 116);
                $pdf->MultiCell(237, $size / 2, $list, 0, 'C', false, 1);
            }
        }

        $dates = get_string('pdf_issued', 'local_competencycert', userdate($cert->timeissued, $fmt));
        if ($cert->timeexpires) {
            $dates .= '  ·  ' . get_string('pdf_expires', 'local_competencycert', userdate($cert->timeexpires, $fmt));
        }
        $center($dates, '', 11, 138, [60, 60, 60]);
        self::draw_image($pdf, self::setting_image('signature'), 195, 142, 75, 17, 'C');
        if (!empty($data['signer'])) {
            $pdf->SetFont('freesans', 'I', 11);
            $pdf->SetTextColor(60, 60, 60);
            $pdf->SetXY(195, 160);
            $pdf->Cell(75, 6, $data['signer'], 'T', 0, 'C');
        }

        $pdf->SetFont('freesans', '', 9);
        $pdf->SetTextColor(90, 90, 90);
        $pdf->SetXY(20, 170);
        $pdf->Cell(110, 5, get_string('pdf_number', 'local_competencycert', $cert->number), 0, 2, 'L');
        $pdf->Cell(110, 5, get_string('pdf_code', 'local_competencycert', $cert->code), 0, 2, 'L');
        $pdf->SetFont('freesans', '', 8);
        $pdf->MultiCell(120, 4, get_string('pdf_verify', 'local_competencycert', self::verify_url($cert)->out(false)), 0, 'L');
        $pdf->write2DBarcode(self::verify_url($cert)->out(false), 'QRCODE,M', 140, 165, 24, 24, ['border' => false], 'N');
        $footer = trim((string)get_config('local_competencycert', 'footer'));
        if ($footer !== '') {
            $size = self::fit($pdf, $footer, 100, 24, 8, 5) ?? 5;
            $pdf->SetXY(175, 170);
            $pdf->MultiCell(100, $size / 2, $footer, 0, 'R');
        }

        if ($overflow) {
            $pdf->SetAutoPageBreak(true, 15);
            $pdf->AddPage();
            $center(get_string('competencies', 'local_competencycert'), 'B', 18, 18, $colour);
            $reference = get_string('pdf_number', 'local_competencycert', $cert->number);
            $center(($data['holder'] ?? '') . '  ·  ' . $reference, '', 11, 28, [90, 90, 90]);
            $pdf->SetFont('freesans', '', 10);
            $pdf->SetTextColor(60, 60, 60);
            $pdf->SetY(40);
            foreach ($names as $name) {
                $pdf->MultiCell(257, 6, $name, 0, 'L', false, 1);
            }
        }
        return $pdf;
    }
}

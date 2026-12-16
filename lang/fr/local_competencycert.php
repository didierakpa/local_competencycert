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
 * French strings.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['achieved'] = 'Acquises';
$string['addpathway'] = 'Ajouter un parcours';
$string['alreadyvalid'] = 'Cette personne a déjà une attestation valide pour ce parcours.';
$string['assess'] = 'Évaluer';
$string['assessed'] = 'Évaluation enregistrée ({$a} compétences mises à jour).';
$string['assessperson'] = 'Évaluer une autre personne';
$string['cannotassess'] = 'Cette personne n\'est pas dans la cohorte de ce parcours.';
$string['cannotdelete'] = 'Un parcours dont des attestations ont été délivrées ne peut pas être supprimé.';
$string['certificates'] = 'Attestations';
$string['code'] = 'Code de vérification';
$string['cohort'] = 'Cohorte';
$string['cohort_help'] = 'Seuls les membres de cette cohorte peuvent être évalués sur le parcours. Laissez « Tout le monde » pour évaluer n\'importe qui.';
$string['comment'] = 'Commentaire';
$string['competencies'] = 'Compétences';
$string['competencies_help'] = 'Choisissez les compétences du parcours. Une compétence obligatoire doit être acquise, quel que soit le nombre de compétences demandé.';
$string['competenciesdisabled'] = 'Les compétences sont désactivées sur ce site. Un administrateur peut les activer dans Administration du site > Compétences.';
$string['deletepathway'] = 'Supprimer ce parcours';
$string['description'] = 'Description';
$string['downloadpdf'] = 'Télécharger le PDF';
$string['editpathway'] = 'Modifier le parcours';
$string['eligible'] = 'Prêt à être certifié';
$string['err_negative'] = 'La valeur ne peut pas être négative.';
$string['evidence_assessed'] = 'Évalué par {$a}.';
$string['evidencefile'] = 'Preuve (fichier)';
$string['evidenceurl'] = 'Preuve (lien)';
$string['everybody'] = 'Tout le monde';
$string['expires'] = 'Valable jusqu\'au';
$string['exportcsv'] = 'Exporter en CSV';
$string['framework'] = 'Référentiel de compétences';
$string['holder'] = 'Titulaire';
$string['inprogress'] = 'En cours';
$string['issue'] = 'Délivrer l\'attestation';
$string['issued'] = 'Délivrée le';
$string['issuedby'] = 'Délivrée par';
$string['issuedok'] = 'Attestation {$a} délivrée.';
$string['issuer'] = 'Nom de l\'organisme';
$string['issuer_desc'] = 'Nom imprimé sur les attestations. Le nom du site est utilisé s\'il est vide.';
$string['level'] = 'Niveau';
$string['level_none'] = 'Hors parcours';
$string['level_optional'] = 'Compte pour l\'attestation';
$string['level_required'] = 'Obligatoire';
$string['manageframeworks'] = 'Gérer les référentiels de compétences';
$string['mincount'] = 'Compétences à acquérir.';
$string['mincount_help'] = 'Nombre de compétences à acquérir pour obtenir l\'attestation. 0 signifie toutes. Les compétences obligatoires doivent toujours être acquises.';
$string['mycertificates'] = 'Mes attestations';
$string['name'] = 'Nom';
$string['nav'] = 'Attestations';
$string['noframeworks'] = 'Il n\'y a pas encore de référentiel de compétences. Créez-en un d\'abord.';
$string['nocertificates'] = 'Vous n\'avez pas encore d\'attestation.';
$string['noteligible'] = 'Cette personne ne remplit pas la règle du parcours.';
$string['nopathways'] = 'Il n\'y a pas encore de parcours.';
$string['notrated'] = 'Non évaluée';
$string['number'] = 'Numéro';
$string['pathway'] = 'Parcours';
$string['pathwaydeleted'] = 'Parcours supprimé.';
$string['pathways'] = 'Parcours';
$string['pdf_awarded'] = 'est décernée à';
$string['pdf_code'] = 'Code de vérification : {$a}';
$string['pdf_expires'] = 'Valable jusqu\'au {$a}';
$string['pdf_for'] = 'pour avoir démontré les compétences du parcours';
$string['pdf_issued'] = 'Délivrée le {$a}';
$string['pdf_number'] = 'Attestation n° {$a}';
$string['pdf_title'] = 'Attestation de compétences';
$string['pdf_verify'] = 'Vérifier cette attestation sur {$a}';
$string['pluginname'] = 'Parcours de compétences et attestations';
$string['privacy:metadata:cert'] = 'Attestations délivrées aux personnes qui remplissent la règle d\'un parcours.';
$string['privacy:metadata:cert:code'] = 'Le code de vérification.';
$string['privacy:metadata:cert:issuedby'] = 'L\'utilisateur qui a délivré l\'attestation.';
$string['privacy:metadata:cert:number'] = 'Le numéro de l\'attestation.';
$string['privacy:metadata:cert:pathid'] = 'Le parcours.';
$string['privacy:metadata:cert:revoked'] = 'Indique si l\'attestation a été révoquée.';
$string['privacy:metadata:cert:snapshot'] = 'Le nom, le parcours et les niveaux au jour de la délivrance.';
$string['privacy:metadata:cert:timeexpires'] = 'La date de fin de validité.';
$string['privacy:metadata:cert:timeissued'] = 'La date de délivrance.';
$string['privacy:metadata:cert:userid'] = 'Le titulaire de l\'attestation.';
$string['privacy:metadata:files'] = 'Fichiers de preuve joints aux évaluations.';
$string['required'] = 'obligatoire';
$string['requiredlegend'] = '* compétence obligatoire. Les niveaux en vert sont acquis.';
$string['revoke'] = 'Révoquer';
$string['revokedcert'] = 'Cette attestation a été révoquée.';
$string['revokedok'] = 'Attestation révoquée.';
$string['revokedon'] = 'Révoquée le';
$string['revokereason'] = 'Motif';
$string['rule'] = 'Règle';
$string['rule_summary'] = '{$a->needed} compétences sur {$a->total} à acquérir.';
$string['save'] = 'Enregistrer';
$string['saved'] = 'Parcours enregistré.';
$string['signer'] = 'Nom du signataire';
$string['signer_desc'] = 'Imprimé sous la ligne de signature des attestations. Laissez vide pour ne pas avoir de ligne.';
$string['status'] = 'Statut';
$string['status_expired'] = 'Expirée';
$string['status_revoked'] = 'Révoquée';
$string['status_valid'] = 'Valide';
$string['tracking'] = 'Suivi';
$string['validity'] = 'Validité (mois)';
$string['validity_help'] = 'Durée de validité d\'une attestation. 0 signifie qu\'elle n\'expire jamais.';
$string['validity_summary'] = 'Les attestations sont valables {$a} mois.';
$string['verify'] = 'Vérifier';
$string['verify_expired'] = 'Cette attestation est authentique mais elle a expiré.';
$string['verify_revoked'] = 'Cette attestation a été révoquée et n\'est plus valide.';
$string['verify_unknown'] = 'Aucune attestation ne correspond à ce code.';
$string['verify_valid'] = 'Cette attestation est authentique et valide.';
$string['verifytitle'] = 'Vérifier une attestation';
$string['competencycert:assess'] = 'Évaluer les personnes sur les parcours';
$string['competencycert:manage'] = 'Gérer les parcours et les attestations';

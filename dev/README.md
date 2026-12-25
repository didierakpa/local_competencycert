# Notes de développement

Ce dossier n'est pas inclus dans les paquets publiés.

## Règles
- Le plugin réutilise les compétences du noyau Moodle (référentiels, échelles, preuves) ; il ne crée pas de second système.
- Simplifier : le moins d'étapes et de clics possible, pas de circuit d'approbation. Pas d'emoji dans l'interface.
- Une attestation est celle de l'organisme qui utilise le plugin ; ne jamais suggérer une valeur légale (RNCP, Qualiopi, etc.).
- Écarté de la version 1 : évaluateur externe par lien, double validation, notifications, signature électronique.
- Commits au nom de Didier AKPA, sans ligne de coauteur ni mention d'outil.
- Toute nouvelle chaîne va dans `lang/en` et `lang/fr`. Base de données : `install.xml`, `upgrade.php` et numéro de version.
- Après chaque push, vérifier que l'intégration continue est verte.

## Pièges
- `pathway::label()` : texte pour le HTML. `pathway::plain_label()` : texte brut (PDF, CSV, `snapshot`).
- Définir `$PAGE->context` avant tout `format_string`, sinon un message de débogage casse le PDF.
- Logo, signature, couleur et pied de page suivent les réglages actuels ; seuls titre, texte et compétences sont figés à la délivrance.
- Moodle 5.3 exige PostgreSQL 17.
- `amd/build` se génère avec les outils de Moodle : plugin installé, `npm ci`, puis `npx grunt amd` depuis son dossier.
- La délivrance groupée écarte les attestations expirées ou révoquées : elles se traitent personne par personne.

## Tests dans le navigateur
`CFGROOT` : racine du Moodle de test. `BASE` : son adresse. Le plugin doit y être installé.
1. `php dev/seed_base.php`, puis écrire dans `/tmp/cc_users.txt` les identifiants de `s0,s1,s2,s3`, séparés par des virgules.
2. `node dev/cc.js s2`, `node dev/cc2.js` (`UID_T` : identifiant de `s3`), `node dev/cc3.js`.
3. `php dev/harness.php` rejoue les scénarios PHPUnit.
4. `php dev/seed_screenshots.php`, puis `node dev/cc4.js` : suivi par groupe, échéances, vue de l'apprenant.
5. Captures : `php dev/seed_screenshots.php`, puis `node dev/shots.js`.

## Paquets
Dossier racine `competencycert/`, sans `.git`, `.github`, `.gitignore` ni `dev`.
Le paquet du Marketplace exclut aussi `lang/fr` : le français se propose sur lang.moodle.org après l'approbation.

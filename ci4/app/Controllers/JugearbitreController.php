<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * NIJAC – Gestion des Juges-Arbitres (EN11), portage CI4 de Nominateur/jugearbitre.php.
 *
 * Accessible à tout utilisateur authentifié (filtre "auth", pas "adminauth") :
 * un Nominateur consulte/modifie la grille et importe des comptes EBP ; import
 * Excel FFTT et import/scan API FFTT par département sont restreints à
 * l'admin — vérifié individuellement dans
 * chaque méthode, comme le fait jugearbitre.php
 * (`in_array($action, $actionsAdmin) && !$isAdmin`).
 *
 * Pas de Model : upsert en masse, appels API FFTT avec retry — trop éloignés
 * du Query Builder simple. Réutilise getPDO() directement, comme le fichier legacy.
 */
class JugearbitreController extends BaseController
{
    public function __construct()
    {
        require_once __DIR__ . '/../../../config/db.php';
        require_once __DIR__ . '/../../../config/app_config.php';
        require_once __DIR__ . '/../../../config/helpers.php';
        require_once __DIR__ . '/../../../vendor/autoload.php';
    }

    private function isAdmin(): bool
    {
        return !empty($_SESSION['utilisateur']['is_admin']);
    }

    /** Codes département FFTT (xml_club_dep2) pour la Corse, distincts des codes INSEE 2A/2B utilisés partout ailleurs dans l'appli. */
    private const DEPT_FFTT_CORSE = ['2A' => '98', '2B' => '99'];

    /**
     * Qualifications JA lues dans le champ grade FFTT (xml_licence_b `ja`, à
     * défaut `arb`) → ['JA1' => 0|1, ..., 'JAI' => 0|1]. Mappage tolérant
     * (casse, espaces/tirets, libellés longs) faute de doc FFTT listant les
     * valeurs exactes ; plusieurs codes peuvent coexister (ex. « JAN JA3 »).
     * Pas de cumul implicite : JA3 seul ne met pas JA1/JA2 à 1.
     */
    private function niveauxJaFftt(string $brut): array
    {
        $s       = mb_strtoupper($brut, 'UTF-8');
        $motifs  = [
            // Libellés longs : « JUGE » exigé pour ne pas confondre avec un
            // grade d'arbitre (« Arbitre National » du repli `arb`).
            'JA1' => '/\bJA\s*-?\s*1\b|\bJUGE.*\b1\s*(ER|ÈRE|ERE)?\s+DEGR/u',
            'JA2' => '/\bJA\s*-?\s*2\b|\bJUGE.*\b2\s*(E|È|EME|ÈME)?\s+DEGR/u',
            'JA3' => '/\bJA\s*-?\s*3\b|\bJUGE.*\b3\s*(E|È|EME|ÈME)?\s+DEGR/u',
            'JAN' => '/\bJA\s*-?\s*N\b|\bJUGE.*\bNATIONAL/u',
            'JAI' => '/\bJA\s*-?\s*I\b|\bJUGE.*\bINTERNATIONAL/u',
        ];
        $niveaux = [];
        foreach ($motifs as $col => $re) {
            $niveaux[$col] = preg_match($re, $s) ? 1 : 0;
        }

        return $niveaux;
    }

    /** Libellé « JA2 JAN » des qualifications à 1 (rapport d'import). */
    private function libelleNiveaux(array $niveaux): string
    {
        return implode(' ', array_keys(array_filter($niveaux)));
    }

    /** Rang du grade : J3=3, J2=2, JA1=1 — plus c'est haut, plus c'est prioritaire */
    private function gradeRank(string $grade): int
    {
        if (preg_match('/3/', $grade)) {
            return 3;
        }
        if (preg_match('/2/', $grade)) {
            return 2;
        }

        return 1;
    }

    /** Déduplique un tableau de JA (clé Nom+Prénom) en gardant le grade le plus haut */
    private function deduplicateJA(array $rows, string $nomKey, string $prenomKey, string $gradeKey): array
    {
        $byPerson = [];
        foreach ($rows as $r) {
            $key = mb_strtoupper($r[$nomKey] . '|' . $r[$prenomKey]);
            if (!isset($byPerson[$key]) || $this->gradeRank((string) $r[$gradeKey]) > $this->gradeRank((string) $byPerson[$key][$gradeKey])) {
                $byPerson[$key] = $r;
            }
        }

        return array_values($byPerson);
    }

    private function formaterTelephone(?string $tel): ?string
    {
        if ($tel === null || $tel === '') {
            return null;
        }
        $t = preg_replace('/\D/', '', $tel);
        if (strlen($t) === 10) {
            return implode('.', str_split($t, 2));
        }

        return $tel;
    }

    /** Code → Libelle des grades ; vide si JugeArbitre n'existe pas encore (EA98 pas chargé). */
    private function gradesLibelles(): array
    {
        try {
            return getPDO()->query('SELECT Code, Libelle FROM JugeArbitre')->fetchAll(\PDO::FETCH_KEY_PAIR);
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function index()
    {
        $moi = $_SESSION['utilisateur'] ?? [];

        $data = [
            'nomComplet'      => trim(($moi['nom'] ?? '') . ' ' . ($moi['prenom'] ?? '')),
            'departement'     => $moi['id_departement'] ?? '',
            'changeLogin'     => !empty($moi['change_login']),
            'isAdmin'         => $this->isAdmin(),
            'deptUser'        => $moi['id_departement'] ?? '',
            'deptActifs'      => getDeptActifs(),
            'deptTous'        => getTousDepartements(),   // combo « Exerce dans » de la modale de création
            'deptLimitrophes' => getDepartementsLimitrophes(),
            // Infobulles des 5 grades (colonnes + cases de la modale) : Code → Libelle
            'gradesLibelles'  => $this->gradesLibelles(),
        ];

        // Pour chaque département actif : ses voisins de la région (codes) — sert
        // à ne proposer, dans la modale JA, que les départements voisins du
        // « Exerce dans » saisi pour la préférence « arbitre départements voisins ».
        $data['voisinsParDept'] = [];
        foreach ($data['deptActifs'] as $d) {
            $code = (string) $d['CodeDept'];
            $data['voisinsParDept'][$code] = array_column(getLimitrophesRegion($code), 'CodeDept');
        }

        return view('jugearbitre_index', $data);
    }

    public function liste(): ResponseInterface
    {
        $pdo = getPDO();

        $dept = $this->request->getGet('dept');
        $dept = ($dept !== null && $dept !== '') ? $dept : null;

        $deptPad   = $dept !== null ? str_pad((string) $dept, 2, '0', STR_PAD_LEFT) : null;
        $whereDept = $dept !== null ? 'WHERE j.CodeDept = ?' : '';

        $stmt = $pdo->prepare(
            'SELECT j.Id_JA, j.Nom, j.Prenom, j.Email, j.Telephone,
                     ' . sqlGradesJa('j') . ' AS Grade, j.JA1, j.JA2, j.JA3, j.JAN, j.JAI, j.Id_Club, j.Id_LaPoste,
                    j.Defiscalisation, j.Nationale, j.NumCompteEBP,
                    j.DateValidationFFTT, j.TypeLicence,
                    j.ArbitreAutresDepts, j.DeptsArbitrage,
                    j.Cp, j.Ville, j.CodeDept,
                    cl.Nom AS NomClub,
                    COALESCE(j.Cp,    lp.CodePostal) AS CodePostalJA,
                    COALESCE(j.Ville, lp.Nom)        AS VilleJA,
                    (SELECT COUNT(*) FROM disponible d WHERE d.Id_JA = j.Id_JA) AS NbDispo
             FROM ja j
             LEFT JOIN Club cl    ON cl.Id_Club    = j.Id_Club
             LEFT JOIN laposte lp ON lp.Id_LaPoste = j.Id_LaPoste
             ' . $whereDept . '
             ORDER BY j.Nom, j.Prenom'
        );
        $stmt->execute($dept !== null ? [$deptPad] : []);
        $rows = $stmt->fetchAll();
        $rows = $this->deduplicateJA($rows, 'Nom', 'Prenom', 'Grade');

        $rows = array_map(static fn ($r) => [
            'Id_JA'                  => $r['Id_JA'],
            'Nom'                    => $r['Nom'],
            'Prenom'                 => $r['Prenom'],
            'Email'                  => $r['Email'],
            'Telephone'              => $r['Telephone'],
            'JA1'                    => $r['JA1'],
            'JA2'                    => $r['JA2'],
            'JA3'                    => $r['JA3'],
            'JAN'                    => $r['JAN'],
            'JAI'                    => $r['JAI'],
            'Id_Club'                => $r['Id_Club'],
            'Id_LaPoste'             => $r['Id_LaPoste'],
            'CodeDept'               => $r['CodeDept'],
            'NumCompteEBP'           => $r['NumCompteEBP'],
            'Defiscalisation'        => $r['Defiscalisation'],
            'Nationale'              => $r['Nationale'],
            'ArbitreAutresDepts'     => $r['ArbitreAutresDepts'],
            'DeptsArbitrage'         => $r['DeptsArbitrage'],
            'NbDispo'                => $r['NbDispo'],
            'NomClub'                => $r['NomClub'],
            'CP'                     => $r['CodePostalJA'],
            'Ville'                  => $r['VilleJA'],
            'DateValidationFFTT'     => $r['DateValidationFFTT'],
            'TypeLicence'            => $r['TypeLicence'],
        ], $rows);

        return $this->response->setJSON(['ok' => true, 'data' => $rows]);
    }

    public function clubsParDept(): ResponseInterface
    {
        $pdo  = getPDO();

        $dept = trim((string) ($this->request->getGet('dept') ?? ''));
        if ($dept === '') {
            $stmt = $pdo->query('SELECT Id_Club, Nom FROM Club ORDER BY Nom');
        } else {
            $deptPad = str_pad($dept, 2, '0', STR_PAD_LEFT);
            $stmt    = $pdo->prepare(
                'SELECT cl.Id_Club, cl.Nom
                 FROM Club cl
                 ' . sqlJoinSallePrincipale('cl.Id_Club', 's', 'JOIN') . '
                 JOIN laposte lp ON lp.Id_LaPoste = s.Id_Laposte
                 WHERE LEFT(lp.CodePostal, 2) = ?
                 ORDER BY cl.Nom'
            );
            $stmt->execute([$deptPad]);
        }

        return $this->response->setJSON(['ok' => true, 'clubs' => $stmt->fetchAll()]);
    }

    /**
     * Résout le département (2 chiffres) d'un JA — $deptManuel (combo de la
     * modale Créer/Modifier JA) est prioritaire s'il est fourni, sinon même
     * priorité que whereDept dans liste() : Id_Club (positions 3-4), sinon Cp,
     * sinon code postal de Id_LaPoste.
     */
    private function resolveCodeDept(\PDO $pdo, ?string $idClub, string $cp, ?int $idLap, ?string $deptManuel = null): ?string
    {
        if ($deptManuel !== null && $deptManuel !== '') {
            return $deptManuel;
        }
        if ($idClub !== null && $idClub !== '') {
            return substr($idClub, 2, 2);
        }
        if ($cp !== '') {
            return substr($cp, 0, 2);
        }
        if ($idLap !== null) {
            $stmt = $pdo->prepare('SELECT CodePostal FROM laposte WHERE Id_LaPoste = ? LIMIT 1');
            $stmt->execute([$idLap]);
            $cpLap = (string) $stmt->fetchColumn();
            if ($cpLap !== '') {
                return substr($cpLap, 0, 2);
            }
        }

        return null;
    }

    public function majBdd(): ResponseInterface
    {

        $pdo = getPDO();

        $lignes = json_decode($this->request->getPost('lignes') ?? '[]', true);
        if (!is_array($lignes)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Données invalides.']);
        }

        $inserts       = 0;
        $updates       = 0;
        $erreurs       = [];
        $avertissements = [];

        // Id_Club a une contrainte FK vers Club : un code présent dans l'Excel FFTT
        // mais pas encore synchronisé dans la table Club (nouveau club, renommage,
        // fusion...) ferait échouer l'INSERT/UPDATE en bloc. On le détecte en amont
        // et on enregistre quand même le JA sans club (à corriger manuellement),
        // plutôt que de perdre toute la ligne pour une seule référence orpheline.
        $clubsValides = array_flip(array_column($pdo->query('SELECT Id_Club FROM Club')->fetchAll(), 'Id_Club'));

        // JA1/JA2/JA3/JAN/JAI : en INSERT, valeur fournie ou 0 ; en UPDATE,
        // réécrits seulement si la ligne porte la clé (ja1/ja2/ja3/jan/jai).
        // La modale Créer/Modifier JA envoie toujours ses 5 cases (toutes
        // écrites) ; l'import CSV FFTT (importerExcel) n'envoie que la clé du
        // grade de chaque ligne (« Grade Arb/Ja », 1 si « Inactivité » = Actif,
        // 0 sinon) — les autres grades du JA ne sont pas écrasés. L'import API par département
        // (importFfttClub()/importFfttSelected()) gère les 5 colonnes sans passer
        // par majBdd() : il les remet toutes à 0 pour le département
        // (reinitialiserActifDept()) puis écrit pour chaque JA importé les
        // qualifications lues dans l'API (upsertJaFftt()). En UPDATE,
        // DateValidationFFTT / Defiscalisation / Nationale / NumCompteEBP ne sont réécrits que si la ligne fournit
        // explicitement la clé (cf. SET construit ligne par ligne plus bas) :
        // seul l'import CSV FFTT porte date_validation_fftt, seule la modale
        // Créer/Modifier JA porte les trois autres — les imports ne doivent pas
        // écraser une valeur saisie ou synchronisée ailleurs. En INSERT, Nationale
        // absente (imports) prend le défaut de la table (1, cf. initTableConfiguration()).
        $stmtCheck  = $pdo->prepare('SELECT COUNT(*) FROM ja WHERE Id_JA = ?');
        $stmtInsert = $pdo->prepare(
            'INSERT INTO ja (Id_JA, Nom, Prenom, Email, Telephone, JA1, JA2, JA3, JAN, JAI,
                             Id_Club, Id_LaPoste, Defiscalisation, Nationale, NumCompteEBP,
                             Cp, Ville, DateValidationFFTT, CodeDept, TypeLicence)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, COALESCE(?, DEFAULT(Nationale)), ?, ?, ?, ?, ?, ?)'
        );
        $stmtInsertAuto = $pdo->prepare(
            'INSERT INTO ja (Nom, Prenom, Email, Telephone, JA1, JA2, JA3, JAN, JAI,
                             Id_Club, Id_LaPoste, Defiscalisation, Nationale, NumCompteEBP,
                             Cp, Ville, DateValidationFFTT, CodeDept, TypeLicence)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, COALESCE(?, DEFAULT(Nationale)), ?, ?, ?, ?, ?, ?)'
        );

        foreach ($lignes as $l) {
            $id        = (int) ($l['id'] ?? 0);
            $nom       = trim($l['nom'] ?? '');
            $prenom    = trim($l['prenom'] ?? '');
            $email     = ($l['email'] ?? '') !== '' ? $l['email'] : null;
            $tel       = $this->formaterTelephone(($l['telephone'] ?? '') !== '' ? $l['telephone'] : null);
            $autres    = []; // JA1/JA2/JA3/JAN/JAI → 0|1, null = clé absente
            foreach (['JA1' => 'ja1', 'JA2' => 'ja2', 'JA3' => 'ja3', 'JAN' => 'jan', 'JAI' => 'jai'] as $colJa => $cle) {
                $autres[$colJa] = array_key_exists($cle, $l) ? (!empty($l[$cle]) ? 1 : 0) : null;
            }
            $autresIns = array_map(static fn ($v) => $v ?? 0, array_values($autres));
            $defisc   = !empty($l['defiscalisation']) ? 1 : 0;
            // null = clé absente (imports) → INSERT prend le défaut de la table (1), UPDATE n'y touche pas
            $nationale = array_key_exists('nationale', $l) ? (!empty($l['nationale']) ? 1 : 0) : null;
            $idClub    = ($l['id_club'] ?? '') !== '' ? trim($l['id_club']) : null;
            $idLap     = ($l['id_laposte'] ?? '') !== '' ? (int) $l['id_laposte'] : null;
            $deptManuel = ($l['dept'] ?? '') !== '' ? trim((string) $l['dept']) : null;
            $cpteEbp   = ($l['num_compte_ebp'] ?? '') !== '' ? trim($l['num_compte_ebp']) : null;
            // null = clé absente ou vide (import CSV 102 seul) → UPDATE n'y touche pas
            $typeLicence = ($l['type_licence'] ?? '') !== ''
                ? mb_strtoupper(mb_substr(trim((string) $l['type_licence']), 0, 1, 'UTF-8'), 'UTF-8')
                : null;
            // Cp/Ville sont NOT NULL en base : chaîne vide plutôt que null si inconnu
            $cp    = trim((string) ($l['cp'] ?? ''));
            $ville = trim((string) ($l['ville'] ?? ''));

            // Format jj/mm/aaaa attendu (celui du CSV FFTT/API) — toute autre valeur
            // est ignorée plutôt que stockée telle quelle.
            $dateFournie  = array_key_exists('date_validation_fftt', $l);
            $dateValidRaw = trim((string) ($l['date_validation_fftt'] ?? ''));
            $dateValidStr = preg_match('#^\d{1,2}/\d{2}/\d{4}$#', $dateValidRaw) ? $dateValidRaw : '';
            $dateValid    = $dateValidStr ?: null;

            if ($nom === '') {
                continue;
            }

            if ($idClub !== null && !isset($clubsValides[$idClub])) {
                $avertissements[] = "$nom $prenom : club « $idClub » inconnu (pas encore synchronisé) — enregistré sans club.";
                $idClub = null;
            }

            $codeDept = $this->resolveCodeDept($pdo, $idClub, $cp, $idLap, $deptManuel);

            try {
                if ($id > 0) {
                    $stmtCheck->execute([$id]);
                    if ((int) $stmtCheck->fetchColumn() > 0) {
                        // SET construit ligne par ligne : DateValidationFFTT /
                        // Defiscalisation / Nationale / NumCompteEBP ne sont écrits que
                        // si la ligne les fournit explicitement (modale Créer/Modifier
                        // JA). Les imports FFTT — API (importFfttClub/importFfttSelected)
                        // et CSV 102_*.csv (importerExcel) — ne les envoient pas : la
                        // valeur en base ne doit alors pas être écrasée.
                        $setOpt    = '';
                        $paramsOpt = [];
                        if ($dateFournie) {
                            $setOpt .= 'DateValidationFFTT=?, ';
                            $paramsOpt[] = $dateValid;
                        }
                        if (array_key_exists('defiscalisation', $l)) {
                            $setOpt .= 'Defiscalisation=?, ';
                            $paramsOpt[] = $defisc;
                        }
                        if (array_key_exists('nationale', $l)) {
                            $setOpt .= 'Nationale=?, ';
                            $paramsOpt[] = $nationale;
                        }
                        if (array_key_exists('num_compte_ebp', $l)) {
                            $setOpt .= 'NumCompteEBP=?, ';
                            $paramsOpt[] = $cpteEbp;
                        }
                        if ($typeLicence !== null) {
                            $setOpt .= 'TypeLicence=?, ';
                            $paramsOpt[] = $typeLicence;
                        }
                        foreach ($autres as $colJa => $v) {
                            if ($v !== null) {
                                $setOpt .= "$colJa=?, ";
                                $paramsOpt[] = $v;
                            }
                        }
                        $sql = "UPDATE ja SET {$setOpt}Nom=?, Prenom=?, Email=?, Telephone=?,
                                       Id_Club=?, Id_LaPoste=?,
                                       Cp=?, Ville=?, CodeDept=?
                                WHERE Id_JA=?";
                        $pdo->prepare($sql)->execute(array_merge(
                            $paramsOpt,
                            [$nom, $prenom, $email, $tel, $idClub, $idLap, $cp, $ville, $codeDept, $id]
                        ));
                        $updates++;
                    } else {
                        $stmtInsert->execute([$id, $nom, $prenom, $email, $tel, ...$autresIns, $idClub, $idLap, $defisc, $nationale, $cpteEbp, $cp, $ville, $dateValid, $codeDept, $typeLicence]);
                        $inserts++;
                    }
                } else {
                    $stmtInsertAuto->execute([$nom, $prenom, $email, $tel, ...$autresIns, $idClub, $idLap, $defisc, $nationale, $cpteEbp, $cp, $ville, $dateValid, $codeDept, $typeLicence]);
                    $inserts++;
                }
            } catch (\PDOException $ex) {
                $erreurs[] = "$nom $prenom : " . $ex->getMessage();
            }
        }

        $msg = "Mise à jour terminée : $inserts insérés, $updates mis à jour.";
        if ($avertissements) {
            $msg .= ' Avertissements : ' . implode(' | ', $avertissements);
        }
        if ($erreurs) {
            $msg .= ' Erreurs : ' . implode(' | ', $erreurs);
        }

        return $this->response->setJSON(['ok' => empty($erreurs), 'msg' => $msg]);
    }

    public function getClubsDept(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON(['ok' => false, 'err' => 'Accès refusé']);
        }

        $dep = trim($this->request->getPost('dep') ?? '');
        if ($dep === '') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Département manquant.']);
        }

        $depFftt = self::DEPT_FFTT_CORSE[strtoupper($dep)] ?? $dep;
        $clubs   = getFfttRawClient()->listClubsByDepartement($depFftt);

        return $this->response->setJSON(['ok' => true, 'clubs' => array_map(static fn ($c) => [
            'numero' => $c['numero'],
            'nom'    => $c['nom'],
        ], $clubs)]);
    }

    /**
     * Réinitialise JA1=JA2=JA3=JAN=JAI=0 pour tous les JA du département AVANT
     * de lancer l'import/scan FFTT (voir importFfttClub()/importFfttSelected())
     * — chaque JA ensuite importé reçoit les qualifications lues dans l'API
     * (upsertJaFftt()), les JA non retrouvés n'ont plus aucune qualification.
     * Département résolu comme dans liste() : Id_Club (positions 3-4) ou, à défaut, code postal du JA
     * — CodeDept n'est renseigné nulle part.
     */
    public function reinitialiserActifDept(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON(['ok' => false, 'err' => 'Accès refusé']);
        }

        $dep = trim($this->request->getPost('dep') ?? '');
        if ($dep === '') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Département manquant.']);
        }

        $pdo    = getPDO();
        $depPad = str_pad($dep, 2, '0', STR_PAD_LEFT);
        $stmt   = $pdo->prepare(
            'UPDATE ja j SET j.JA1 = 0, j.JA2 = 0, j.JA3 = 0, j.JAN = 0, j.JAI = 0
             WHERE (
                 SUBSTRING(j.Id_Club, 3, 2) = ?
                 OR ((j.Id_Club IS NULL OR j.Id_Club = \'\') AND LEFT((SELECT lp2.CodePostal FROM laposte lp2 WHERE lp2.Id_LaPoste = j.Id_LaPoste LIMIT 1), 2) = ?)
             )'
        );
        $stmt->execute([$depPad, $depPad]);

        return $this->response->setJSON(['ok' => true, 'maj' => $stmt->rowCount()]);
    }

    /**
     * Détail d'une licence via xml_licence_b (appel direct request(), pas
     * retrieveJoueurDetails() : accède au tableau brut, qui expose email/Cp/Ville
     * — ces champs pré-remplissent l'adresse d'un nouveau JA quand l'API FFTT les
     * fournit ; en pratique souvent absents de la réponse, quels que soient les
     * identifiants applicatifs utilisés). Un seul nouvel essai après 600 ms.
     *
     * Retourne null si la licence est introuvable ou si son grade (`ja`, à défaut
     * `arb`) n'indique aucune qualification JA reconnue par niveauxJaFftt()
     * (les AR sont exclus) ; lève l'exception de l'API au 2e échec.
     */
    private function lireJaFftt(\PDO $pdo, $apiRaw, string $numClub, string $licence): ?array
    {
        $lb = null;
        for ($tentative = 0; $tentative < 2; $tentative++) {
            try {
                $lb = $apiRaw->request('xml_licence_b', ['licence' => $licence, 'club' => $numClub])['licence'] ?? null;
                break;
            } catch (\Throwable $e) {
                if ($tentative === 0) {
                    usleep(600_000);
                } else {
                    throw $e;
                }
            }
        }
        if (!$lb) {
            return null;
        }

        $grade = ffttStr($lb['ja'] ?? '') ?: ffttStr($lb['arb'] ?? '');
        $niveaux = $this->niveauxJaFftt($grade);
        if (!array_filter($niveaux)) {
            return null;
        }

        // Résolution CP / Ville / Id_LaPoste depuis les données FFTT
        $cp        = ffttStr($lb['cp'] ?? '');
        $ville     = normaliserVille(ffttStr($lb['ville'] ?? ''));
        $idLaPoste = null;
        if ($cp !== '') {
            $stmtLap = $pdo->prepare('SELECT Id_LaPoste, Nom FROM laposte WHERE CodePostal = ? LIMIT 1');
            $stmtLap->execute([$cp]);
            $lap = $stmtLap->fetch();
            if ($lap) {
                $idLaPoste = $lap['Id_LaPoste'];
                $ville     = $ville !== '' ? $ville : normaliserVille((string) ($lap['Nom'] ?? ''));
            }
        }

        return [
            'licence'    => $licence,
            'nom'        => mb_strtoupper(ffttStr($lb['nom'] ?? ''), 'UTF-8'),
            'prenom'     => ffttStr($lb['prenom'] ?? ''),
            'email'      => ffttStr($lb['email'] ?? ''),
            'grade'      => strtoupper($grade),
            'niveaux'    => $this->libelleNiveaux($niveaux),
            'id_club'    => ffttStr($lb['numclub'] ?? '') ?: $numClub,
            'date_valid' => ffttStr($lb['validation'] ?? '') ?: null,
            'id_laposte' => $idLaPoste,
            'cp'         => $cp,
            'ville'      => $ville,
            // Champ `type` de xml_licence_b tel quel (1re lettre) ; vide = null,
            // upsertJaFftt() ne touche alors pas à la valeur en base.
            'type_licence' => strtoupper(substr(ffttStr($lb['type'] ?? ''), 0, 1)) ?: null,
        ];
    }

    /**
     * Insère ou met à jour un JA issu de l'API FFTT ($d : voir lireJaFftt()).
     * Retourne true si le JA vient d'être créé.
     *
     * Tout JA retrouvé par l'API (existant ou nouveau) reçoit JA1/JA2/JA3/JAN/JAI
     * selon son grade FFTT (niveauxJaFftt() sur $d['grade'], recalculé ici
     * plutôt que repris du client pour importFfttSelected()) : 1 si l'API indique
     * la qualification, 0 sinon — aucun JA1=1 par défaut. reinitialiserActifDept()
     * (appelée par le JS avant la boucle clubs) a déjà tout mis à 0 pour le
     * département, les JA non retrouvés restent sans qualification.
     */
    private function upsertJaFftt(\PDO $pdo, array $d): bool
    {
        $niveaux = array_values($this->niveauxJaFftt($d['grade']));
        $exists  = $pdo->prepare('SELECT 1 FROM ja WHERE Id_JA = ?');
        $exists->execute([$d['licence']]);

        if ($exists->fetchColumn()) {
            $pdo->prepare(
                'UPDATE ja SET JA1=?, JA2=?, JA3=?, JAN=?, JAI=?, DateValidationFFTT=?,
                 TypeLicence = COALESCE(?, TypeLicence),
                 Cp = COALESCE(Cp, ?), Ville = COALESCE(Ville, ?), Id_LaPoste = COALESCE(Id_LaPoste, ?)
                 WHERE Id_JA=?'
            )->execute([...$niveaux, $d['date_valid'], $d['type_licence'] ?? null, $d['cp'], $d['ville'], $d['id_laposte'], $d['licence']]);

            return false;
        }

        $pdo->prepare(
            'INSERT INTO ja (Id_JA, Nom, Prenom, Email, JA1, JA2, JA3, JAN, JAI, Id_Club,
                             Defiscalisation, DateValidationFFTT, TypeLicence,
                             Id_LaPoste, Cp, Ville)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?)'
        )->execute([$d['licence'], $d['nom'], $d['prenom'], $d['email'] ?: null, ...$niveaux, $d['id_club'],
            $d['date_valid'], $d['type_licence'] ?? null, $d['id_laposte'], $d['cp'], $d['ville']]);

        return true;
    }

    /**
     * Parcourt les licenciés d'un club et applique $traiter à chaque JA (grade
     * FFTT JA1/JA2/JA3/JAN/JAI) trouvé (import direct ou simple scan).
     * Retourne ce que le JS attend : trouves / total_membres / erreurs / erreurs_msgs (10 messages max).
     */
    private function parcourirClubFftt(string $action, callable $traiter): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON(['ok' => false, 'err' => 'Accès refusé']);
        }

        $numClub = trim($this->request->getPost('num_club') ?? '');
        if ($numClub === '') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Numéro de club manquant.']);
        }

        set_time_limit(180);
        $pdo         = getPDO();
        $apiRaw      = getFfttRawClient();
        $membres     = $apiRaw->listJoueursByClub($numClub);
        $trouves     = [];
        $erreurs     = 0;
        $erreursMsgs = [];

        foreach ($membres as $m) {
            $licence = trim($m['licence'] ?? '');
            if ($licence === '') {
                continue;
            }

            try {
                $d = $this->lireJaFftt($pdo, $apiRaw, $numClub, $licence);
                if ($d !== null) {
                    $trouves[] = $traiter($pdo, $d);
                }
            } catch (\Throwable $e) {
                $erreurs++;
                $msg = $e->getMessage();
                error_log("[NIJAC] $action $numClub licence=$licence : $msg");
                if (count($erreursMsgs) < 10) {
                    $erreursMsgs[] = "[$licence] " . mb_substr($msg, 0, 120);
                }
            }
        }

        return $this->response->setJSON(['ok' => true, 'trouves' => $trouves, 'total_membres' => count($membres), 'erreurs' => $erreurs, 'erreurs_msgs' => $erreursMsgs]);
    }

    public function importFfttClub(): ResponseInterface
    {
        return $this->parcourirClubFftt('import_fftt_club', function (\PDO $pdo, array $d): array {
            $nouveau = $this->upsertJaFftt($pdo, $d);

            return ['licence' => $d['licence'], 'nom' => $d['nom'], 'prenom' => $d['prenom'], 'grade' => $d['grade'], 'niveaux' => $d['niveaux'], 'statut' => $nouveau ? 'nouveau' : 'mis_a_jour'];
        });
    }

    public function scanFfttClub(): ResponseInterface
    {
        return $this->parcourirClubFftt('scan_fftt_club', function (\PDO $pdo, array $d): array {
            $stmtEx = $pdo->prepare('SELECT 1 FROM ja WHERE Id_JA = ?');
            $stmtEx->execute([$d['licence']]);

            return [
                'licence'         => $d['licence'],
                'nom'             => $d['nom'],
                'prenom'          => $d['prenom'],
                'email'           => $d['email'],
                'grade'           => $d['grade'],
                'niveaux'         => $d['niveaux'],
                'id_club'         => $d['id_club'],
                'id_laposte'      => $d['id_laposte'],
                'cp'              => $d['cp'],
                'ville'           => $d['ville'],
                'date_validation' => $d['date_valid'],
                'en_base'         => (bool) $stmtEx->fetchColumn(),
            ];
        });
    }

    public function importFfttSelected(): ResponseInterface
    {
        if (!$this->isAdmin()) {
            return $this->response->setJSON(['ok' => false, 'err' => 'Accès refusé']);
        }

        $pdo = getPDO();

        $licences = json_decode($this->request->getPost('licences') ?? '[]', true);
        if (!is_array($licences)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Données invalides.']);
        }

        $nouveaux = 0;
        $maj      = 0;

        foreach ($licences as $ja) {
            $d = [
                'licence'    => trim((string) ($ja['licence'] ?? '')),
                'nom'        => trim((string) ($ja['nom'] ?? '')),
                'prenom'     => trim((string) ($ja['prenom'] ?? '')),
                'email'      => trim((string) ($ja['email'] ?? '')),
                'grade'      => trim((string) ($ja['grade'] ?? '')),
                'id_club'    => trim((string) ($ja['id_club'] ?? '')),
                'id_laposte' => $ja['id_laposte'] ?? null,
                'cp'         => trim((string) ($ja['cp'] ?? '')),
                'ville'      => trim((string) ($ja['ville'] ?? '')),
                'date_valid' => trim((string) ($ja['date_validation'] ?? '')) ?: null,
            ];

            if ($d['licence'] === '' || $d['grade'] === '') {
                continue;
            }

            if ($this->upsertJaFftt($pdo, $d)) {
                $nouveaux++;
            } else {
                $maj++;
            }
        }

        return $this->response->setJSON(['ok' => true, 'nouveaux' => $nouveaux, 'maj' => $maj]);
    }

    public function importCsvEbp(): ResponseInterface
    {

        $pdo = getPDO();

        $lignes = json_decode($this->request->getPost('lignes') ?? '[]', true);
        if (!is_array($lignes)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Données invalides.']);
        }

        $ok     = 0;
        $echecs = [];

        $stmtSearch = $pdo->prepare(
            "SELECT Id_JA, Nom, Prenom FROM ja
             WHERE UPPER(?) LIKE CONCAT('%', UPPER(TRIM(Nom)), '%')
               AND UPPER(?) LIKE CONCAT('%', UPPER(TRIM(Prenom)), '%')"
        );
        $stmtUpdate = $pdo->prepare('UPDATE ja SET NumCompteEBP = ? WHERE Id_JA = ?');

        foreach ($lignes as $idx => $ligne) {
            $numEbp    = trim((string) ($ligne['num'] ?? ''));
            $nomPrenom = trim((string) ($ligne['nom'] ?? ''));
            $lineNo    = $idx + 1;

            if ($numEbp === '' || $nomPrenom === '') {
                $echecs[] = ['ligne' => $lineNo, 'texte' => $nomPrenom, 'raison' => 'Ligne incomplète'];
                continue;
            }

            if (stripos($nomPrenom, 'fournisseur') === 0) {
                continue;
            }

            $stmtSearch->execute([$nomPrenom, $nomPrenom]);
            $found = $stmtSearch->fetchAll();

            if (count($found) === 0) {
                $echecs[] = ['ligne' => $lineNo, 'texte' => $nomPrenom, 'raison' => 'JA introuvable en base'];
            } elseif (count($found) > 1) {
                $dups     = implode(', ', array_map(static fn ($r) => $r['Id_JA'], $found));
                $echecs[] = ['ligne' => $lineNo, 'texte' => $nomPrenom, 'raison' => "Plusieurs JA trouvés ($dups) — non mis à jour"];
            } else {
                $stmtUpdate->execute([$numEbp, $found[0]['Id_JA']]);
                $ok++;
            }
        }

        return $this->response->setJSON(['ok' => true, 'maj' => $ok, 'echecs' => $echecs]);
    }

    public function importerExcel(): ResponseInterface
    {
        // Import complet : administrateur. Mode « 1 JA » (n° de licence fourni) : ouvert aux nominateurs (route `auth`).
        if (!$this->isAdmin() && trim((string) $this->request->getPost('licence')) === '') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Accès refusé']);
        }

        $pdo = getPDO();

        $file = $this->request->getFile('fichier');
        if ($file === null || !$file->isValid()) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Aucun fichier reçu (post_max_size = ' . ini_get('post_max_size') . ').']);
        }
        if (!in_array(strtolower($file->getClientExtension()), ['csv', 'txt'], true)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Seul le format .csv ou .txt est accepté.']);
        }

        set_time_limit(180);

        // Mode « 1 JA » : n° de licence demandé → seule la ligne de ce JA est retenue (aucune écriture ici).
        $licenceCible = trim((string) $this->request->getPost('licence'));
        if ($licenceCible !== '' && !ctype_digit($licenceCible)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'N° de licence invalide.']);
        }

        $handle = fopen($file->getTempName(), 'r');
        if ($handle === false) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Fichier illisible ou corrompu.']);
        }

        // En-têtes exacts de l'export FFTT (102_*.csv) — colonnes retrouvées par
        // nom plutôt que par position, plus robuste à un réordonnancement.
        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return $this->response->setJSON(['ok' => false, 'msg' => 'Fichier CSV vide ou illisible.']);
        }
        $header = array_map(static fn ($h) => trim((string) $h), $header);
        $col    = array_flip($header);

        $colonnesRequises = ['N° Licence', 'Nom', 'Prénom', 'N° club', 'Grade Arb/Ja', 'Inactivité', 'Date de validation', 'Code Postal', 'Ville', 'Mail', 'Téléphone', 'Portable'];
        $manquantes       = array_values(array_diff($colonnesRequises, $header));
        if ($manquantes) {
            fclose($handle);

            return $this->response->setJSON(['ok' => false, 'msg' => 'Colonne(s) attendue(s) absente(s) du CSV : ' . implode(', ', $manquantes)]);
        }

        // Charger tous les clubs pour enrichir nom_club
        $clubsMap = [];
        foreach ($pdo->query('SELECT Id_Club, Nom FROM Club')->fetchAll() as $c) {
            $clubsMap[$c['Id_Club']] = $c['Nom'];
        }

        $lignes           = [];
        $idsClubManquants = [];
        while (($ligne = fgetcsv($handle)) !== false) {
            // Qualification lue dans « Grade Arb/Ja » (JA1, JA2, JA3, JAN, JAI) via
            // le même mappage que l'import API ; grade non reconnu (adjoints
            // JAAA/JAAE, arbitres, vide) → ligne ignorée.
            $grade   = trim((string) ($ligne[$col['Grade Arb/Ja']] ?? ''));
            $niveaux = $this->niveauxJaFftt($grade);
            if (!array_filter($niveaux)) {
                continue;
            }

            $idJA         = trim((string) ($ligne[$col['N° Licence']] ?? ''));
            if ($licenceCible !== '' && (int) $idJA !== (int) $licenceCible) {
                continue;
            }
            $nom          = trim((string) ($ligne[$col['Nom']] ?? ''));
            $prenom       = trim((string) ($ligne[$col['Prénom']] ?? ''));
            $idClub       = trim((string) ($ligne[$col['N° club']] ?? ''));
            $actifRaw     = trim((string) ($ligne[$col['Inactivité']] ?? ''));
            $dateValidRaw = trim((string) ($ligne[$col['Date de validation']] ?? ''));
            $cp           = trim((string) ($ligne[$col['Code Postal']] ?? ''));
            $ville        = trim((string) ($ligne[$col['Ville']] ?? ''));
            $email        = trim((string) ($ligne[$col['Mail']] ?? ''));
            $telPortable  = trim((string) ($ligne[$col['Portable']] ?? ''));
            $telFixe      = trim((string) ($ligne[$col['Téléphone']] ?? ''));
            // « Type licence » (colonne facultative du CSV) : 1 lettre, absente si vide
            // (majBdd() ne touche alors pas à la valeur en base).
            $typeLicence  = isset($col['Type licence'])
                ? mb_strtoupper(mb_substr(trim((string) ($ligne[$col['Type licence']] ?? '')), 0, 1, 'UTF-8'), 'UTF-8')
                : '';

            if ($nom === '' && $prenom === '') {
                continue;
            }

            $tel          = $telPortable !== '' ? $telPortable : $telFixe;
            // Une ligne ne positionne QUE la colonne de son grade (1 si
            // « Inactivité » = Actif, 0 sinon) ; les autres grades du JA ne sont
            // pas transmis à majBdd() donc jamais modifiés (un JA peut être
            // inactif en JA1 et actif en JA2/JA3 ; importer JAN après JA1
            // n'écrase plus JA1).
            $valeur = mb_strtolower($actifRaw, 'UTF-8') === 'actif' ? 1 : 0;
            $grades = [];
            foreach (array_keys(array_filter($niveaux)) as $colJa) {
                $grades[strtolower($colJa)] = $valeur;
            }
            $dateValidStr = preg_match('#^\d{1,2}/\d{2}/\d{4}$#', $dateValidRaw) ? $dateValidRaw : '';

            if ($idClub !== '' && !isset($clubsMap[$idClub])) {
                $idsClubManquants[] = $idClub;
            }

            $lignes[] = [
                'id'                   => $idJA !== '' ? (int) $idJA : 0,
                'nom'                  => mb_strtoupper($nom, 'UTF-8'),
                'prenom'               => mb_convert_case($prenom, MB_CASE_TITLE, 'UTF-8'),
                'email'                => $email !== '' ? $email : null,
                'telephone'            => $this->formaterTelephone($tel !== '' ? $tel : null),
                'grade'                => $grade,
                'date_validation_fftt' => $dateValidStr !== '' ? $dateValidStr : null,
                'id_club'              => $idClub !== '' ? $idClub : null,
                'id_laposte'           => null, // résolu côté JS avec progression
                'cp'                   => $cp,
                'ville'                => $ville,
            ] + ($typeLicence !== '' ? ['type_licence' => $typeLicence] : []) + $grades;
        }
        fclose($handle);

        // Clubs référencés par le CSV mais absents localement — créés à la
        // volée depuis l'API FFTT (le N° club vient du CSV lui-même), via le
        // même helper que ClubController::syncFfttClub() (écran EA81).
        $clubsCrees = [];
        foreach (array_unique($idsClubManquants) as $numClub) {
            try {
                $detail = getFfttRawClient()->retrieveClubDetails($numClub);
                $sync   = synchroniserClubFftt($pdo, $numClub, $detail);
                if ($sync !== null) {
                    $clubsMap[$numClub] = $sync['nom'];
                    $clubsCrees[]       = ['id_club' => $numClub, 'nom' => $sync['nom']];
                }
            } catch (\Throwable $e) {
                error_log("[NIJAC] import_excel_ja : club $numClub introuvable via API FFTT : " . $e->getMessage());
            }
        }

        foreach ($lignes as &$l) {
            $l['nom_club'] = $l['id_club'] !== null ? ($clubsMap[$l['id_club']] ?? '') : '';
        }
        unset($l);

        // Fusion des lignes d'un même JA (N° licence, à défaut Nom+Prénom) :
        // les clés de grade se cumulent (dernière valeur par colonne) au lieu
        // qu'une ligne écrase l'autre ; le reste de la fiche suit le grade le
        // plus haut (gradeRank, comme l'ancien deduplicateJA()).
        $parJa = [];
        foreach ($lignes as $l) {
            $cle = $l['id'] > 0 ? 'L' . $l['id'] : mb_strtoupper($l['nom'] . '|' . $l['prenom']);
            if (!isset($parJa[$cle])) {
                $parJa[$cle] = $l;
                continue;
            }
            $base = $this->gradeRank($l['grade']) > $this->gradeRank($parJa[$cle]['grade']) ? $l : $parJa[$cle];
            foreach (['ja1', 'ja2', 'ja3', 'jan', 'jai'] as $g) {
                unset($base[$g]);
                if (array_key_exists($g, $l)) {
                    $base[$g] = $l[$g];
                } elseif (array_key_exists($g, $parJa[$cle])) {
                    $base[$g] = $parJa[$cle][$g];
                }
            }
            $parJa[$cle] = $base;
        }
        $lignes = array_values($parJa);

        // Mode « 1 JA » par un non-administrateur : le département du club où le JA est licencié
        // (chiffres 3-4 du N° club) doit faire partie de ses départements autorisés.
        if ($licenceCible !== '' && !$this->isAdmin() && $lignes) {
            $autorises = array_map(
                static fn ($d) => str_pad((string) $d, 2, '0', STR_PAD_LEFT),
                getDepartementsAutorises($_SESSION['utilisateur']['id_departement'] ?? null)
            );
            $deptClub = (string) ($lignes[0]['id_club'] ?? '') !== '' ? substr((string) $lignes[0]['id_club'], 2, 2) : '';
            if ($deptClub === '' || !in_array($deptClub, $autorises, true)) {
                return $this->response->setJSON(['ok' => false, 'msg' => $deptClub === ''
                    ? "Ce JA n'a pas de club dans le fichier : ajout réservé à un administrateur."
                    : "Le club de ce JA est dans le département $deptClub, hors de votre périmètre."]);
            }
        }

        // Mode « 1 JA » : indique si la fiche existe déjà en base (mise à jour) ou sera créée.
        if ($licenceCible !== '') {
            $stmtExiste = $pdo->prepare('SELECT 1 FROM ja WHERE Id_JA = ?');
            foreach ($lignes as &$l) {
                $stmtExiste->execute([$l['id']]);
                $l['existant'] = (bool) $stmtExiste->fetchColumn();
            }
            unset($l);
        }

        return $this->response->setJSON(['ok' => true, 'data' => $lignes, 'count' => count($lignes), 'clubs_crees' => $clubsCrees]);
    }
}

<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * NIJAC – Statistiques des Juges-Arbitres (EN17), portage CI4 de
 * Nominateur/stats_ja.php.
 *
 * Récapitulatif par JA (arbitrages, km, péages, indemnité, total frais) sur
 * une période choisie, avec export CSV. Accessible Administrateur +
 * Nominateur (filtre "auth"). Les deux actions sont en GET (comme le
 * legacy : $.getJSON / window.open) — le filtre CSRF global CI4 ne
 * s'applique qu'aux POST/PUT/PATCH/DELETE, donc jamais ici.
 */
class StatsJaController extends BaseController
{
    // Arbitrage Club (rencontre.ArbitrageCRA = 0) : ni indemnité, ni péage, ni km remboursés —
    // seules les rencontres à arbitrage CRA (ArbitrageCRA = 1) sont valorisées.
    // Kilomètres ET péages : un JA qui arbitre plusieurs rencontres CRA le même jour ne fait qu'un déplacement — seule la
    // 1re rencontre qui porte une valeur (heure la plus précoce, puis Id_Nomination) est comptée ; les suivantes du même jour
    // valent 0 (comme l'export d'EN28). Une rencontre à 0 ne « consomme » pas le déplacement : le JA a pu ne saisir ses
    // km / péages que sur l'une des deux. Fragment commun aux deux colonnes, la colonne (Kilometre | Peage) s'intercale.
    private const SQL_UNE_FOIS_PAR_JOUR_A = 'COALESCE(SUM(CASE WHEN r.ArbitrageCRA = 1 AND NOT EXISTS (
            SELECT 1 FROM nomination n2
            JOIN disponible d2 ON d2.Id_Disponible = n2.Id_Disponible
            JOIN rencontre  r2 ON r2.Id_Rencontre  = n2.Id_Rencontre
            WHERE d2.Id_JA = ja.Id_JA AND n2.DateSaisie IS NOT NULL AND n2.DateSaisie <> "0000-00-00"
              AND r2.ArbitrageCRA = 1 AND r2.Date = r.Date AND n2.';
    private const SQL_UNE_FOIS_PAR_JOUR_B = ' > 0
              AND n2.Id_Nomination <> n.Id_Nomination
              AND (COALESCE(r2.Heure, "00:00:00") < COALESCE(r.Heure, "00:00:00")
                   OR (COALESCE(r2.Heure, "00:00:00") = COALESCE(r.Heure, "00:00:00") AND n2.Id_Nomination < n.Id_Nomination))
        ) THEN n.';
    private const SQL_KM      = self::SQL_UNE_FOIS_PAR_JOUR_A . 'Kilometre' . self::SQL_UNE_FOIS_PAR_JOUR_B . 'Kilometre END), 0)';
    private const SQL_PEAGE   = self::SQL_UNE_FOIS_PAR_JOUR_A . 'Peage' . self::SQL_UNE_FOIS_PAR_JOUR_B . 'Peage END), 0)';
    private const SQL_NB_CRA  = 'SUM(r.ArbitrageCRA = 1)';
    private const SQL_NB_CLUB = 'SUM(r.ArbitrageCRA = 0)';
    // Ordre de la liste (écran et export CSV) : alphabétique Nom puis Prénom, selon la
    // collation MySQL des colonnes (insensible à la casse/aux accents) ; Id_JA départage
    // les homonymes pour un ordre stable. Une ligne = un JA (agrégat), pas de détail par date.
    private const SQL_ORDRE_JA = ' ORDER BY ja.Nom, ja.Prenom, ja.Id_JA';

    public function __construct()
    {
        require_once __DIR__ . '/../../../config/db.php';
        require_once __DIR__ . '/../../../config/app_config.php';
        require_once __DIR__ . '/../../../config/helpers.php';   // barème kilométrique (lignes défiscalisées)
    }

    /**
     * Montant km et total des lignes du tableau 6 (une ligne par JA et par choix de défiscalisation
     * `nomination.Defiscalisation` d'une rencontre CRA — un arbitrage club n'est jamais défiscalisé) : ligne défiscalisée → barème fiscal `montantBaremeKilometrique()`
     * selon CV / énergie du véhicule (comme ED51, null si CV absente ou hors barème : montant inconnu,
     * exclu du total), son indemnité reportée sur la ligne non défiscalisée du JA (arbitrages + indemnités, juste en dessous),
     * ou, s'il n'en a pas, sur une ligne « Indemnités » ajoutée (Ligne = 'indemnite', compteurs / km / péages à 0) : 2 lignes
     * au plus par JA. Ligne non défiscalisée : km × `frais_kilometrique`. Total = montant km + péages + indemnité.
     */
    private function calculerFrais(array $rows, \PDO $pdo): array
    {
        $tauxKm = tauxKilometrique();
        $bareme = null;
        $out    = [];
        // Arbitrages club du JA (toujours sur sa ligne non défiscalisée) : rappelés, sans être recomptés,
        // sur ses lignes défiscalisée et « Indemnités ».
        $club = [];
        $indemDefisc = [];   // Id_JA => indemnité des rencontres défiscalisées, reportée sur la ligne non défiscalisée
        $nbDefisc    = [];   // Id_JA => arbitrages défiscalisés, comptés sur la ligne non défiscalisée (tous les arbitrages du JA)
        $cleNb       = $rows && array_key_exists('nb_arbitrages', $rows[0]) ? 'nb_arbitrages' : 'Arbitrages';   // écran / export CSV
        foreach ($rows as $r) {
            if (empty($r['Defisc'])) {
                $club[$r['Id_JA']] = (int) ($r['nb_arbitrages_club'] ?? $r['ArbitragesClub']);
            } else {
                $indemDefisc[$r['Id_JA']] = (float) $r['total_indemnite'];
                $nbDefisc[$r['Id_JA']]    = (int) $r[$cleNb];
            }
        }
        foreach ($rows as $r) {
            $km         = (float) $r['total_km'];
            $r['Ligne'] = '';
            $indemnite  = null;
            if (!empty($r['Defisc'])) {
                $bareme ??= chargerBaremeKilometrique($pdo);
                $cv = $r['PuissanceFiscale'] !== null && $r['PuissanceFiscale'] !== '' ? (int) $r['PuissanceFiscale'] : null;
                $r['montant_km'] = $km > 0 ? montantBaremeKilometrique($bareme, $cv, $km, !empty($r['VehiculeElectrique'])) : 0.0;
                $r['Ligne']      = 'defisc';
                $r['nb_club_affiche'] = $club[$r['Id_JA']] ?? 0;
                // Indemnité des rencontres défiscalisées : sur la ligne arbitrages + indemnités du JA (sinon ligne « Indemnités »).
                $indemnite            = (float) $r['total_indemnite'];
                $r['total_indemnite'] = 0;
                if (isset($club[$r['Id_JA']])) {
                    // Arbitrages comptés sur la ligne arbitrages + indemnités : ici rappelés seulement (pas de double compte).
                    $r['nb_defisc_affiche'] = (int) $r[$cleNb];
                    $r[$cleNb]              = 0;
                }
            } else {
                $r['montant_km'] = $km * $tauxKm;
                $r['total_indemnite'] = (float) $r['total_indemnite'] + ($indemDefisc[$r['Id_JA']] ?? 0);
                $r[$cleNb]            = (int) $r[$cleNb] + ($nbDefisc[$r['Id_JA']] ?? 0);
            }
            $r['total_frais'] = (float) ($r['montant_km'] ?? 0) + (float) $r['total_peages'] + (float) $r['total_indemnite'];
            $out[] = $r;
            if ($indemnite > 0 && !isset($club[$r['Id_JA']])) {   // pas de ligne non défiscalisée pour recevoir l'indemnité
                $out[] = array_merge($r, [
                    // nb_indemnites : arbitrages CRA indemnisés, affiché seulement (nb_arbitrages reste à 0 : pas de double compte dans les totaux)
                    'nb_indemnites' => (int) ($r['nb_arbitrages'] ?? $r['Arbitrages']),
                    'Ligne' => 'indemnite', 'nb_arbitrages' => 0, 'nb_arbitrages_club' => 0, 'Arbitrages' => 0, 'ArbitragesClub' => 0,
                    'total_km' => 0, 'montant_km' => 0.0, 'total_peages' => 0, 'total_indemnite' => $indemnite, 'total_frais' => $indemnite,
                ]);
            }
        }

        return $out;
    }

    private function tryJson(\Closure $fn): ResponseInterface
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            error_log('[NIJAC] EN17 : ' . $e->getMessage());

            return $this->response->setJSON(['ok' => false, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * Lit une date de phase (EA91, saisie/affichée au format MM/JJ) et la
     * normalise en MM-JJ pour l'arithmétique interne (comparaisons lexicales
     * et construction de dates ISO AAAA-MM-JJ, qui exigent le tiret).
     */
    private function phaseCfg(string $cle, string $defautSlash): string
    {
        return str_replace('/', '-', getConfig($cle, $defautSlash));
    }

    /** Vrai si aujourd'hui (MM-JJ) tombe dans [debut, fin] (MM-JJ), fin pouvant franchir le 31 décembre (ex. phase1 09-01→01-31). */
    private function phaseContientDate(string $mmddDebut, string $mmddFin, string $mmddToday): bool
    {
        if ($mmddDebut <= $mmddFin) {
            return $mmddToday >= $mmddDebut && $mmddToday <= $mmddFin;
        }

        return $mmddToday >= $mmddDebut || $mmddToday <= $mmddFin;
    }

    /**
     * Dates calendaires [début, fin] (AAAA-MM-JJ) de la phase $phase (1 ou 2) de
     * la saison démarrant l'année civile $annee, d'après les bornes MM/JJ
     * configurées en EA91. Règle d'année : un mois >= juillet appartient à la
     * 1re année civile de la saison, sinon à la suivante (ex. phase 1 09/01 →
     * $annee-09-01, 01/31 → ($annee+1)-01-31). Par défaut la fin est bornée à
     * aujourd'hui (phase encore en cours) — utilisé pour les stats d'arbitrages
     * déjà réalisés. Passer $bornerAujourdhui=false pour la période complète de
     * la phase (rencontres *prévues*, y compris futures — ex. graphe EN17).
     *
     * @return array{0: string, 1: string}
     */
    private function datesPhaseAnnee(int $phase, int $annee, bool $bornerAujourdhui = true): array
    {
        $debutMmdd = $this->phaseCfg($phase === 2 ? 'phase2_debut' : 'phase1_debut', $phase === 2 ? '02/01' : '09/01');
        $finMmdd   = $this->phaseCfg($phase === 2 ? 'phase2_fin'   : 'phase1_fin',   $phase === 2 ? '06/30' : '01/31');

        $anneeDe = fn (string $mmdd): int => ((int) substr($mmdd, 0, 2) >= 7) ? $annee : $annee + 1;

        $debut = $anneeDe($debutMmdd) . '-' . $debutMmdd;
        $fin   = $anneeDe($finMmdd)   . '-' . $finMmdd;

        if (!$bornerAujourdhui) {
            return [$debut, $fin];
        }

        return [$debut, min($fin, date('Y-m-d'))];
    }

    /**
     * Phase (1|2) et année de saison par défaut : la phase en cours si
     * aujourd'hui y tombe, sinon la phase 2 de la saison précédente (coupure
     * estivale). L'année de saison est l'année civile de son mois de septembre.
     *
     * @return array{0: int, 1: int}
     */
    private function phaseAnneeDefaut(): array
    {
        $p1d = $this->phaseCfg('phase1_debut', '09/01');
        $p1f = $this->phaseCfg('phase1_fin', '01/31');
        $p2d = $this->phaseCfg('phase2_debut', '02/01');
        $p2f = $this->phaseCfg('phase2_fin', '06/30');

        $today = new \DateTimeImmutable('today');
        $mmdd  = $today->format('m-d');
        $y     = (int) $today->format('Y');
        $m     = (int) $today->format('n');

        $anneeSaison = $m >= 7 ? $y : $y - 1;

        if ($this->phaseContientDate($p1d, $p1f, $mmdd)) {
            return [1, $anneeSaison];
        }
        if ($this->phaseContientDate($p2d, $p2f, $mmdd)) {
            return [2, $anneeSaison];
        }

        // Coupure estivale (juillet/août) : dernière phase terminée = phase 2 de la saison écoulée.
        return [2, $y - 1];
    }

    /** Année de saison courante (celle de son mois de septembre). */
    private function anneeSaisonCourante(): int
    {
        return (int) date('n') >= 7 ? (int) date('Y') : (int) date('Y') - 1;
    }

    /**
     * Résout (phase, année) depuis la requête GET, en repliant sur les valeurs
     * par défaut si absentes/invalides.
     *
     * @return array{0: int, 1: int}
     */
    private function phaseAnneeRequete(): array
    {
        [$defPhase, $defAnnee] = $this->phaseAnneeDefaut();
        $phase = (int) ($this->request->getGet('phase') ?: $defPhase);
        $annee = (int) ($this->request->getGet('annee') ?: $defAnnee);
        if (!in_array($phase, [1, 2], true)) {
            $phase = $defPhase;
        }
        if ($annee < 2000 || $annee > (int) date('Y') + 1) {
            $annee = $defAnnee;
        }

        return [$phase, $annee];
    }

    public function index()
    {
        $u = $_SESSION['utilisateur'] ?? [];

        [$defaultPhase, $defaultAnnee] = $this->phaseAnneeDefaut();
        $anneeCourante = $this->anneeSaisonCourante();

        $data = [
            'nomComplet'    => trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? '')),
            'departement'   => $u['id_departement'] ?? '',
            'changeLogin'   => !empty($u['change_login']),
            'isAdmin'       => !empty($u['is_admin']),
            'defaultPhase'  => $defaultPhase,
            'defaultAnnee'  => $defaultAnnee,
            'anneesDispo'   => range($anneeCourante, $anneeCourante - 6),
        ];

        return view('stats_ja_index', $data);
    }

    /**
     * Construit la requête d'agrégation par JA (partagée entre `donnees` et
     * `exportCsv`), en appliquant le filtre de départements autorisés sur la
     * salle principale du club du JA.
     *
     * @return array{0: string, 1: array<string,mixed>}
     */
    private function buildQuery(array $select, string $groupHaving, string $dateDebut, string $dateFin, array $depts): array
    {
        $indemniteForfait = indemniteForfaitaire();

        $selectSql = implode(",\n                    ", $select);

        $sql = "
            SELECT
                    $selectSql
            FROM ja
            JOIN disponible dn   ON dn.Id_JA = ja.Id_JA
            JOIN nomination n    ON n.Id_Disponible = dn.Id_Disponible
            JOIN rencontre  r    ON r.Id_Rencontre  = n.Id_Rencontre
            LEFT JOIN Club  cl   ON cl.Id_Club      = ja.Id_Club
            " . sqlJoinSallePrincipale('cl.Id_Club', 's') . "
            LEFT JOIN laposte lp ON lp.Id_LaPoste   = s.Id_Laposte
            WHERE r.Date BETWEEN :debut AND :fin
        ";
        $params = [
            ':indem'  => $indemniteForfait,
            ':debut'  => $dateDebut,
            // Toute nomination d'une rencontre passée compte, frais saisis ou non (2e arbitrage du jour sans km
            // mais indemnisé) ; une rencontre à venir n'est pas encore un arbitrage.
            ':fin'    => min($dateFin, date('Y-m-d')),
        ];

        if ($depts) {
            $deptNamed = [];
            foreach ($depts as $i => $d) {
                $key = ':d' . $i;
                $deptNamed[]  = $key;
                $params[$key] = $d;
            }
            $sql .= ' AND LEFT(lp.CodePostal, 2) IN (' . implode(',', $deptNamed) . ')';
        } else {
            // Aucun département autorisé résolu : échouer fermé (aucune ligne)
            // plutôt que d'omettre le filtre et exposer tous les départements.
            $sql .= ' AND 1 = 0';
        }

        $sql .= $groupHaving;

        return [$sql, $params];
    }

    public function donnees(): ResponseInterface
    {
        return $this->tryJson(function () {
            $pdo   = getPDO();
            $u     = $_SESSION['utilisateur'] ?? [];
            $depts = getDepartementsAutorises($u['id_departement'] ?? null);

            [$phase, $annee] = $this->phaseAnneeRequete();
            [$dateDebut, $dateFin] = $this->datesPhaseAnnee($phase, $annee);

            if ($dateDebut > date('Y-m-d')) {
                return $this->response->setJSON(['ok' => false, 'msg' => "La phase $phase de la saison $annee-" . ($annee + 1) . " n'a pas encore commencé."]);
            }

            [$sql, $params] = $this->buildQuery(
                [
                    'ja.Id_JA',
                    'ja.Nom',
                    'ja.Prenom',
                    sqlGradesJa('ja') . ' AS Grade',
                    'cl.Nom                             AS Club',
                    self::SQL_NB_CRA . '               AS nb_arbitrages',   // arbitrages CRA (indemnisés) ; club à part
                    self::SQL_NB_CLUB . '               AS nb_arbitrages_club',
                    self::SQL_KM . '                    AS total_km',
                    self::SQL_PEAGE . '                 AS total_peages',
                    self::SQL_NB_CRA . ' * :indem       AS total_indemnite',
                    '(r.ArbitrageCRA = 1 AND (CASE WHEN n.DateSaisie IS NOT NULL AND n.DateSaisie <> \'0000-00-00\' THEN n.Defiscalisation ELSE ja.Defiscalisation END) = 1) AS Defisc',   // choix de la rencontre si frais saisis, sinon celui de la fiche (EN21) ; club : jamais défiscalisé
                    'ja.PuissanceFiscale',
                    'ja.VehiculeElectrique',
                ],
                '
                GROUP BY ja.Id_JA, ja.Nom, ja.Prenom, ja.JA1, ja.JA2, ja.JA3, ja.JAN, ja.JAI, cl.Nom,
                         Defisc, ja.PuissanceFiscale, ja.VehiculeElectrique
                HAVING COUNT(n.Id_Nomination) > 0
                ' . self::SQL_ORDRE_JA . ', Defisc DESC',
                $dateDebut,
                $dateFin,
                $depts
            );

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $this->calculerFrais($stmt->fetchAll(\PDO::FETCH_ASSOC), $pdo);

            $totaux = [
                'nb_arbitrages'   => array_sum(array_column($rows, 'nb_arbitrages')),
                'nb_arbitrages_club' => array_sum(array_column($rows, 'nb_arbitrages_club')),
                'total_km'        => array_sum(array_column($rows, 'total_km')),
                'montant_km'      => array_sum(array_column($rows, 'montant_km')),
                'total_peages'    => array_sum(array_column($rows, 'total_peages')),
                'total_indemnite' => array_sum(array_column($rows, 'total_indemnite')),
                'total_frais'     => array_sum(array_column($rows, 'total_frais')),
            ];

            return $this->response->setJSON([
                'ok'     => true,
                'rows'   => $rows,
                'totaux' => $totaux,
                'cfg'    => ['indem' => indemniteForfaitaire(), 'taux_km' => tauxKilometrique()],
            ]);
        });
    }

    /**
     * Agrégats par département pour le graphe EN17 : nombre de JA actifs
     * (département du JA, `ja.Id_LaPoste`) et, pour chaque département, le
     * nombre de rencontres par journée (`rencontre.Journee`) sur la période
     * choisie — département du club recevant (salle principale de
     * `rencontre.Id_EquipeDom → equipe.Id_Club`), mêmes règles de repli
     * CodePostal/Cp que le reste de l'appli. `journees` liste les numéros de
     * journée trouvés (triés), une ligne (courbe) par journée côté graphe.
     * "Obligatoire" effectif calculé à la volée : `rencontre.ArbitrageCRAForce=1`
     * fait foi en premier (forçage ponctuel manuel, EN23), sinon `equipe.ArbitrageCRA=1`
     * (pertinent seulement pour R3M/R4M — NOT NULL, initialisé depuis
     * `division.ArbitrageCRA` à la création de l'équipe), sinon une nomination
     * déjà posée sur cette rencontre précise (JA nommé par le nominateur ou via EN25,
     * même sans demande CRA du club), sinon 0.
     * `nb_sans_arbitre` distingue le vrai manque (obligatoire sans nomination)
     * de `nb_arbitre_club` (non obligatoire, R3M/R4M sans demande CRA —
     * la CRA ne fournit pas de JA sur ces rencontres ; le club recevant n'en a
     * lui-même que s'il en a fait la demande via EN25, ce qui crée alors une
     * nomination, comptée dans `nb_avec_arbitre`). Sans demande du club,
     * ces rencontres n'ont donc réellement aucun JA, mais ce n'est pas un manque
     * imputable à la CRA : elles restent dans `nb_arbitre_club`, pas dans
     * `nb_sans_arbitre`.
     * Porte sur tous les départements actifs de la ligue (getDeptActifs),
     * pas seulement ceux autorisés à l'utilisateur : simple comptage, pas de
     * donnée nominative.
     */
    public function parDepartement(): ResponseInterface
    {
        return $this->tryJson(function () {
            $pdo        = getPDO();
            $deptActifs = getDeptActifs();

            [$phase, $annee] = $this->phaseAnneeRequete();
            // Période complète de la phase (non bornée à aujourd'hui) : on compte les
            // rencontres prévues, y compris celles pas encore jouées.
            [$dateDebut, $dateFin] = $this->datesPhaseAnnee($phase, $annee, false);

            if (!$deptActifs) {
                return $this->response->setJSON(['ok' => true, 'rows' => [], 'journees' => [], 'journees_dates' => []]);
            }

            $params = [];
            $deptNamed = [];
            foreach ($deptActifs as $i => $d) {
                $key          = ':d' . $i;
                $deptNamed[]  = $key;
                $params[$key] = str_pad((string) $d['CodeDept'], 2, '0', STR_PAD_LEFT);
            }
            $inClause = implode(',', $deptNamed);

            $stmtJa = $pdo->prepare("
                SELECT LEFT(COALESCE(lp.CodePostal, ja.Cp), 2) AS Dept, COUNT(*) AS nb
                FROM ja
                LEFT JOIN laposte lp ON lp.Id_LaPoste = ja.Id_LaPoste
                WHERE ja.JA1 = 1 AND LEFT(COALESCE(lp.CodePostal, ja.Cp), 2) IN ($inClause)
                GROUP BY Dept
            ");
            $stmtJa->execute($params);
            $jaParDept = array_column($stmtJa->fetchAll(), 'nb', 'Dept');

            $paramsR           = $params;
            $paramsR[':debut'] = $dateDebut;
            $paramsR[':fin']   = $dateFin;
            // Sans nomination ne veut pas toujours dire sans arbitre : sur les divisions où
            // la CRA ne fournit pas l'arbitrage (R3M/R4M sans demande CRA), c'est au club recevant
            // de désigner l'un de ses JA, sans passer par une nomination NIJAC.
            // "Obligatoire" effectif : rencontre.ArbitrageCRA fait foi directement — photo de
            // equipe.ArbitrageCRA prise à la création (import) et resynchronisée uniquement sur
            // les rencontres à venir à chaque changement de souhait (EN18/ES33/EA92/EN29), pour
            // ne jamais réécrire l'historique d'une rencontre déjà jouée ; un forçage ponctuel
            // EN23 (ArbitrageCRAForce=1) fige la valeur et la protège de ces resynchronisations.
            // Seule exception vivante : une nomination déjà posée compte toujours comme
            // obligatoire, même sur une rencontre restée à 0 (JA nommé malgré tout).
            $stmtR = $pdo->prepare("
                SELECT LEFT(COALESCE(lp.CodePostal, s.Cp), 2) AS Dept,
                       r.Journee AS Journee,
                       COUNT(*) AS nb,
                       SUM(CASE WHEN nv.Id_Rencontre IS NOT NULL THEN 1 ELSE 0 END) AS nb_avec_arbitre,
                       SUM(CASE WHEN r.ArbitrageCRA = 0
                                AND nv.Id_Rencontre IS NULL THEN 1 ELSE 0 END) AS nb_arbitre_club,
                       SUM(CASE WHEN r.ArbitrageCRA = 1
                                OR nv.Id_Rencontre IS NOT NULL
                                THEN 1 ELSE 0 END) AS nb_besoin_ja,
                       SUM(CASE WHEN r.ArbitrageCRA = 0
                                AND nv.Id_Rencontre IS NULL
                                THEN 1 ELSE 0 END) AS nb_sans_besoin_ja
                FROM rencontre r
                JOIN equipe        ed ON ed.Id_Equipe   = r.Id_EquipeDom
                LEFT JOIN Club     cl ON cl.Id_Club      = ed.Id_Club
                " . sqlJoinSallePrincipale('cl.Id_Club', 's') . "
                LEFT JOIN laposte  lp ON lp.Id_LaPoste   = s.Id_Laposte
                -- 1 nomination max par rencontre (uq_nomination_rencontre) : jointure unique au lieu de 5 sous-requêtes corrélées
                LEFT JOIN (SELECT DISTINCT Id_Rencontre FROM nomination) nv ON nv.Id_Rencontre = r.Id_Rencontre
                WHERE r.Date BETWEEN :debut AND :fin AND r.Journee IS NOT NULL
                      AND LEFT(COALESCE(lp.CodePostal, s.Cp), 2) IN ($inClause)
                GROUP BY Dept, Journee
            ");
            $stmtR->execute($paramsR);

            // Par (département, journée) : nb rencontres, nb avec arbitre nommé, nb arbitré par un JA du club.
            $rencParDeptJournee = [];
            $journees           = [];
            foreach ($stmtR->fetchAll() as $r) {
                $j = (int) $r['Journee'];
                $journees[$j] = true;
                $rencParDeptJournee[$r['Dept']][$j] = [
                    'nb'          => (int) $r['nb'],
                    'avec'        => (int) $r['nb_avec_arbitre'],
                    'club'        => (int) $r['nb_arbitre_club'],
                    'besoinJa'    => (int) $r['nb_besoin_ja'],
                    'sansBesoinJa' => (int) $r['nb_sans_besoin_ja'],
                ];
            }
            ksort($journees);
            $journees = array_keys($journees);

            // Plage de dates de chaque journée (une journée couvre généralement un week-end
            // samedi+dimanche, cf. rencontre.Journee) : le seul numéro ne parle pas à
            // l'utilisateur, et n'afficher que la 1re date masquerait les matchs du dimanche.
            $journeesDates = [];
            if ($journees) {
                $stmtDates = $pdo->prepare('
                    SELECT Journee, MIN(Date) AS dmin, MAX(Date) AS dmax FROM rencontre
                    WHERE Date BETWEEN :debut AND :fin AND Journee IS NOT NULL
                    GROUP BY Journee
                ');
                $stmtDates->execute([':debut' => $dateDebut, ':fin' => $dateFin]);
                $plages = [];
                foreach ($stmtDates->fetchAll() as $r) {
                    $plages[$r['Journee']] = [$r['dmin'], $r['dmax']];
                }
                foreach ($journees as $j) {
                    if (!isset($plages[$j])) {
                        $journeesDates[$j] = (string) $j;
                        continue;
                    }
                    [$dmin, $dmax] = $plages[$j];
                    if ($dmin === $dmax) {
                        $journeesDates[$j] = date('d/m/Y', strtotime($dmin));
                    } elseif (date('m/Y', strtotime($dmin)) === date('m/Y', strtotime($dmax))) {
                        $journeesDates[$j] = date('d', strtotime($dmin)) . '-' . date('d/m/Y', strtotime($dmax));
                    } else {
                        $journeesDates[$j] = date('d/m', strtotime($dmin)) . '-' . date('d/m/Y', strtotime($dmax));
                    }
                }
            }

            $rows = [];
            foreach ($deptActifs as $d) {
                $code       = str_pad((string) $d['CodeDept'], 2, '0', STR_PAD_LEFT);
                $parJournee = [];
                foreach ($journees as $j) {
                    $cell = $rencParDeptJournee[$code][$j] ?? ['nb' => 0, 'avec' => 0, 'club' => 0, 'besoinJa' => 0, 'sansBesoinJa' => 0];
                    $parJournee[$j] = [
                        'nb_rencontres'      => $cell['nb'],
                        'nb_avec_arbitre'    => $cell['avec'],
                        'nb_arbitre_club'    => $cell['club'],
                        'nb_sans_arbitre'    => $cell['nb'] - $cell['avec'] - $cell['club'],
                        'nb_besoin_ja'       => $cell['besoinJa'],
                        'nb_sans_besoin_ja'  => $cell['sansBesoinJa'],
                    ];
                }
                $rows[] = [
                    'dept'        => $d['CodeDept'],
                    'nom'         => $d['nom'],
                    'nb_ja'       => (int) ($jaParDept[$code] ?? 0),
                    'par_journee' => $parJournee,
                ];
            }

            return $this->response->setJSON(['ok' => true, 'rows' => $rows, 'journees' => $journees, 'journees_dates' => $journeesDates]);
        });
    }

    public function exportCsv(): ResponseInterface
    {
        $pdo   = getPDO();
        $u     = $_SESSION['utilisateur'] ?? [];
        $depts = getDepartementsAutorises($u['id_departement'] ?? null);

        [$phase, $annee] = $this->phaseAnneeRequete();
        [$dateDebut, $dateFin] = $this->datesPhaseAnnee($phase, $annee);

        if ($dateDebut > date('Y-m-d')) {
            return $this->response->setJSON(['ok' => false, 'msg' => "La phase $phase de la saison $annee-" . ($annee + 1) . " n'a pas encore commencé."]);
        }

        [$sql, $params] = $this->buildQuery(
            [
                'ja.Id_JA',
                'ja.Nom',
                'ja.Prenom',
                sqlGradesJa('ja') . ' AS Grade',
                'cl.Nom AS Club',
                self::SQL_NB_CRA . '               AS Arbitrages',   // arbitrages CRA (indemnisés) ; club à part
                self::SQL_NB_CLUB . '               AS ArbitragesClub',
                self::SQL_KM . '                    AS total_km',
                self::SQL_PEAGE . '                 AS total_peages',
                self::SQL_NB_CRA . ' * :indem       AS total_indemnite',
                '(r.ArbitrageCRA = 1 AND (CASE WHEN n.DateSaisie IS NOT NULL AND n.DateSaisie <> \'0000-00-00\' THEN n.Defiscalisation ELSE ja.Defiscalisation END) = 1) AS Defisc',   // choix de la rencontre si frais saisis, sinon celui de la fiche (EN21) ; club : jamais défiscalisé
                'ja.PuissanceFiscale',
                'ja.VehiculeElectrique',
            ],
            ' GROUP BY ja.Id_JA, ja.Nom, ja.Prenom, ja.JA1, ja.JA2, ja.JA3, ja.JAN, ja.JAI, cl.Nom, Defisc, ja.PuissanceFiscale, ja.VehiculeElectrique
              HAVING COUNT(n.Id_Nomination) > 0' . self::SQL_ORDRE_JA . ', Defisc DESC',
            $dateDebut,
            $dateFin,
            $depts
        );

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $this->calculerFrais($stmt->fetchAll(\PDO::FETCH_ASSOC), $pdo);

        // Filtre « Total frais » de l'écran : '0' = total nul, '1' = total > 0, sinon tous.
        $fTotal = (string) $this->request->getGet('total');
        if ($fTotal === '0' || $fTotal === '1') {
            $rows = array_filter($rows, static fn ($r) => (round((float) $r['total_frais'], 2) > 0) === ($fTotal === '1'));
        }

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Nom', 'Prénom', 'Grade', 'Club', 'Défiscalisation', 'CV', 'Énergie', 'Arbitrages CRA', 'Arbitrages Club', 'Km', 'Montant km (€)', 'Péages (€)', 'Indemnité (€)', 'Total (€)'], ';');
        foreach ($rows as $r) {
            $defisc = !empty($r['Defisc']);
            fputcsv($out, [
                csvSafe($r['Nom']), csvSafe($r['Prenom']), csvSafe($r['Grade']), csvSafe($r['Club']),
                ['defisc' => 'Oui', 'indemnite' => 'Oui – indemnités'][$r['Ligne']] ?? 'Non',
                $defisc ? ($r['PuissanceFiscale'] ?? '') : '',
                $defisc ? (!empty($r['VehiculeElectrique']) ? 'Élec.' : 'Therm.') : '',
                $r['Ligne'] === 'indemnite' ? $r['nb_indemnites'] : ($r['nb_defisc_affiche'] ?? $r['Arbitrages']),
                $r['Ligne'] !== '' ? $r['nb_club_affiche'] : $r['ArbitragesClub'],
                $r['total_km'],
                $r['montant_km'] === null ? '' : number_format((float) $r['montant_km'], 2, ',', ''),
                number_format((float) $r['total_peages'], 2, ',', ''),
                number_format((float) $r['total_indemnite'], 2, ',', ''),
                number_format((float) $r['total_frais'], 2, ',', ''),
            ], ';');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="stats_ja_saison' . $annee . '_phase' . $phase . '.csv"')
            ->setBody($csv);
    }
}

<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * NIJAC – Statistiques des nominations (EN26).
 *
 * Écran de récapitulatif ouvert dans une nouvelle fenêtre depuis EN14 : toutes
 * les journées / rencontres du périmètre du nominateur avec leur JA nominé
 * affiché en texte seul, plus un tableau des JA nominés et de leur nombre de
 * nominations, et un cartouche « Prestations par club » (dues / faites).
 *
 * Écran entièrement en lecture seule : aucune route d'écriture, aucune logique
 * métier propre. La nomination / le retrait d'un JA se font dans EN14.
 */
class StatsNominationController extends BaseController
{
    public function __construct()
    {
        require_once __DIR__ . '/../../../config/db.php';
        require_once __DIR__ . '/../../../config/app_config.php';
    }

    private function deptsAutorises(): array
    {
        return getDepartementsAutorises($_SESSION['utilisateur']['id_departement'] ?? null);
    }

    public function index()
    {
        $u = $_SESSION['utilisateur'] ?? [];

        return view('stats_nomination_index', [
            'nomComplet'  => trim(($u['nom'] ?? '') . ' ' . ($u['prenom'] ?? '')),
            'departement' => $u['id_departement'] ?? '',
        ]);
    }

    public function data(): ResponseInterface
    {
        try {
            $depts = $this->deptsAutorises();
            if (!$depts) {
                return $this->response->setJSON(['ok' => true, 'rencontres' => [], 'compteurs' => [], 'jaSans' => [], 'nomsDept' => new \stdClass(), 'clubs' => []]);
            }

            $pdo = getPDO();
            $ph  = implode(',', array_fill(0, count($depts), '?'));

            // Rencontres du périmètre + JA nominé (le regroupement par journée est fait côté client)
            $stmt = $pdo->prepare("
                SELECT
                    r.Id_Rencontre, r.Journee, r.Date, r.Heure, r.Poule,
                    dv.Division AS DivisionCode, dv.Color AS DivisionColor,
                    ed.Nom AS NomDom, ee.Nom AS NomExt,
                    d_n.Id_JA AS IdJaAffecte,
                    CONCAT(ja_n.Prenom, ' ', ja_n.Nom) AS NomJaAffecte,
                    n.EmailEnvoye
                FROM rencontre r
                JOIN  equipe   ed  ON ed.Id_Equipe = r.Id_EquipeDom
                JOIN  division dv  ON dv.Division  = ed.Division
                LEFT JOIN equipe ee ON ee.Id_Equipe = r.Id_EquipeExt
                LEFT JOIN nomination n   ON n.Id_Rencontre   = r.Id_Rencontre
                LEFT JOIN disponible d_n ON d_n.Id_Disponible = n.Id_Disponible
                LEFT JOIN ja ja_n        ON ja_n.Id_JA        = d_n.Id_JA
                WHERE SUBSTRING(ed.Id_Club, 3, 2) IN ($ph)
                  AND r.Date >= '" . debutSaison() . "'
                ORDER BY r.Journee, r.Date, dv.Ord, r.Poule, r.Id_Rencontre
            ");
            $stmt->execute($depts);
            $rencontres = $stmt->fetchAll();

            // « JA nominés » et « JA sans nomination » : tous les départements actifs de la ligue
            // (pas le périmètre du nominateur), JA rattachés par ja.CodeDept.
            $deptsLigue = array_map(
                static fn ($d) => str_pad((string) $d['CodeDept'], 2, '0', STR_PAD_LEFT),
                getDeptActifs()
            );
            $phLigue = implode(',', array_fill(0, max(1, count($deptsLigue)), '?'));
            $deptsLigue = $deptsLigue ?: [''];

            // Nombre de nominations par JA de la ligue (toutes ses nominations de la saison)
            $stmt = $pdo->prepare("
                SELECT ja.Id_JA, ja.Nom, ja.Prenom, ja.CodeDept, COUNT(*) AS Nb,
                       SUM(d.Reponse = 'O') AS NbCra, SUM(d.Reponse = 'P') AS NbClub
                FROM nomination n
                JOIN disponible d ON d.Id_Disponible = n.Id_Disponible
                JOIN ja           ON ja.Id_JA        = d.Id_JA
                JOIN rencontre r  ON r.Id_Rencontre  = n.Id_Rencontre AND r.Date >= '" . debutSaison() . "'
                WHERE ja.CodeDept IN ($phLigue)
                GROUP BY ja.Id_JA
                ORDER BY ja.CodeDept, Nb DESC, ja.Nom, ja.Prenom
            ");
            $stmt->execute($deptsLigue);
            $compteurs = $stmt->fetchAll();

            // Cartouche « JA sans nomination » : JA actifs (JA1 = 1, comme les JA nominables ailleurs)
            // exerçant dans un département de la ligue (ja.CodeDept) sans aucune nomination sur la saison en cours. Le regroupement par département est fait côté client.
            $stmt = $pdo->prepare("
                SELECT ja.Id_JA, ja.Nom, ja.Prenom, ja.CodeDept
                FROM ja
                WHERE ja.JA1 = 1
                  AND ja.CodeDept IN ($phLigue)
                  AND NOT EXISTS (
                      SELECT 1 FROM nomination n
                      JOIN disponible d ON d.Id_Disponible = n.Id_Disponible
                      JOIN rencontre r  ON r.Id_Rencontre  = n.Id_Rencontre AND r.Date >= '" . debutSaison() . "'
                      WHERE d.Id_JA = ja.Id_JA
                  )
                ORDER BY ja.CodeDept, ja.Nom, ja.Prenom
            ");
            $stmt->execute($deptsLigue);
            $jaSans = $stmt->fetchAll();

            // Cartouche « JA en défiscalisation » : JA de la ligue ayant demandé la défiscalisation
            // (ja.Defiscalisation = 1, EJA3 / ED51, ou au moins une nomination marquée Defiscalisation = 1 comme ED51),
            // avec puissance fiscale, véhicule électrique, carte grise / attestation déposées (_Defiscalisation/)
            // et cumul péages / km de leurs nominations (arbitrage CRA, saison en cours).
            $stmt = $pdo->prepare("
                SELECT ja.Id_JA, ja.Nom, ja.Prenom, ja.CodeDept, ja.PuissanceFiscale, ja.VehiculeElectrique,
                       COALESCE(SUM(CASE WHEN r.ArbitrageCRA = 1 AND r.Date >= '" . debutSaison() . "' THEN n.Peage     END), 0) AS Peage,
                       COALESCE(SUM(CASE WHEN r.ArbitrageCRA = 1 AND r.Date >= '" . debutSaison() . "' THEN n.Kilometre END), 0) AS Kilometre
                FROM ja
                LEFT JOIN disponible d ON d.Id_JA = ja.Id_JA
                LEFT JOIN nomination n ON n.Id_Disponible = d.Id_Disponible
                LEFT JOIN rencontre  r ON r.Id_Rencontre  = n.Id_Rencontre
                WHERE ja.CodeDept IN ($phLigue)
                  AND (ja.Defiscalisation = 1
                       OR EXISTS (SELECT 1 FROM disponible d2
                                  JOIN nomination n2 ON n2.Id_Disponible = d2.Id_Disponible AND n2.Defiscalisation = 1
                                  JOIN rencontre r2 ON r2.Id_Rencontre = n2.Id_Rencontre AND r2.Date >= '" . debutSaison() . "'
                                  WHERE d2.Id_JA = ja.Id_JA))
                GROUP BY ja.Id_JA, ja.Nom, ja.Prenom, ja.CodeDept, ja.PuissanceFiscale, ja.VehiculeElectrique
                ORDER BY ja.CodeDept, ja.Nom, ja.Prenom
            ");
            $stmt->execute($deptsLigue);
            $jaDefisc = $stmt->fetchAll();
            $dirDefisc = __DIR__ . '/../../../_Defiscalisation';
            foreach ($jaDefisc as &$jd) {
                $jd['Attestation'] = is_file($dirDefisc . '/' . (int) $jd['Id_JA'] . '.pdf') ? 1 : 0;
                $jd['CarteGrise']  = glob($dirDefisc . '/' . (int) $jd['Id_JA'] . '_cg.*') ? 1 : 0;
            }
            unset($jd);

            // Cartouche « Prestations par club » : tous les clubs du périmètre (y compris
            // sans équipe ni JA), prestations dues = nb équipes nationales × nombre_arbitrage_national
            //                                      + nb équipes régionales × nombre_arbitrage_regional
            // (clés `configuration`, amorcées par EA98), et prestations faites par ses JA (ja.Id_Club).
            // Régionales = table `equipe` (Division NOT LIKE 'N%' : PN, R1…R4), club porteur
            // principal (Id_Club) ; nationales = table `equipe_nationale` (N1…N3).
            // Faites (NbNom) = toutes les nominations sur une rencontre déjà jouée (r.Date <= CURDATE()),
            // arbitrage CRA ET arbitrage club, servant à l'écart et aux totaux ; NbClub = part en arbitrage
            // club (r.ArbitrageCRA = 0, colonne NOT NULL DEFAULT 1), détail informatif déjà inclus dans NbNom.
            // Seule la saison en cours est comptée (debutSaison()).
            // Non restreintes au périmètre : c'est un indicateur de complétude du club.
            // Écarte les équipes dont toutes les rencontres datent de saisons passées (gardées par EA85) ;
            // une équipe sans aucune rencontre (calendrier pas encore importé) reste comptée.
            $rencontreEquipe = 'SELECT 1 FROM rencontre re WHERE equipe.Id_Equipe IN (re.Id_EquipeDom, re.Id_EquipeExt)';
            $equipeEnCours   = "(NOT EXISTS ($rencontreEquipe) OR EXISTS ($rencontreEquipe AND re.Date >= '" . debutSaison() . "'))";
            $coefReg = (int) getConfig('nombre_arbitrage_regional', '5');
            $coefNat = (int) getConfig('nombre_arbitrage_national', '7');

            // Cartouche restauré « Clubs avec équipes en régionale » (clé JSON `clubsRegionale`,
            // version d'avant 650b053) : pour chaque club du périmètre ayant au moins une équipe
            // régionale, nombre de nominations faites par ses JA (ja.Id_Club) rapporté au
            // quota = nb équipes nationales × nombre_arbitrage_national
            //        + nb équipes régionales × nombre_arbitrage_regional.
            // Régionales = table `equipe` (Division NOT LIKE 'N%'), club porteur principal
            // (Id_Club) ; nationales = table `equipe_nationale`. Les nominations comptées ne
            // sont pas restreintes au périmètre : c'est un indicateur de complétude du club.
            $stmt = $pdo->prepare("
                SELECT c.Id_Club, c.Nom,
                       er.nb              AS NbReg,
                       COALESCE(en.nb, 0) AS NbNat,
                       COALESCE(nm.nb, 0) AS NbNom
                FROM Club c
                JOIN (
                    SELECT Id_Club, COUNT(*) nb FROM equipe
                    WHERE Division NOT LIKE 'N%' AND $equipeEnCours GROUP BY Id_Club
                ) er ON er.Id_Club = c.Id_Club
                LEFT JOIN (
                    SELECT Id_Club, COUNT(*) nb FROM equipe_nationale
                    WHERE Saison * 10 + Phase = (SELECT MAX(Saison * 10 + Phase) FROM equipe_nationale) GROUP BY Id_Club
                ) en ON en.Id_Club = c.Id_Club
                LEFT JOIN (
                    SELECT ja.Id_Club, COUNT(*) nb
                    FROM nomination n
                    JOIN disponible d ON d.Id_Disponible = n.Id_Disponible
                    JOIN ja           ON ja.Id_JA        = d.Id_JA
                    JOIN rencontre r  ON r.Id_Rencontre  = n.Id_Rencontre AND r.Date >= '" . debutSaison() . "'
                    GROUP BY ja.Id_Club
                ) nm ON nm.Id_Club = c.Id_Club
                WHERE SUBSTRING(c.Id_Club, 3, 2) IN ($ph)
                ORDER BY c.Nom
            ");
            $stmt->execute($depts);
            $clubsRegionale = array_map(static function (array $r) use ($coefReg, $coefNat): array {
                $r['NbReg']  = (int) $r['NbReg'];
                $r['NbNat']  = (int) $r['NbNat'];
                $r['NbNom']  = (int) $r['NbNom'];
                $r['Quota']  = $r['NbNat'] * $coefNat + $r['NbReg'] * $coefReg;
                return $r;
            }, $stmt->fetchAll());

            $stmt = $pdo->prepare("
                SELECT c.Id_Club, c.Nom, SUBSTRING(c.Id_Club, 3, 2) AS Dept,
                       COALESCE(er.nb, 0) AS NbReg,
                       COALESCE(en.nb, 0) AS NbNat,
                       COALESCE(nm.nb, 0) AS NbNom,
                       COALESCE(nm.nbClub, 0) AS NbClub
                FROM Club c
                LEFT JOIN (
                    SELECT Id_Club, COUNT(*) nb FROM equipe
                    WHERE Division NOT LIKE 'N%' AND $equipeEnCours GROUP BY Id_Club
                ) er ON er.Id_Club = c.Id_Club
                LEFT JOIN (
                    SELECT Id_Club, COUNT(*) nb FROM equipe_nationale
                    WHERE Saison * 10 + Phase = (SELECT MAX(Saison * 10 + Phase) FROM equipe_nationale) GROUP BY Id_Club
                ) en ON en.Id_Club = c.Id_Club
                LEFT JOIN (
                    SELECT ja.Id_Club, COUNT(*) nb, SUM(r.ArbitrageCRA = 0) nbClub
                    FROM nomination n
                    JOIN disponible d ON d.Id_Disponible = n.Id_Disponible
                    JOIN ja           ON ja.Id_JA        = d.Id_JA
                    JOIN rencontre r  ON r.Id_Rencontre  = n.Id_Rencontre
                    WHERE r.Date <= CURDATE() AND r.Date >= '" . debutSaison() . "'
                    GROUP BY ja.Id_Club
                ) nm ON nm.Id_Club = c.Id_Club
                WHERE SUBSTRING(c.Id_Club, 3, 2) IN ($ph)
                ORDER BY c.Nom
            ");
            $stmt->execute($depts);
            $clubs = array_map(static function (array $r) use ($coefReg, $coefNat): array {
                $r['NbReg']  = (int) $r['NbReg'];
                $r['NbNat']  = (int) $r['NbNat'];
                $r['NbNom']  = (int) $r['NbNom'];
                $r['NbClub'] = (int) $r['NbClub'];
                $r['Quota']  = $r['NbNat'] * $coefNat + $r['NbReg'] * $coefReg;
                $r['Ecart']  = $r['NbNom'] - $r['Quota'];
                return $r;
            }, $stmt->fetchAll());

            // Libellés du filtre « Département » (EN26) : seulement les départements présents dans les clubs.
            $nomsDept = [];
            $nomsDeptPad = []; // clé = code sur 2 caractères, comme ja.CodeDept
            foreach (getDeptActifs() as $d) {
                $nomsDept[(int) $d['CodeDept']] = $d['nom'];
                $nomsDeptPad[str_pad((string) $d['CodeDept'], 2, '0', STR_PAD_LEFT)] = $d['nom'];
            }
            $deptsClubs = [];
            foreach ($clubs as $c) {
                $deptsClubs[$c['Dept']] = ['code' => $c['Dept'], 'nom' => $nomsDept[(int) $c['Dept']] ?? ''];
            }
            ksort($deptsClubs);

            return $this->response->setJSON([
                'ok'         => true,
                'rencontres' => $rencontres,
                'compteurs'  => $compteurs,
                'jaSans'     => $jaSans,
                'jaDefisc'   => $jaDefisc,
                'nomsDept'   => (object) $nomsDeptPad,
                'clubsRegionale' => $clubsRegionale,
                'clubs'      => $clubs,
                'deptsClubs' => array_values($deptsClubs),
                'coefReg'    => $coefReg,
                'coefNat'    => $coefNat,
            ]);
        } catch (\Throwable $e) {
            error_log('[NIJAC] EN26 : ' . $e->getMessage());

            return $this->response->setJSON(['ok' => false, 'err' => messageErreur($e, 'Erreur technique : statistiques indisponibles.')]);
        }
    }

    /**
     * Liste des nominations d'un JA (double-clic sur une ligne de « JA nominés »).
     * Même périmètre que le cartouche : JA d'un département actif de la ligue.
     */
    public function nominationsJa(): ResponseInterface
    {
        try {
            $idJa = (int) $this->request->getGet('id');
            if ($idJa <= 0) {
                return $this->response->setJSON(['ok' => false, 'err' => 'JA invalide.']);
            }

            $deptsLigue = array_map(
                static fn ($d) => str_pad((string) $d['CodeDept'], 2, '0', STR_PAD_LEFT),
                getDeptActifs()
            );
            $deptsLigue = $deptsLigue ?: [''];
            $phLigue    = implode(',', array_fill(0, count($deptsLigue), '?'));

            $pdo  = getPDO();
            $stmt = $pdo->prepare("
                SELECT ja.Nom, ja.Prenom, r.Journee, r.Date, r.Heure, r.Poule,
                       dv.Division AS DivisionCode, dv.Color AS DivisionColor,
                       ed.Nom AS NomDom, ee.Nom AS NomExt
                FROM nomination n
                JOIN disponible d ON d.Id_Disponible = n.Id_Disponible
                JOIN ja           ON ja.Id_JA        = d.Id_JA
                JOIN rencontre r  ON r.Id_Rencontre  = n.Id_Rencontre
                JOIN equipe ed    ON ed.Id_Equipe    = r.Id_EquipeDom
                JOIN division dv  ON dv.Division     = ed.Division
                LEFT JOIN equipe ee ON ee.Id_Equipe  = r.Id_EquipeExt
                WHERE ja.Id_JA = ? AND ja.CodeDept IN ($phLigue) AND r.Date >= '" . debutSaison() . "'
                ORDER BY r.Date, r.Heure, r.Id_Rencontre
            ");
            $stmt->execute(array_merge([$idJa], $deptsLigue));
            $lignes = $stmt->fetchAll();

            return $this->response->setJSON([
                'ok'      => true,
                'ja'      => $lignes ? trim($lignes[0]['Prenom'] . ' ' . $lignes[0]['Nom']) : '',
                'lignes'  => $lignes,
            ]);
        } catch (\Throwable $e) {
            error_log('[NIJAC] EN26 nominations JA : ' . $e->getMessage());

            return $this->response->setJSON(['ok' => false, 'err' => messageErreur($e, 'Erreur technique : nominations indisponibles.')]);
        }
    }
}

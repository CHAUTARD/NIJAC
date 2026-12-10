<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * NIJAC – Comptes EBP des JA (ED55).
 *
 * Renseignement du champ ja.NumCompteEBP : import d'un fichier CSV « balance
 * EBP » (rapprochement par nom), liste des JA sans compte, saisie manuelle, et
 * export CSV « n° EBP ; NOM Prénom ». Accessible Défiscalisateur + Administrateur
 * (menu E005, filtre "defiscauth"). Pas de Model : requêtes ponctuelles en raw
 * PDO comme le reste de cette famille d'écrans.
 */
class ComptaController extends BaseController
{
    public function __construct()
    {
        require_once __DIR__ . '/../../../config/db.php';
        require_once __DIR__ . '/../../../config/app_config.php';
        require_once __DIR__ . '/../../../config/helpers.php';   // barème kilométrique (export défiscalisation)
    }

    private function tryJson(\Closure $fn): ResponseInterface
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            error_log('[NIJAC] ED55 : ' . $e->getMessage());

            return $this->response->setJSON(['ok' => false, 'msg' => messageErreur($e, 'Erreur technique, voir le journal.')]);
        }
    }

    /** Normalise un « NOM Prénom » pour comparaison : sans accents, majuscules,
     *  tout séparateur → espace simple. */
    private function normNom(string $s): string
    {
        $s = str_replace(
            ['à','â','ä','ç','è','é','ê','ë','î','ï','ô','ö','ù','û','ü','ÿ','æ','œ',
             'À','Â','Ä','Ç','È','É','Ê','Ë','Î','Ï','Ô','Ö','Ù','Û','Ü','Ÿ','Æ','Œ'],
            ['A','A','A','C','E','E','E','E','I','I','O','O','U','U','U','Y','AE','OE',
             'A','A','A','C','E','E','E','E','I','I','O','O','U','U','U','Y','AE','OE'],
            $s
        );
        $s = mb_strtoupper($s, 'UTF-8');
        $s = preg_replace('/[^A-Z0-9]+/', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    /** Année civile des totaux : celle demandée, sinon l'année fiscale (config `annee_fiscale`). */
    private function anneeCivile(): int
    {
        return (int) $this->request->getGet('annee')
            ?: (int) getConfig('annee_fiscale', date('Y'))
            ?: (int) date('Y');
    }

    /**
     * Total de n.$col (Kilometre | Peage) des rencontres CRA de l'année civile du JA j, un seul
     * déplacement par jour comme EN17 / l'export d'EN28 : seule la 1re rencontre du jour qui porte
     * une valeur (heure la plus précoce, puis Id_Nomination) compte, les suivantes valent 0.
     */
    private function sqlTotalUneFoisParJour(string $col, int $annee): string
    {
        return "(SELECT COALESCE(SUM(n.$col), 0)
                   FROM nomination n
                   JOIN disponible d ON d.Id_Disponible = n.Id_Disponible
                   JOIN rencontre r ON r.Id_Rencontre = n.Id_Rencontre AND r.ArbitrageCRA = 1 AND YEAR(r.Date) = $annee
                  WHERE d.Id_JA = j.Id_JA
                    AND NOT EXISTS (
                        SELECT 1 FROM nomination n2
                        JOIN disponible d2 ON d2.Id_Disponible = n2.Id_Disponible
                        JOIN rencontre  r2 ON r2.Id_Rencontre  = n2.Id_Rencontre
                        WHERE d2.Id_JA = j.Id_JA AND r2.ArbitrageCRA = 1 AND r2.Date = r.Date AND n2.$col > 0
                          AND n2.Id_Nomination <> n.Id_Nomination
                          AND (COALESCE(r2.Heure, '00:00:00') < COALESCE(r.Heure, '00:00:00')
                               OR (COALESCE(r2.Heure, '00:00:00') = COALESCE(r.Heure, '00:00:00') AND n2.Id_Nomination < n.Id_Nomination))))";
    }

    /**
     * ED55 – Liste des JA du périmètre sans NumCompteEBP (ou tous si ?tous=1).
     * Pour les JA défiscalisés : total des kilomètres arbitrés (rencontres
     * de l'année civile `?annee`), puissance fiscale et énergie du véhicule.
     */
    public function jaSansCompte(): ResponseInterface
    {
        return $this->tryJson(function () {
            $pdo = getPDO();

            $where = '1 = 1';   // tous les JA, sans tenir compte du département
            if ($this->request->getGet('tous') !== '1') {
                $where .= " AND (j.NumCompteEBP IS NULL OR j.NumCompteEBP = '')";
            }

            $annee = $this->anneeCivile();   // entier : interpolé sans risque
            $stmt  = $pdo->prepare("
                SELECT
                    j.Id_JA, j.Nom, j.Prenom, j.CodeDept, j.JA1, j.JA2, j.JA3, j.JAN, j.JAI,
                    COALESCE(j.NumCompteEBP, '') AS NumCompteEBP,
                    j.Defiscalisation, j.PuissanceFiscale, j.VehiculeElectrique,
                    {$this->sqlTotalUneFoisParJour('Kilometre', $annee)} AS KmTotal,
                    {$this->sqlTotalUneFoisParJour('Peage', $annee)} AS PeageTotal
                FROM ja j
                WHERE $where
                ORDER BY j.Nom, j.Prenom
            ");
            $stmt->execute();

            // Total dû pour les nominations CRA = péages + km × taux (clé `frais_kilometrique`)
            $tauxKm = tauxKilometrique();
            $data   = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($data as &$r) {
                $r['TotalDu'] = round((float) $r['PeageTotal'] + (float) $r['KmTotal'] * $tauxKm, 2);
            }
            unset($r);

            return $this->response->setJSON(['ok' => true, 'data' => $data]);
        });
    }

    /**
     * ED55 – Mise à jour manuelle du NumCompteEBP d'un JA du périmètre.
     */
    public function majCompte(): ResponseInterface
    {
        return $this->tryJson(function () {
            $pdo = getPDO();

            $idJa      = (int) $this->request->getPost('id_ja');
            $numCompte = trim($this->request->getPost('num_compte') ?? '');
            if ($idJa <= 0) {
                return $this->response->setJSON(['ok' => false, 'msg' => 'JA invalide.']);
            }
            if (mb_strlen($numCompte) > 20) {
                return $this->response->setJSON(['ok' => false, 'msg' => 'Numéro de compte trop long (20 caractères max).']);
            }

            $stmt = $pdo->prepare("UPDATE ja SET NumCompteEBP = :n WHERE Id_JA = :id");
            $stmt->execute([':n' => ($numCompte === '' ? null : $numCompte), ':id' => $idJa]);

            return $this->response->setJSON([
                'ok'  => true,
                'msg' => $stmt->rowCount() ? 'Compte mis à jour.' : 'Aucune modification.',
            ]);
        });
    }

    /**
     * ED55 – Import d'un fichier CSV « balance EBP » : rapproche chaque ligne
     * (nom + prénom / n° de compte, ordre des 2 colonnes indifférent) avec un JA
     * du périmètre et renseigne NumCompteEBP. Renvoie le détail ligne à ligne.
     */
    public function importEbp(): ResponseInterface
    {
        return $this->tryJson(function () {
            $pdo = getPDO();

            if (empty($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
                return $this->response->setJSON(['ok' => false, 'msg' => 'Fichier CSV manquant ou illisible.']);
            }
            if (strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION)) !== 'csv') {
                return $this->response->setJSON(['ok' => false, 'msg' => 'Le fichier doit avoir l\'extension .csv.']);
            }

            $fh = fopen($_FILES['fichier']['tmp_name'], 'r');
            if ($fh === false) {
                return $this->response->setJSON(['ok' => false, 'msg' => 'Impossible de lire le fichier.']);
            }

            $firstLine = (string) fgets($fh);
            rewind($fh);
            $sep = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

            // Index des JA du périmètre : clé normalisée « NOM PRENOM » (et l'inverse) → Id_JA.
            $stmt = $pdo->prepare("SELECT Id_JA, Nom, Prenom, COALESCE(NumCompteEBP, '') AS NumCompteEBP FROM ja");
            $stmt->execute();
            $index   = [];
            $courant = [];
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $j) {
                $courant[$j['Id_JA']] = $j['NumCompteEBP'];
                foreach ([$j['Nom'] . ' ' . $j['Prenom'], $j['Prenom'] . ' ' . $j['Nom']] as $variante) {
                    $index[$this->normNom($variante)][$j['Id_JA']] = true;
                }
            }

            $upd       = $pdo->prepare('UPDATE ja SET NumCompteEBP = ? WHERE Id_JA = ?');
            $resultats = [];
            $nbMaj     = 0;

            // Transaction : un import interrompu en cours de fichier ne laisse pas une balance à moitié rapprochée.
            $pdo->beginTransaction();
            try {
                while (($row = fgetcsv($fh, 0, $sep)) !== false) {
                    if (count($row) < 2) {
                        continue;
                    }
                    $a = trim((string) $row[0]);
                    $b = trim((string) $row[1]);

                    // Repère la colonne « compte » (que des chiffres) et la colonne « nom ».
                    $aNum = ctype_digit(str_replace(' ', '', $a));
                    $bNum = ctype_digit(str_replace(' ', '', $b));
                    if ($aNum === $bNum) {
                        continue; // 0 ou 2 colonnes numériques → en-tête, sous-totaux, ligne vide…
                    }
                    [$compte, $nom] = $aNum ? [str_replace(' ', '', $a), $b] : [str_replace(' ', '', $b), $a];
                    // Export ED55 : prénom en 3e colonne (une colonne EBP chiffrée n'est jamais recollée).
                    $c = trim((string) ($row[2] ?? ''));
                    if ($aNum && $c !== '' && !preg_match('/\d/', $c)) {
                        $nom .= ' ' . $c;
                    }
                    if ($nom === '' || $compte === '' || strlen($compte) > 20) {
                        continue;
                    }

                    $ids = array_keys($index[$this->normNom($nom)] ?? []);

                    if (count($ids) === 0) {
                        $statut = 'introuvable';
                        $detail = 'Aucun JA du périmètre ne porte ce nom';
                    } elseif (count($ids) > 1) {
                        $statut = 'ambigu';
                        $detail = count($ids) . ' JA portent ce nom — non modifié';
                    } elseif ($courant[$ids[0]] === $compte) {
                        $statut = 'inchange';
                        $detail = 'Déjà renseigné';
                    } else {
                        $upd->execute([$compte, $ids[0]]);
                        $courant[$ids[0]] = $compte;
                        $statut = 'maj';
                        $detail = 'Compte renseigné';
                        $nbMaj++;
                    }

                    $resultats[] = ['nom' => $nom, 'compte' => $compte, 'statut' => $statut, 'detail' => $detail];
                }
                $pdo->commit();
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                fclose($fh);
                throw $e;
            }
            fclose($fh);

            return $this->response->setJSON([
                'ok'        => true,
                'nb_maj'    => $nbMaj,
                'nb_lignes' => count($resultats),
                'resultats' => $resultats,
            ]);
        });
    }

    public function index()
    {
        $u = $_SESSION['utilisateur'] ?? [];

        // Années présentes dans les rencontres + année fiscale (présélectionnée)
        $anneeDefaut = $this->anneeCivile();
        $annees      = getPDO()->query('SELECT DISTINCT YEAR(Date) FROM rencontre WHERE Date IS NOT NULL')
            ->fetchAll(\PDO::FETCH_COLUMN);
        $annees      = array_unique(array_map('intval', [...$annees, $anneeDefaut]));
        rsort($annees);

        return view('compta_index', [
            'annees'      => $annees,
            'anneeDefaut' => $anneeDefaut,
            'nomComplet'  => trim(($u['nom'] ?? '') . ' ' . ($u['prenom'] ?? '')),
            'departement' => $u['id_departement'] ?? '',
            'changeLogin' => !empty($u['change_login']),
            'isAdmin'     => !empty($u['is_admin']),
        ]);
    }

    /**
     * ED55 – Export CSV « compte;nom;prenom;… » des JA ayant des rencontres CRA de l'année
     * civile `?annee` du choix demandé (`?defisc=1` défiscalisées avec km > 0, défaut ; `0` non défiscalisées). Choix par rencontre = `nomination.Defiscalisation`
     * si les frais ont été saisis (DateSaisie), sinon `ja.Defiscalisation` (même règle qu'EN21).
     * Km et péages : un seul déplacement par jour comme EN17 (1re rencontre CRA du jour qui en porte),
     * puis seules les rencontres du choix demandé sont cumulées. Montant = km × `frais_kilometrique`
     * (sans défiscalisation) ou barème fiscal montantBaremeKilometrique() selon CV / énergie comme ED51 (défiscalisation, vide si CV absente),
     * Indemnité = nb × `indemnite_forfaitaire` (export sans défiscalisation seulement : ni colonne ni total en défiscalisation). Réimportable par importEbp() (nom + prénom recollés).
     */
    public function exportCsv(): ResponseInterface
    {
        return $this->tryJson(function () {
            $pdo = getPDO();

            $annee = $this->anneeCivile();   // entier : interpolé sans risque
            $jour  = date('Y-m-d');          // format fixe : interpolé sans risque
            $stmt  = $pdo->prepare("
                SELECT j.Id_JA, COALESCE(j.NumCompteEBP, '') AS NumCompteEBP, j.Nom, j.Prenom, j.PuissanceFiscale, j.VehiculeElectrique, r.Date,
                       COALESCE(n.Kilometre, 0) AS Kilometre, COALESCE(n.Peage, 0) AS Peage,
                       CASE WHEN n.DateSaisie IS NOT NULL AND n.DateSaisie <> '0000-00-00' THEN n.Defiscalisation ELSE j.Defiscalisation END AS Defisc
                FROM nomination n
                JOIN disponible d ON d.Id_Disponible = n.Id_Disponible
                JOIN ja j         ON j.Id_JA = d.Id_JA
                JOIN rencontre r  ON r.Id_Rencontre = n.Id_Rencontre AND r.ArbitrageCRA = 1 AND YEAR(r.Date) = $annee
                                 AND r.Date <= '$jour'   -- rencontres passées seulement, comme EN17
                ORDER BY j.Nom, j.Prenom, j.Id_JA, r.Date, COALESCE(r.Heure, '00:00:00'), n.Id_Nomination
            ");
            $stmt->execute();

            $avecDefisc = $this->request->getGet('defisc') === '0' ? 0 : 1;
            $tauxKm    = tauxKilometrique();
            $indemnite = indemniteForfaitaire();
            $parJa     = [];
            $vus       = [];   // [Id_JA|date|col] => true : km / péage déjà comptés ce jour-là
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $id = $r['Id_JA'];
                foreach (['Kilometre', 'Peage'] as $col) {
                    $cle = "$id|{$r['Date']}|$col";
                    if ((float) $r[$col] > 0) {
                        if (isset($vus[$cle])) { $r[$col] = 0; } else { $vus[$cle] = true; }
                    }
                }
                $parJa[$id] ??= ['compte' => $r['NumCompteEBP'], 'nom' => $r['Nom'], 'prenom' => $r['Prenom'],
                                'cv' => $r['PuissanceFiscale'], 'elec' => (int) $r['VehiculeElectrique'], 'nb' => 0, 'km' => 0, 'peage' => 0.0,
                                'nbAutre' => 0];
                if ((int) $r['Defisc'] !== $avecDefisc) {
                    $parJa[$id]['nbAutre']++;   // export sans défisc : arbitrages défiscalisés → ligne « Indemnités défisc. »
                    continue;
                }
                $parJa[$id]['nb']++;
                $parJa[$id]['km']    += (int) $r['Kilometre'];
                $parJa[$id]['peage'] += (float) $r['Peage'];
            }

            // Nom / prénom : sans ; ni saut de ligne (colonnes décalées) et neutralisés contre les formules Excel ;
            // l'apostrophe éventuelle est sans effet sur le ré-import (normNom() ne garde que A-Z0-9).
            $txt    = static fn ($v) => csvSafe(str_replace([';', "\r", "\n"], [',', ' ', ' '], (string) $v));
            $eur    = static fn (float $v) => number_format($v, 2, ',', '');
            // Défiscalisation : CV / Énergie, montant km au barème fiscal (comme ED51), pas d'indemnité (ni colonne ni total).
            $bareme = $avecDefisc ? chargerBaremeKilometrique($pdo) : null;
            // Sans défisc : colonne Type, ligne « Frais » (rencontres non défiscalisées) puis, pour un JA ayant aussi des
            // rencontres défiscalisées, ligne « Indemnités défisc. » (leur nombre et leur indemnité, km / péages à 0 :
            // les km de ces rencontres sont dans l'export Défisc).
            $lignes = ["compte;nom;prénom;" . ($avecDefisc ? '' : 'Type;') . "Nombre d'arbitrages;Km;" . ($avecDefisc ? 'CV;Énergie;' : '') . 'Montant km;Péage;' . ($avecDefisc ? '' : 'Indemnité;') . 'Total'];
            foreach ($parJa as $j) {
                $ident = [$j['compte'], $txt(mb_strtoupper($j['nom'] ?? '', 'UTF-8')), $txt(trim($j['prenom'] ?? ''))];
                if (!$avecDefisc && $j['nb'] > 0) {
                    $montant  = round($j['km'] * $tauxKm, 2);
                    $indem    = round($j['nb'] * $indemnite, 2);
                    $lignes[] = implode(';', array_merge($ident, ['Frais', $j['nb'], $j['km'], $eur($montant), $eur($j['peage']), $eur($indem), $eur($montant + $j['peage'] + $indem)]));
                }
                if (!$avecDefisc && $j['nbAutre'] > 0) {
                    $indem    = round($j['nbAutre'] * $indemnite, 2);
                    $lignes[] = implode(';', array_merge($ident, ['Indemnités défisc.', $j['nbAutre'], 0, $eur(0), $eur(0), $eur($indem), $eur($indem)]));
                }
                if (!$avecDefisc || $j['nb'] === 0 || $j['km'] <= 0) {   // défiscalisation = abandon de frais km
                    continue;
                }
                $cv      = $j['cv'] !== null && $j['cv'] !== '' ? (int) $j['cv'] : null;
                // Barème : null si CV non renseignée ou hors barème → montant et total laissés vides (à compléter)
                $montant = montantBaremeKilometrique($bareme, $cv, (float) $j['km'], (bool) $j['elec']);
                $lignes[] = implode(';', array_merge(
                    $ident, [$j['nb'], $j['km'], $cv ?? '', $j['elec'] ? 'Élec.' : 'Therm.'],
                    [$montant === null ? '' : $eur($montant), $eur($j['peage'])],
                    [$montant === null ? '' : $eur($montant + $j['peage'])]
                ));
            }

            return $this->response->setJSON(['ok' => true, 'csv' => implode("\n", $lignes)]);
        });
    }
}

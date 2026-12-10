<?php

namespace App\Controllers;

/**
 * EA80 – Arbitrage club avec kilomètres (menu E002, onglet DBA : filtre `adminauth` + login CHAUTARD
 * vérifié ici, comme l'onglet, sans TOTP ; lecture seule).
 * Liste les nominations sur une rencontre en arbitrage Club (`rencontre.ArbitrageCRA = 0`)
 * qui portent des km ou un péage : ces frais ne sont remboursés ni par EN17 ni par ED55,
 * il faut soit passer la rencontre en arbitrage CRA (EN23), soit remettre les frais à 0 (EN28).
 */
class ArbitrageClubKmController extends BaseController
{
    public function __construct()
    {
        require_once __DIR__ . '/../../../config/db.php';
        require_once __DIR__ . '/../../../config/app_config.php';
    }

    public function index()
    {
        $u = $_SESSION['utilisateur'] ?? [];
        if (($u['login'] ?? '') !== 'CHAUTARD') {
            return redirect()->to(site_url('admin-menu'));
        }

        $lignes = getPDO()->query("
            SELECT ja.Id_JA, ja.Nom, ja.Prenom, r.Id_Rencontre, r.Date, ed.Division,
                   ed.Nom AS Dom, ee.Nom AS Ext, n.Kilometre, n.Peage
            FROM nomination n
            JOIN disponible d ON d.Id_Disponible = n.Id_Disponible
            JOIN ja           ON ja.Id_JA        = d.Id_JA
            JOIN rencontre r  ON r.Id_Rencontre  = n.Id_Rencontre
            JOIN equipe ed    ON ed.Id_Equipe    = r.Id_EquipeDom
            JOIN equipe ee    ON ee.Id_Equipe    = r.Id_EquipeExt
            WHERE r.ArbitrageCRA = 0 AND (n.Kilometre > 0 OR n.Peage > 0)
            ORDER BY r.Date DESC, ja.Nom, ja.Prenom
        ")->fetchAll(\PDO::FETCH_ASSOC);

        return view('arbitrage_club_km_index', [
            'nomComplet'  => trim(($u['nom'] ?? '') . ' ' . ($u['prenom'] ?? '')),
            'departement' => $u['id_departement'] ?? '',
            'lignes'      => $lignes,
            'tauxKm'      => tauxKilometrique(),
            'indemnite'   => indemniteForfaitaire(),
        ]);
    }
}

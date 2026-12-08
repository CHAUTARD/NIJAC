<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * NIJAC – Degrés Juge-Arbitre (EA95).
 *
 * CRUD de la table de référence JugeArbitre (créée et seedée par
 * initTableConfiguration()). Accès depuis E002 (Gestion des tables), filtre
 * "adminauth" (Administrateur) sur toutes les routes. Raw PDO, pas de Model.
 *
 * La clé Id_JugeArbitre (le « Code ») correspond à une colonne TINYINT de `ja` (JA1, JA2, JA3, JAN, JAI) :
 * il n'est saisissable qu'en création, et la suppression est refusée si au
 * moins un JA a cette colonne à 1.
 */
class CraJugeArbitreController extends BaseController
{
    public function __construct()
    {
        require_once __DIR__ . '/../../../config/db.php';
        require_once __DIR__ . '/../../../config/app_config.php';
    }

    public function index()
    {
        $u = $_SESSION['utilisateur'] ?? [];

        return view('cra_juge_arbitre_index', [
            'nomComplet'  => trim(($u['nom'] ?? '') . ' ' . ($u['prenom'] ?? '')),
            'departement' => $u['id_departement'] ?? '',
        ]);
    }

    public function data(): ResponseInterface
    {
        $rows = getPDO()->query('SELECT Id_JugeArbitre, Libelle, Description FROM JugeArbitre ORDER BY Id_JugeArbitre')
            ->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['NbJa'] = $this->nbJa($r['Id_JugeArbitre']);   // > 0 : corbeille désactivée
        }
        unset($r);

        return $this->response->setJSON(['ok' => true, 'data' => $rows]);
    }

    public function store(): ResponseInterface
    {
        $in   = $this->request->getPost();
        $code = trim((string) ($in['code'] ?? ''));

        if ($code === '') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Code, libellé et description sont obligatoires.']);
        }
        // Le code est la clé, reprise dans l'URL : lettres et chiffres seulement.
        if (!preg_match('/^[A-Za-z0-9]{3}$/D', $code)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Le code doit faire exactement 3 lettres ou chiffres.']);
        }
        $doublon = getPDO()->prepare('SELECT 1 FROM JugeArbitre WHERE UPPER(Id_JugeArbitre) = UPPER(?)');
        $doublon->execute([$code]);
        if ($doublon->fetchColumn()) {
            return $this->response->setJSON(['ok' => false, 'msg' => "Le code $code existe déjà."]);
        }

        [$f, $err] = $this->valider($in);
        if ($err) {
            return $this->response->setJSON(['ok' => false, 'msg' => $err]);
        }

        getPDO()->prepare('INSERT INTO JugeArbitre (Id_JugeArbitre, Libelle, Description) VALUES (?, ?, ?)')
            ->execute([$code, ...$f]);

        return $this->response->setJSON(['ok' => true, 'msg' => 'Degré créé.', 'id' => $code]);
    }

    public function update($id = null): ResponseInterface
    {
        $id = (string) $id;
        $existe = getPDO()->prepare('SELECT 1 FROM JugeArbitre WHERE Id_JugeArbitre = ?');
        $existe->execute([$id]);
        if (!$existe->fetchColumn()) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Degré introuvable.']);
        }

        // Code (la clé) ignoré : non modifiable (colonne de `ja`).
        [$f, $err] = $this->valider($this->request->getRawInput());
        if ($err) {
            return $this->response->setJSON(['ok' => false, 'msg' => $err]);
        }

        getPDO()->prepare('UPDATE JugeArbitre SET Libelle = ?, Description = ? WHERE Id_JugeArbitre = ?')
            ->execute([...$f, $id]);

        return $this->response->setJSON(['ok' => true, 'msg' => 'Degré mis à jour.', 'id' => $id]);
    }

    public function delete($id = null): ResponseInterface
    {
        $pdo  = getPDO();
        $stmt = $pdo->prepare('SELECT Id_JugeArbitre FROM JugeArbitre WHERE Id_JugeArbitre = ?');
        $stmt->execute([(string) $id]);
        $code = $stmt->fetchColumn();
        if ($code === false) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Degré introuvable.']);
        }

        // Table pas encore migrée (Id numérique) : l'usage ne peut pas être vérifié, on refuse.
        if (!preg_match('/^[A-Za-z0-9]{3}$/D', $code)) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Suppression impossible : chargez d\'abord EA98.']);
        }
        if ($nb = $this->nbJa($code)) {
            return $this->response->setJSON(['ok' => false,
                'msg' => "Suppression impossible : le degré $code est attribué à $nb JA."]);
        }

        $pdo->prepare('DELETE FROM JugeArbitre WHERE Id_JugeArbitre = ?')->execute([$code]);

        return $this->response->setJSON(['ok' => true, 'msg' => 'Degré supprimé.']);
    }

    /** Nombre de JA ayant la colonne `ja` du même nom que le code à 1 (0 si aucune colonne). */
    private function nbJa(string $code): int
    {
        // Nom de colonne repris d'information_schema (jamais de la saisie) et restreint à [A-Za-z0-9_].
        $col = getPDO()->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'ja\' AND COLUMN_NAME = ?');
        $col->execute([$code]);
        $colonne = $col->fetchColumn();

        return $colonne !== false && preg_match('/^\w+$/', $colonne)
            ? (int) getPDO()->query("SELECT COUNT(*) FROM ja WHERE `$colonne` = 1")->fetchColumn()
            : 0;
    }

    /**
     * Valide Libellé et Description. Retourne [[libelle, description], message d'erreur ou null].
     */
    private function valider(array $in): array
    {
        $libelle     = trim((string) ($in['libelle'] ?? ''));
        $description = trim((string) ($in['description'] ?? ''));

        if ($libelle === '' || $description === '') {
            return [null, 'Code, libellé et description sont obligatoires.'];
        }
        if (mb_strlen($libelle) > 26) {
            return [null, 'Libellé trop long (26 car. max).'];
        }

        return [[$libelle, $description], null];
    }
}

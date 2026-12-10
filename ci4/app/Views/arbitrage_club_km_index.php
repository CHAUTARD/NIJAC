<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>NIJAC – Arbitrage club avec kilomètres (EA80)</title>
    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac-chrome.css') ?>">
    <style>
        body { display: flex; flex-direction: column; min-height: 100vh; }
        main { flex: 1; padding: 1rem; }
        .table td.num, .table th.num { text-align: right; font-variant-numeric: tabular-nums; }
    </style>
</head>
<body>

<?= view('partials/page_header', [
    'phIcon' => 'car-front-fill', 'phTitle' => 'Arbitrage club avec kilomètres', 'phCode' => 'EA80',
    'phCrumbLabel' => 'Admin', 'phCrumbUrl' => site_url('admin-menu') . '#tab-dba', 'phBackUrl' => site_url('admin-menu') . '#tab-dba',
]) ?>

<?= view('partials/toolbar', ['tbNomComplet' => $nomComplet, 'tbDepartement' => $departement, 'tbShowPwdWarning' => false]) ?>

<main>
    <p class="text-muted small mb-2">
        Nominations sur une rencontre en arbitrage Club avec des km ou un péage saisis : ces frais ne sont remboursés
        ni dans EN17 ni dans ED55. Passer la rencontre en arbitrage CRA (EN23) ou remettre les frais à 0 (EN28).
    </p>
    <?php if (!$lignes): ?>
    <div class="alert alert-success py-2"><i class="bi bi-check-circle me-1"></i>Aucun arbitrage club avec kilomètres.</div>
    <?php else: ?>
    <table class="table table-sm table-hover table-bordered align-middle" style="width:auto;">
        <thead class="table-primary">
            <tr>
                <th>Date</th><th>JA</th><th>Licence</th><th>Rencontre</th><th>N°</th><th>Division</th>
                <th class="num">Km</th><th class="num" title="Km × frais kilométrique (EA91)">Montant km (€)</th><th class="num">Péage (€)</th>
                <th class="num" title="indemnite_forfaitaire (EA91)">Indemnité (€)</th>
                <th class="num" title="Montant km + péage + indemnité">Total (€)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= esc(date('d/m/Y', strtotime($l['Date']))) ?></td>
                <td><strong><?= esc($l['Nom']) ?></strong> <?= esc($l['Prenom']) ?></td>
                <td><?= esc($l['Id_JA']) ?></td>
                <td><?= esc($l['Dom']) ?> – <?= esc($l['Ext']) ?></td>
                <td><?= esc($l['Id_Rencontre']) ?></td>
                <td><?= esc($l['Division']) ?></td>
                <td class="num"><?= (int) $l['Kilometre'] ?></td>
                <td class="num"><?= number_format((float) $l['Kilometre'] * $tauxKm, 2, ',', '') ?></td>
                <td class="num"><?= number_format((float) $l['Peage'], 2, ',', '') ?></td>
                <?php $frais = (float) $l['Kilometre'] * $tauxKm + (float) $l['Peage']; ?>
                <td class="num"><?= number_format($indemnite, 2, ',', '') ?></td>
                <td class="num"><strong><?= number_format($frais + $indemnite, 2, ',', '') ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</main>

<?= view('partials/page_footer', ['pfStatusAlign' => 'left']) ?>

<script src="<?= base_url('asset/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('asset/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-csrf.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-toast.js') ?>"></script>
<?= view('partials/alerte_parametres_frais') ?>
</body>
</html>

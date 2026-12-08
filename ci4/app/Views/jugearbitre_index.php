<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>NIJAC – Juges-Arbitres (EN11)</title>

    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac-chrome.css') ?>">

    <style>
        :root { --ph-bg: #2e7d32; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f0f4fa;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }


        /* Cartouches statistiques : contenu centré (EN11 uniquement) */
        #stat-cards .stat-card { text-align: center; }

        /* ── MenuStrip ── */
        #menu-strip {
            --strip-bg: #f8fafc;      /* fond du bandeau → encoche des .combo-field */
            display: flex;
            align-items: center;
            gap: .5rem;
            padding: .35rem .75rem;
            background: #f8fafc;
            border-bottom: 1px solid #dde5f0;
            flex-shrink: 0;
        }

        /* ── Grille ── */
        #grid-wrapper { flex: 1; overflow: auto; }

        #tbl-ja {
            width: 100%;
            font-size: .83rem;
            border-collapse: collapse;
            min-width: 1000px;
        }

        #tbl-ja thead th {
            background: #e8eef7;
            border: 1px solid #c8d4e8;
            padding: .35rem .5rem;
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 1;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
            user-select: none;
        }
        #tbl-ja thead th:hover { background: #d4dff0; }
        #tbl-ja thead th .sort-icon { margin-left: .3rem; opacity: .4; font-size: .75rem; }
        #tbl-ja thead th.sort-asc  .sort-icon::after { content: '▲'; opacity: 1; }
        #tbl-ja thead th.sort-desc .sort-icon::after { content: '▼'; opacity: 1; }
        #tbl-ja thead th:not(.sort-asc):not(.sort-desc) .sort-icon::after { content: '⇅'; }

        /* Mot du header de la colonne clé primaire (N° JA = Id_JA), pas le fond —
           même orange que les autres écrans liste/édition. */
        #tbl-ja thead th.th-pk { color: #e65100; }

        #tbl-ja tbody tr { border-bottom: 1px solid #e0e8f0; }
        #tbl-ja tbody tr:hover   { background: #dce8f8; }
        #tbl-ja tbody tr.selected { background: #b8d0f0 !important; }
        #tbl-ja tbody td { border: 1px solid #e0e8f0; padding: 0; }

        .cell-inner {
            display: block;
            padding: .28rem .45rem;
            min-height: 28px;
            outline: none;
            white-space: nowrap;
            overflow: hidden;
        }
        td.col-readonly { background: #f0f4fa; }
        td.col-readonly .cell-inner { color: #6b7280; font-style: italic; }
        td[data-field="codedept"] .cell-inner { text-align: center; }

        /* Actif badge */
        .badge-actif     { background: #d1fae5; color: #065f46; border-radius: 10px; padding: .1rem .45rem; font-size: .75rem; font-weight: 600; }
        .badge-inactif   { background: #fee2e2; color: #991b1b; border-radius: 10px; padding: .1rem .45rem; font-size: .75rem; font-weight: 600; }
        /* Colonnes grades JA1/JA2/JA3/JAN/JAI : étroites, teinte commune pour les regrouper */
        #tbl-ja thead th.col-grade { text-align: center; padding-left: .2rem; padding-right: .2rem; color: #1e3a8a; }
        #tbl-ja tbody td.col-grade { background-color: rgba(30, 58, 138, .05); } /* translucide : survol / sélection de ligne restent visibles */
        .grade-non { color: #c4c9d2; }

        /* ── Toggle Tous / Actifs (aligné sur les comboboxes) ── */
        #toggle-actif {
            display: inline-flex; align-items: stretch;
            height: 2.15rem; margin-top: .6rem; box-sizing: border-box;
            border: 1.5px solid #d3dae6;
            border-radius: 999px;
            overflow: hidden;
            font-size: .82rem;
        }
        #toggle-actif button {
            display: inline-flex; align-items: center; white-space: nowrap;
            padding: 0 .8rem;
            border: none;
            background: #fff;
            cursor: pointer;
            color: #374151; font-weight: 600;
            transition: background .15s, color .15s;
        }
        #toggle-actif button:hover { background: #e8eef7; }
        #toggle-actif button.active {
            background: #1a3a6b;
            color: #fff;
            font-weight: 600;
        }
        #btn-erreurs-cp { color: #92400e; }
        #btn-erreurs-cp:hover { background: #fef3c7; }
        #btn-erreurs-cp.active { background: #d97706; color: #fff; }

        /* ── Menu déroulant style Windows ── */
        .win-menu-wrap { position: relative; }
        .win-menu-btn {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .25rem .75rem;
            background: #fff;
            border: 1px solid #c8d4e8;
            border-radius: 4px;
            font-size: .83rem;
            cursor: pointer;
            white-space: nowrap;
            color: #212529;
            user-select: none;
        }
        .win-menu-btn:hover,
        .win-menu-btn.open { background: #e8eef7; border-color: #a0b4d0; }
        .win-menu-btn i.caret { font-size: .7rem; margin-left: .15rem; }
        .win-menu-drop {
            display: none;
            position: absolute;
            top: calc(100% + 2px);
            left: 0;
            min-width: 230px;
            background: #fff;
            border: 1px solid #c8d4e8;
            border-radius: 4px;
            box-shadow: 2px 4px 12px rgba(0,0,0,.15);
            z-index: 9000;
            padding: .25rem 0;
        }
        .win-menu-drop.open { display: block; }
        .win-menu-drop .drop-item {
            display: flex;
            align-items: center;
            gap: .55rem;
            padding: .35rem 1rem;
            font-size: .84rem;
            color: #212529;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
            background: none;
            border: none;
            width: 100%;
            text-align: left;
        }
        .win-menu-drop .drop-item:hover { background: #e8eef7; color: #1a3a6b; }
        .win-menu-drop .drop-item i { font-size: 1rem; width: 1.1rem; text-align: center; }
        .win-menu-drop .drop-sep { border: none; border-top: 1px solid #dee2e6; margin: .25rem 0; }
        .win-menu-drop .drop-item.green { color: #1a6b2b; font-weight: 600; }
        .win-menu-drop .drop-item.green:hover { background: #d1fae5; }

        /* ── Menu « Colonnes » : ligne avec flèches de réordonnancement ── */
        #menu-colonnes-list { min-width: 300px; }
        #menu-colonnes-list .mc-row { display: flex; align-items: center; gap: .25rem; }
        #menu-colonnes-list .mc-row > label { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; }
        #menu-colonnes-list .mc-move {
            border: 1px solid #c8d4e8; background: #fff; color: #1a3a6b;
            width: 1.5rem; height: 1.5rem; line-height: 1; font-size: .7rem;
            border-radius: 4px; cursor: pointer; padding: 0; flex-shrink: 0;
        }
        #menu-colonnes-list .mc-move:hover:not(:disabled) { background: #e8eef7; }
        #menu-colonnes-list .mc-move:disabled { opacity: .3; cursor: default; }
    </style>

    <link rel="stylesheet" href="<?= base_url('asset/css/nijac-skin.css') ?>">
    <script src="<?= base_url('asset/js/nijac-utils.js') ?>"></script>
</head>
<body>

<?= view('partials/page_header', [
    'phIcon' => 'grid-3x3-gap-fill', 'phTitle' => 'Gestion des Juges-Arbitres', 'phCode' => 'EN11',
    'phCrumbLabel' => 'Nominateur', 'phCrumbUrl' => site_url('nominateur-menu'), 'phBackUrl' => site_url('nominateur-menu'),
    'phCrumbColor' => '#d0f0d0', 'phBadgeColor' => '#d0f0d0',
]) ?>

<?= view('partials/toolbar', ['tbNomComplet' => $nomComplet, 'tbDepartement' => $departement, 'tbId' => 'toolbar-user']) ?>

<!-- Cartes statistiques (EN11) -->
<div id="toolbar">
    <span style="flex:1"></span>
    <div id="stat-cards">
        <div class="stat-card">
            <div class="sc-label">Juges-arbitres actifs</div>
            <div class="sc-value" id="sc-actifs">—</div>
            <div class="sc-sub" id="sc-actifs-sub">&nbsp;</div>
        </div>
        <div class="stat-card">
            <div class="sc-label">Clubs représentés</div>
            <div class="sc-value" id="sc-clubs">—</div>
            <div class="sc-sub" id="sc-clubs-sub">&nbsp;</div>
        </div>
        <div class="stat-card sc-alert">
            <div class="sc-label">Anomalies CP/Ville</div>
            <div class="sc-value" id="sc-anomalies">—</div>
            <div class="sc-sub">à corriger</div>
        </div>
    </div>
</div>

<!-- Input file caché pour import XLSX JA -->
<input type="file" id="file-input-ebp" accept=".csv,text/csv" style="display:none">

<!-- Ajouter 1 JA depuis le fichier 102 : saisie du n° de licence, puis confirmation -->
<div class="modal fade" id="modal-un-ja" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title"><i class="bi bi-person-plus me-1"></i>Ajouter 1 JA depuis le fichier FFTT (102_*.csv)</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body">
        <div id="un-etape-saisie">
          <label for="un-licence" class="form-label fw-semibold small">N° de licence du JA</label>
          <input type="text" class="form-control mb-2" id="un-licence" inputmode="numeric" maxlength="12" autocomplete="off">
          <label for="un-fichier" class="form-label fw-semibold small">Fichier 102_*.csv</label>
          <input type="file" class="form-control" id="un-fichier" accept=".csv,.txt">
        </div>
        <div id="un-etape-confirm" style="display:none"></div>
        <div id="un-msg" class="small mt-2"></div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn-un-chercher"><i class="bi bi-search me-1"></i>Rechercher</button>
        <button type="button" class="btn btn-success btn-sm" id="btn-un-confirmer" style="display:none"><i class="bi bi-check-lg me-1"></i>Confirmer l'ajout</button>
      </div>
    </div>
  </div>
</div>

<!-- Spinner -->
<?= view('partials/spinner_overlay') ?>

<!-- MenuStrip -->
<div id="menu-strip">
    <!-- Menu déroulant style Windows -->
    <div class="win-menu-wrap">
        <button class="win-menu-btn" id="win-menu-trigger">
            <i class="bi bi-grid-3x3-gap-fill"></i>Actions
            <i class="bi bi-chevron-down caret"></i>
        </button>
        <div class="win-menu-drop" id="win-menu-drop">
            <button class="drop-item" id="btn-importer-un">
                <i class="bi bi-person-plus"></i>Ajouter 1 JA depuis fichier FFTT (102_*.csv)
            </button>
            <button class="drop-item" id="btn-import-ebp">
                <i class="bi bi-file-earmark-text"></i>Importer numéros de compte EBP (CSV)
            </button>
            <hr class="drop-sep">
            <button class="drop-item green" id="btn-nouveau-ja">
                <i class="bi bi-person-plus-fill"></i>Nouveau JA
            </button>
            <a class="drop-item" href="https://www.dcode.fr/code-postal&v5" target="_blank">
                <i class="bi bi-globe2"></i>dCode code-postal
            </a>
        </div>
    </div>
    <div id="toggle-actif" style="margin-left:.5rem">
        <button id="btn-tous" class="active">Tous</button>
        <button id="btn-erreurs-cp">⚠ Erreurs CP/Ville</button>
    </div>
    <span class="count-badge" id="lbl-count">0 JA</span>
    <span style="flex:1"></span>
    <span class="combo-field">
        <details id="menu-colonnes">
            <summary id="menu-colonnes-resume">Colonnes</summary>
            <div id="menu-colonnes-list"></div>
        </details>
    </span>
    <span style="flex:1"></span>
    <span class="combo-field">
        <label for="sel-dept">Département</label>
        <select id="sel-dept">
            <option value="">Tous les départements</option>
            <?php foreach ($deptActifs as $d): ?>
            <option value="<?= (int) $d['CodeDept'] ?>" <?= ((string) (int) $d['CodeDept'] === (string) (int) $deptUser) ? 'selected' : '' ?>><?= (int) $d['CodeDept'] ?> — <?= esc($d['nom']) ?></option>
            <?php endforeach; ?>
            <?php if ($deptLimitrophes): ?>
            <option disabled>── Limitrophes ──</option>
            <?php foreach ($deptLimitrophes as $d): ?>
            <option value="<?= (int) $d['CodeDept'] ?>" <?= ((string) (int) $d['CodeDept'] === (string) (int) $deptUser) ? 'selected' : '' ?>><?= (int) $d['CodeDept'] ?> — <?= esc($d['nom']) ?> (<?= esc($d['region']) ?>)</option>
            <?php endforeach; ?>
            <?php endif; ?>
        </select>
    </span>
    <span class="combo-field">
        <label for="sel-grade">Grade</label>
        <select id="sel-grade">
            <option value="">Tous les JA</option>
            <option value="tousja">Tous</option>
            <?php foreach (['ja1' => 'JA1', 'ja2' => 'JA2', 'ja3' => 'JA3', 'jan' => 'JAN', 'jai' => 'JAI'] as $cleG => $codeG): ?>
            <option value="<?= $cleG ?>"><?= $codeG ?></option>
            <?php endforeach; ?>
            <option value="aucun">Aucun grade</option>
        </select>
    </span>
    <span class="combo-field">
        <label for="sel-perimetre">Périmètre</label>
        <select id="sel-perimetre">
            <option value="1">Région uniquement</option>
            <option value="0">Tous les JA</option>
        </select>
    </span>
    <span class="combo-field">
        <label for="search-input">Recherche</label>
        <input type="search" id="search-input" placeholder="JA, club, ville…">
    </span>
</div>

<!-- Grille -->
<div id="grid-wrapper">
    <table id="tbl-ja">
        <thead>
            <tr>
                <th class="th-pk" style="width:70px"  data-field="id">N° JA<span class="sort-icon"></span></th>
                <th style="width:160px" data-field="nom">Nom<span class="sort-icon"></span></th>
                <th style="width:140px" data-field="prenom">Prénom<span class="sort-icon"></span></th>
                <th style="width:210px" data-field="email">Email<span class="sort-icon"></span></th>
                <th style="width:120px" data-field="telephone">Téléphone<span class="sort-icon"></span></th>
                <th style="width:44px" data-field="type_licence" title="Type de licence : D = Dirigeant, C = Compétition, L = Loisir, E = Évènementielle">Typ<span class="sort-icon"></span></th>
                <?php foreach (['ja1' => 'JA1', 'ja2' => 'JA2', 'ja3' => 'JA3', 'jan' => 'JAN', 'jai' => 'JAI'] as $cleG => $codeG): ?>
                <th style="width:44px" class="col-grade" data-field="<?= $cleG ?>" title="<?= esc($gradesLibelles[$codeG] ?? $codeG) ?>"><?= $codeG ?><span class="sort-icon"></span></th>
                <?php endforeach; ?>
                <th style="width:100px;display:none" data-field="date_validation_fftt">Date Validation<span class="sort-icon"></span></th>
                <th style="width:75px"  data-field="id_club">N° Club<span class="sort-icon"></span></th>
                <th style="width:200px" data-field="nom_club">Nom du club<span class="sort-icon"></span></th>
                <th style="width:65px"  data-field="codedept">Exerce<span class="sort-icon"></span></th>
                <th style="width:90px;display:none"  data-field="defiscalisation">Défiscalisation<span class="sort-icon"></span></th>
                <th style="width:85px;display:none"  data-field="nationale">Nationale<span class="sort-icon"></span></th>
                <th style="width:110px;display:none" data-field="num_compte_ebp">Cpte EBP<span class="sort-icon"></span></th>
                <th style="width:95px;display:none"  data-field="arbitre_autres_depts">Arb. autres dépts<span class="sort-icon"></span></th>
                <th style="width:120px;display:none" data-field="depts_arbitrage">Dépts arbitrage<span class="sort-icon"></span></th>
                <th style="width:75px"  data-field="cp">CP<span class="sort-icon"></span></th>
                <th style="width:160px" data-field="ville">Ville<span class="sort-icon"></span></th>
                <th style="width:75px"  class="no-sort">Lien dispo</th>
            </tr>
        </thead>
        <tbody id="tbody-grille">
            <tr><td colspan="23" class="text-center text-muted py-3">Chargement…</td></tr>
        </tbody>
    </table>
</div>

<!-- Pied de page : recopié de includes/footer.php (setStatus() écrit dans #status-bar) -->
<?= view('partials/page_footer', [
    'pfStatusText' => 'Prêt. — Double-cliquez sur une ligne pour la modifier.',
    'pfStatusAlign' => 'left',
]) ?>

<!-- Modale rapport import EBP -->
<div class="modal fade" id="modal-import-ebp" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header py-2" style="background:#1a3a6b;color:#fff;">
        <h6 class="modal-title mb-0"><i class="bi bi-file-earmark-text me-1"></i>Import numéros de compte EBP</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="ebp-resume" class="mb-2" style="font-size:.9rem;"></div>
        <div id="ebp-echecs-bloc" style="display:none;">
          <div class="fw-semibold text-danger mb-1" style="font-size:.85rem;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>Lignes non traitées :
          </div>
          <table class="table table-sm table-bordered mb-2" style="font-size:.82rem;">
            <thead class="table-danger">
              <tr><th>#</th><th>Nom / Prénom (CSV)</th><th>Raison</th></tr>
            </thead>
            <tbody id="ebp-echecs-body"></tbody>
          </table>
          <button class="btn btn-sm btn-outline-secondary" id="btn-ebp-telecharger">
            <i class="bi bi-download me-1"></i>Télécharger le rapport CSV
          </button>
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<!-- Modale Nouveau JA -->
<div class="modal fade" id="modal-nouveau-ja" tabindex="-1" aria-labelledby="modal-nouveau-ja-titre" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background:#1a3a6b;color:#fff;">
        <h5 class="modal-title" id="modal-nouveau-ja-titre"><i class="bi bi-person-plus-fill me-2"></i>Créer un nouveau Juge-Arbitre</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="form-nouveau-ja" novalidate>
          <div class="row g-3">
            <div class="col-md-2">
              <label class="form-label fw-semibold" id="nja-id-label">N° Licence <span class="text-danger">*</span></label>
              <input type="number" class="form-control form-control-sm" id="nja-id" min="1" placeholder="N° licence FFTT">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Nom <span class="text-danger">*</span></label>
              <input type="text" class="form-control form-control-sm text-uppercase" id="nja-nom" required placeholder="NOM">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Prénom <span class="text-danger">*</span></label>
              <input type="text" class="form-control form-control-sm" id="nja-prenom" required placeholder="Prénom">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Email</label>
              <input type="email" class="form-control form-control-sm" id="nja-email" placeholder="adresse@email.fr">
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Téléphone</label>
              <input type="text" class="form-control form-control-sm" id="nja-telephone" placeholder="06.12.34.56.78">
            </div>
            <div class="col-12">
              <div class="row g-2">
                <div class="col-md-5">
                  <label class="form-label fw-semibold">Exerce dans</label>
                  <select class="form-select form-select-sm" id="nja-dept">
                    <option value="">— Tous —</option>
                    <?php foreach ($deptTous as $d): ?>
                    <option value="<?= esc($d['CodeDept']) ?>"><?= esc($d['CodeDept']) ?> — <?= esc($d['nom']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-7">
                  <label class="form-label fw-semibold">Club</label>
                  <select class="form-select form-select-sm" id="nja-id-club">
                    <option value="">— Sélectionnez d'abord un département —</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="col-md-8">
              <label class="form-label fw-semibold">Code postal / Ville</label>
              <div class="input-group input-group-sm">
                <input type="text" class="form-control" id="nja-cp" placeholder="76000" maxlength="10" style="max-width:90px">
                <input type="text" class="form-control text-uppercase" id="nja-ville" placeholder="ROUEN">
              </div>
              <div id="nja-laposte-msg" class="form-text" style="min-height:1.2em;"></div>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">N° Compte EBP</label>
              <input type="text" class="form-control form-control-sm" id="nja-cpte-ebp" placeholder="">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold" for="nja-type-licence">Type de licence</label>
              <select class="form-select form-select-sm" id="nja-type-licence">
                <option value="">— Non renseigné —</option>
                <option value="D">D — Dirigeant</option>
                <option value="C">C — Compétition</option>
                <option value="L">L — Loisir</option>
                <option value="E">E — Évènementielle</option>
              </select>
            </div>
            <div class="col-12">
              <div class="d-flex gap-4 mt-1">
                <?php foreach (['ja1' => 'JA1', 'ja2' => 'JA2', 'ja3' => 'JA3', 'jan' => 'JAN', 'jai' => 'JAI'] as $cleG => $codeG): ?>
                <div class="form-check" title="<?= esc($gradesLibelles[$codeG] ?? $codeG) ?>">
                  <input class="form-check-input nja-grade-chk" type="checkbox" id="nja-<?= $cleG ?>" data-cle="<?= $cleG ?>" <?= $cleG === 'ja1' ? 'checked' : '' ?>>
                  <label class="form-check-label" for="nja-<?= $cleG ?>"><?= $codeG ?></label>
                </div>
                <?php endforeach; ?>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="nja-defisc">
                  <label class="form-check-label" for="nja-defisc">Défiscalisation</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="nja-nationale">
                  <label class="form-check-label" for="nja-nationale">Nationale</label>
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="nja-arb-voisins">
                <label class="form-check-label" for="nja-arb-voisins">Accepte d'arbitrer dans un ou plusieurs départements voisins</label>
              </div>
              <div id="nja-arb-voisins-depts" class="d-none ms-4 mt-1">
                <div class="d-flex flex-wrap gap-3">
                  <?php foreach (['14' => 'Calvados', '27' => 'Eure', '50' => 'Manche', '61' => 'Orne', '76' => 'Seine-Maritime'] as $d => $nom): ?>
                  <label style="font-size:.9rem">
                    <input type="checkbox" class="form-check-input me-1 nja-arb-dept" value="<?= $d ?>"><?= $d ?> <?= $nom ?>
                  </label>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </form>
        <!-- Zone suggestions laposte -->
        <div id="nja-suggestions" class="mt-2" style="display:none;">
          <div class="fw-semibold text-primary mb-1">Plusieurs communes trouvées — choisissez :</div>
          <div id="nja-suggestions-list" class="d-flex flex-wrap gap-1"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-success btn-sm" id="btn-enregistrer-ja">
          <i class="bi bi-check-lg me-1"></i>Créer le JA
        </button>
      </div>
    </div>
  </div>
</div>

<script src="<?= base_url('asset/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('asset/js/bootstrap.bundle.min.js') ?>"></script>
<script>
'use strict';

const JUGEARBITRE_BASE = '<?= site_url('jugearbitre') ?>';
const LAPOSTE_BASE = '<?= site_url('laposte') ?>';
const DISPONIBILITE_JA_BASE = '<?= site_url('disponibilite-ja') ?>';
// { "14": ["27","50","61"], ... } — départements voisins (région) de chaque code dept.
const VOISINS_PAR_DEPT = <?= json_encode($voisinsParDept ?? [], JSON_UNESCAPED_UNICODE) ?>;

const LIBELLES_LICENCE = { D: 'Dirigeant', C: 'Compétition', L: 'Loisir', E: 'Évènementielle' };
let lignes     = [];
// Clés JS des 5 grades (= colonnes ja.JA1…JAI)
const GRADES = { ja1: 'JA1', ja2: 'JA2', ja3: 'JA3', jan: 'JAN', jai: 'JAI' };
let filtreGrade   = '';  // '' = tous (défaut), sinon clé du grade exigé
let filtreErreursCp = false; // true = uniquement les lignes sans id_laposte
let filtreEnRegion = true; // true = En région uniquement (par défaut), false = Tous
const sortState = { col: 'nom', asc: true };
let searchTerm = '';
const isAdmin  = <?= $isAdmin ? 'true' : 'false' ?>;
let deptFiltre = <?= json_encode($deptUser) ?>; // filtré par défaut sur le département de l'utilisateur connecté (admin inclus)
const DEPTS_REGION = new Set(<?= json_encode(array_column($deptActifs, 'CodeDept')) ?>);

// ── Utilitaires ───────────────────────────────────────────────────────────────
function spinner(show) { $('#spinner').toggleClass('show', show); }

function setStatus(msg, ok = true) {
    $('#status-bar').html(msg).css('color', ok ? '#374151' : '#c00');
}

function deptDeJA(l) {
    return String(l.codedept ?? '');
}

// ── Tri & Recherche ───────────────────────────────────────────────────────────
function lignesFiltreesTriees() {
    const term = searchTerm.toLowerCase();
    let source = [...lignes];
    // Grade « Tous les JA » (''): JA ayant au moins un grade ; « Tous » ('tousja') : aucun filtre ; 'aucun' : JA sans aucun grade ; sinon JA ayant ce grade
    const aUnGrade = l => Object.keys(GRADES).some(g => l[g] === 1);
    if (filtreGrade !== 'tousja') {
        source = source.filter(l => filtreGrade === 'aucun' ? !aUnGrade(l) : filtreGrade ? l[filtreGrade] === 1 : aUnGrade(l));
    }
    if (filtreErreursCp) source = source.filter(l => l.id_laposte == null);
    if (filtreEnRegion)  source = source.filter(l => DEPTS_REGION.has(deptDeJA(l)));
    let result = term
        ? source.filter(l =>
            String(l.id              ?? '').toLowerCase().includes(term) ||
            String(l.nom             ?? '').toLowerCase().includes(term) ||
            String(l.prenom          ?? '').toLowerCase().includes(term) ||
            String(l.email           ?? '').toLowerCase().includes(term) ||
            String(l.telephone       ?? '').toLowerCase().includes(term) ||
            String(l.id_club         ?? '').toLowerCase().includes(term) ||
            String(l.nom_club        ?? '').toLowerCase().includes(term) ||
            String(l.cp              ?? '').toLowerCase().includes(term) ||
            String(l.ville           ?? '').toLowerCase().includes(term))
        : source;

    const numFields = ['id', ...Object.keys(GRADES)];
    const sortField = sortState.col, sortDir = sortState.asc ? 'asc' : 'desc';
    result.sort((a, b) => {
        if (numFields.includes(sortField)) {
            return sortDir === 'asc' ? (+a[sortField]) - (+b[sortField]) : (+b[sortField]) - (+a[sortField]);
        }
        const va = String(a[sortField] ?? '').toLowerCase();
        const vb = String(b[sortField] ?? '').toLowerCase();
        return sortDir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
    });
    return result;
}

// ── Rendu ─────────────────────────────────────────────────────────────────────
function renderGrille() {
    const $body = $('#tbody-grille').empty();
    refreshTriEntetes();

    const affichees = lignesFiltreesTriees();

    if (!affichees.length) {
        const msg = searchTerm ? 'Aucun résultat pour cette recherche.' : 'Aucun juge-arbitre.';
        $body.append(`<tr><td colspan="23" class="text-center text-muted py-3">${msg}</td></tr>`);
    } else {
        affichees.forEach(l => {
            const idx  = l._idx;          // index stable, indépendant du filtre/tri
            const $tr  = $('<tr>').attr('data-idx', idx);
            const dja = deptDeJA(l);      // coloration ligne : en région / hors région (comme EN27)
            if (dja && !DEPTS_REGION.has(dja)) $tr.addClass('hors-region').attr('title', `Département ${dja} hors région`);
            else if (dja) $tr.addClass('en-region');
            const defiscHtml = l.defiscalisation
                ? '<span class="badge-actif">Oui</span>'
                : '<span class="badge-inactif">Non</span>';
            const arbVoisinsHtml = l.arbitre_autres_depts
                ? '<span class="badge-actif">Oui</span>'
                : '<span class="badge-inactif">Non</span>';
            const nationaleHtml = l.nationale
                ? '<span class="badge-actif">Oui</span>'
                : '<span class="badge-inactif">Non</span>';

            $tr.append(makeTd(l.id,              idx, 'id',              true));
            $tr.append(makeTd(l.nom,              idx, 'nom',             false));
            $tr.append(makeTd(l.prenom,           idx, 'prenom',          false));
            $tr.append(makeTd(l.email,            idx, 'email',           false));
            $tr.append(makeTd(l.telephone,        idx, 'telephone',       false));
            $tr.append(makeTd(l.type_licence,     idx, 'type_licence',    true).attr('title', LIBELLES_LICENCE[l.type_licence] || ''));
            Object.entries(GRADES).forEach(([cle, code]) => {
                $tr.append(makeTdHtml(l[cle]
                    ? `<span class="badge-actif" title="${code}">✓</span>`
                    : '<span class="grade-non">—</span>', idx, cle).addClass('col-grade'));
            });
            $tr.append(makeTd(l.date_validation_fftt, idx, 'date_validation_fftt', true));
            $tr.append(makeTd(l.id_club,          idx, 'id_club',         true));
            $tr.append(makeTd(l.nom_club,         idx, 'nom_club',        true));
            $tr.append(makeTd(l.codedept,         idx, 'codedept',        true));
            $tr.append(makeTdHtml(defiscHtml,     idx, 'defiscalisation'));
            $tr.append(makeTdHtml(nationaleHtml,  idx, 'nationale'));
            $tr.append(makeTd(l.num_compte_ebp,   idx, 'num_compte_ebp', false));
            $tr.append(makeTdHtml(arbVoisinsHtml, idx, 'arbitre_autres_depts'));
            $tr.append(makeTd(l.depts_arbitrage,  idx, 'depts_arbitrage', true));
            $tr.append(makeCpTd(l,    idx));
            $tr.append(makeVilleTd(l, idx));
            // Boutons lien dispo / adresse — masqués si le JA n'a pas d'email
            const $tdLien = $('<td>').css({textAlign:'center', verticalAlign:'middle', padding:'.2rem'});
            if (l.email) {
                const dispoCls   = l.nb_dispo > 0 ? 'btn-success'         : 'btn-outline-secondary';
                const dispoTitle = l.nb_dispo > 0 ? `Disponibilités saisies (${l.nb_dispo} journée(s))` : 'Aucune disponibilité saisie — cliquez pour ouvrir';
                const adrTitle = l.id_laposte ? 'Envoyer la demande de mise à jour d\'adresse' : 'Adresse manquante — envoyer la demande';
                $tdLien.html(`<button class="btn btn-sm ${dispoCls} btn-lien-dispo" data-id="${l.id}" title="${dispoTitle}"><i class="bi bi-calendar2-check"></i></button>`
                    + ` <button class="btn btn-sm ${l.id_laposte ? 'btn-outline-secondary' : 'btn-warning'} btn-lien-adresse" data-id="${l.id}" data-nom="${escHtml(l.prenom + ' ' + l.nom)}" data-email="${escHtml(l.email ?? '')}" title="${adrTitle}"><i class="bi bi-geo-alt"></i></button>`);
            } else {
                $tdLien.html('<span class="text-muted small" title="Email manquant">—</span>');
            }
            $tr.append($tdLien);
            $body.append($tr);
        });
    }

    const info = searchTerm ? `${affichees.length} résultat(s) sur ${lignes.length}. ` : '';
    setStatus(`${info}Double-cliquez sur une ligne pour la modifier.`);
    $('#lbl-count').text(`${affichees.length}/${lignes.length} JA`);

    // Cartes statistiques (EN11)
    const deptTxt = ($('#sel-dept option:selected').text().split('—').pop() || '').trim();
    $('#sc-actifs').text(lignes.filter(l => l.ja1 === 1).length);
    $('#sc-actifs-sub').text(`/ ${lignes.length} au total`);
    $('#sc-clubs').text(new Set(affichees.map(l => l.id_club).filter(Boolean)).size);
    $('#sc-clubs-sub').text(deptTxt || 'Tous départements');
    $('#sc-anomalies').text(affichees.filter(l => l.id_laposte == null).length);

    appliquerColonnesCachees();
    appliquerOrdreColonnes();
}

function makeTd(val, idx, field, readonly) {
    const $td  = $('<td>').addClass(readonly ? 'col-readonly' : '').attr('data-idx', idx).attr('data-field', field);
    $('<div class="cell-inner">').text(val ?? '').appendTo($td);
    return $td;
}

function makeTdHtml(html, idx, field) {
    return $('<td>').attr('data-idx', idx).attr('data-field', field)
                     .css({textAlign: 'center', verticalAlign: 'middle', padding: '.2rem'})
                     .html(html);
}

// ── Cellules CP / Ville (lecture seule — modification via bouton adresse) ────
function couleurLaposte(l, val) {
    return l.id_laposte != null ? '#15612f' : (val ? '#c0392b' : '');
}

function makeCpTd(l, idx) {
    const $td = $('<td>').attr('data-idx', idx).attr('data-field', 'cp');
    $('<div class="cell-inner">').text(l.cp ?? '').css('color', couleurLaposte(l, l.cp)).appendTo($td);
    return $td;
}

function makeVilleTd(l, idx) {
    const $td = $('<td>').attr('data-idx', idx).attr('data-field', 'ville');
    $('<div class="cell-inner">').text(l.ville ?? '').css('color', couleurLaposte(l, l.ville)).appendTo($td);
    return $td;
}


// ── Sélection / Édition ───────────────────────────────────────────────────────
$(document).on('click', '#tbody-grille tr', function () {
    $('#tbody-grille tr').removeClass('selected');
    $(this).addClass('selected');
});

$(document).on('dblclick', '#tbody-grille tr', function () {
    const idx = +$(this).attr('data-idx');
    if (lignes[idx]) ouvrirModaleJa(lignes[idx]);
});

// ── Charger depuis la BDD ─────────────────────────────────────────────────────
function chargerListe() {
    spinner(true);
    $.get(`${JUGEARBITRE_BASE}/liste`, { dept: deptFiltre }, function (res) {
        spinner(false);
        if (!res.ok) { toast(res.msg, false); return; }
        lignes = res.data.map((r, i) => ({
            _idx:            i,
            id:              r.Id_JA,
            nom:             r.Nom,
            prenom:          r.Prenom,
            email:           r.Email,
            telephone:       r.Telephone,
            ja1:             +r.JA1,
            ja2:             +r.JA2,
            ja3:             +r.JA3,
            jan:             +r.JAN,
            jai:             +r.JAI,
            id_club:         r.Id_Club,
            codedept:        r.CodeDept ?? '',
            nom_club:        r.NomClub ?? '',
            id_laposte:       r.Id_LaPoste,
            num_compte_ebp:   r.NumCompteEBP ?? '',
            defiscalisation:  +r.Defiscalisation,
            nationale:        +r.Nationale,
            arbitre_autres_depts: +r.ArbitreAutresDepts,
            depts_arbitrage:      r.DeptsArbitrage ?? '',
            nb_dispo:               +r.NbDispo,
            cp:                     r.CP    ?? '',
            ville:                  r.Ville ?? '',
            date_validation_fftt:     r.DateValidationFFTT ?? null,
            type_licence:             r.TypeLicence ?? '',
        }));
        renderGrille();
    }, 'json').fail(() => { spinner(false); toast('Erreur réseau.', false); });
}

// ── Menu déroulant Windows ────────────────────────────────────────────────────
$('#win-menu-trigger').on('click', function (e) {
    e.stopPropagation();
    const open = $('#win-menu-drop').toggleClass('open').hasClass('open');
    $(this).toggleClass('open', open);
});
$(document).on('click', function () {
    $('#win-menu-drop').removeClass('open');
    $('#win-menu-trigger').removeClass('open');
});
// Ferme le menu « Colonnes » au clic hors de celui-ci
$(document).on('click', function (e) {
    if (!$(e.target).closest('#menu-colonnes').length) $('#menu-colonnes').removeAttr('open');
});
$('#win-menu-drop').on('click', '.drop-item', function () {
    $('#win-menu-drop').removeClass('open');
    $('#win-menu-trigger').removeClass('open');
});

// ── Tri sur clic en-tête ──────────────────────────────────────────────────────
// Différé : nijac-sortable-table.js est chargé en fin de page, donc pas encore
// défini si on l'appelait ici de façon synchrone.
let refreshTriEntetes = () => {};
$(function () {
    refreshTriEntetes = nijacSortableTable('#tbl-ja thead th[data-field]', 'field', sortState, renderGrille);
});

// ── Affichage / masquage / ordre des colonnes (mémorisé dans le navigateur) ──
const LS_COLONNES = 'nijac_en11_colonnes_cachees';
const LS_ORDRE    = 'nijac_en11_colonnes_ordre';
// Colonnes masquées tant que l'utilisateur n'a rien choisi (toutes restent
// activables depuis le menu « Colonnes »).
const COLONNES_CACHEES_DEFAUT = ['date_validation_fftt', 'defiscalisation',
    'nationale', 'num_compte_ebp', 'arbitre_autres_depts', 'depts_arbitrage'];
// Ordre naturel du thead = source de vérité des champs existants.
const CHAMPS_NATURELS = [...document.querySelectorAll('#tbl-ja thead th[data-field]')]
    .map(th => th.getAttribute('data-field'));

let colonnesCachees;
try {
    const brut = localStorage.getItem(LS_COLONNES);
    colonnesCachees = new Set(brut !== null ? JSON.parse(brut) : COLONNES_CACHEES_DEFAUT);
} catch (e) {
    colonnesCachees = new Set(COLONNES_CACHEES_DEFAUT);
}

let ordreColonnes;
try {
    const brut = localStorage.getItem(LS_ORDRE);
    ordreColonnes = brut !== null ? JSON.parse(brut) : [...CHAMPS_NATURELS];
} catch (e) { ordreColonnes = [...CHAMPS_NATURELS]; }
// Réconcilie avec le thead réel (champ ajouté / retiré depuis la dernière visite).
ordreColonnes = ordreColonnes.filter(f => CHAMPS_NATURELS.includes(f));
CHAMPS_NATURELS.forEach(f => { if (!ordreColonnes.includes(f)) ordreColonnes.push(f); });

function persistOrdre() {
    try { localStorage.setItem(LS_ORDRE, JSON.stringify(ordreColonnes)); } catch (e) {}
}

function appliquerColonnesCachees() {
    document.querySelectorAll('#tbl-ja [data-field]').forEach(el => {
        el.style.display = colonnesCachees.has(el.getAttribute('data-field')) ? 'none' : '';
    });
    const total = CHAMPS_NATURELS.length;
    $('#menu-colonnes-resume').text(`Colonnes ${total - colonnesCachees.size}/${total}`);
}

// Réordonne physiquement les cellules [data-field] de chaque ligne (thead + tbody)
// selon ordreColonnes. Les cellules sans data-field (« Lien dispo ») restent en fin.
function appliquerOrdreColonnes() {
    document.querySelectorAll('#tbl-ja tr').forEach(tr => {
        const parCle = {}, reste = [];
        [...tr.children].forEach(c => {
            const f = c.getAttribute('data-field');
            if (f) parCle[f] = c; else reste.push(c);
        });
        ordreColonnes.forEach(f => { if (parCle[f]) tr.appendChild(parCle[f]); });
        reste.forEach(c => tr.appendChild(c));
    });
}

function deplacerColonne(i, delta) {
    const j = i + delta;
    if (j < 0 || j >= ordreColonnes.length) return;
    [ordreColonnes[i], ordreColonnes[j]] = [ordreColonnes[j], ordreColonnes[i]];
    persistOrdre();
    construireMenuColonnes();
    appliquerOrdreColonnes();
}

function construireMenuColonnes() {
    const $box = $('#menu-colonnes-list').empty();
    const labels = {};
    document.querySelectorAll('#tbl-ja thead th[data-field]').forEach(th => {
        labels[th.getAttribute('data-field')] = (th.textContent || '').replace(/[⇅▲▼]/g, '').trim();
    });
    ordreColonnes.forEach((field, i) => {
        const $chk = $('<input type="checkbox">').prop('checked', !colonnesCachees.has(field));
        $chk.on('change', function () {
            if (this.checked) colonnesCachees.delete(field);
            else              colonnesCachees.add(field);
            try { localStorage.setItem(LS_COLONNES, JSON.stringify([...colonnesCachees])); } catch (e) {}
            appliquerColonnesCachees();
        });
        const $up   = $('<button type="button" class="mc-move" title="Monter">▲</button>').prop('disabled', i === 0);
        const $down = $('<button type="button" class="mc-move" title="Descendre">▼</button>').prop('disabled', i === ordreColonnes.length - 1);
        $up.on('click',   () => deplacerColonne(i, -1));
        $down.on('click', () => deplacerColonne(i,  1));
        $('<div class="mc-row">')
            .append($('<label>').append($chk).append(document.createTextNode(' ' + (labels[field] || field))))
            .append($up).append($down)
            .appendTo($box);
    });
}
construireMenuColonnes();
appliquerColonnesCachees();
appliquerOrdreColonnes();

// ── Filtre département ────────────────────────────────────────────────────────
$('#sel-dept').on('change', function () {
    deptFiltre = $(this).val();
    chargerListe();
});

$('#sel-perimetre').on('change', function () {
    filtreEnRegion = $(this).val() === '1';
    renderGrille();
});

// ── Recherche ─────────────────────────────────────────────────────────────────
// Debounce : renderGrille() reconstruit toute la grille, inutile à chaque frappe
let searchTimer;
$('#search-input').on('input', function () {
    const val = $(this).val().trim();
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
        searchTerm = val;
        renderGrille();
    }, 200);
});

// ── Toggles filtres ───────────────────────────────────────────────────────────
$('#btn-tous').on('click', function () {
    // Réinitialise tous les filtres
    filtreGrade = ''; filtreErreursCp = false;
    $('#sel-grade').val('');
    $('#btn-tous').addClass('active');
    $('#btn-erreurs-cp').removeClass('active');
    renderGrille();
});
$('#sel-grade').on('change', function () {
    filtreGrade = $(this).val();
    // Si aucun filtre actif, revenir à "Tous"
    $('#btn-tous').toggleClass('active', !filtreGrade && !filtreErreursCp);
    renderGrille();
});
$('#btn-erreurs-cp').on('click', function () {
    filtreErreursCp = !filtreErreursCp;
    $(this).toggleClass('active', filtreErreursCp);
    $('#btn-tous').toggleClass('active', !filtreGrade && !filtreErreursCp);
    renderGrille();
});

// ── Bouton "Ouvrir la page de disponibilité du JA" ───────────────────────────
$(document).on('click', '.btn-lien-dispo', function (e) {
    e.stopPropagation();
    const id = $(this).data('id');
    $.getJSON(`${DISPONIBILITE_JA_BASE}/token`, { id: id }, function (r) {
        if (!r.ok) { nijacToast('Erreur lors de la génération du lien.', 'danger'); return; }
        window.open(r.url, '_blank');
    });
});

// ── Bouton "Envoyer la demande de mise à jour d'adresse" ─────────────────────
$(document).on('click', '.btn-lien-adresse', function (e) {
    e.stopPropagation();
    const id    = $(this).data('id');
    const nom   = $(this).data('nom')   || `JA #${id}`;
    const email = $(this).data('email') || '';

    if (!email) {
        nijacToast(`${nom} n'a pas d'adresse email — impossible d'envoyer le message.`, 'warning');
        return;
    }

    nijacConfirm(
        `Envoyer le message de demande d'adresse à ${nom} ?`,
        function () {
            $.post('<?= site_url('adresse-ja/envoyer-demande-adresse') ?>', { id_ja: id }, function (r) {
                if (r.ok) {
                    nijacToast(`Message envoyé à ${r.nom}.`, 'success');
                } else {
                    nijacToast('Erreur : ' + (r.err || 'inconnue'), 'danger');
                }
            }, 'json').fail(function () {
                nijacToast('Erreur réseau.', 'danger');
            });
        },
        null,
        { type: 'question', confirmLabel: 'Envoyer', cancelLabel: 'Annuler' }
    );
});

// ── Modale Créer/Modifier un JA ───────────────────────────────────────────────
let njaIdLaPoste = null;
let njaEditId    = null; // null = création, sinon Id_JA en cours de modification

function ouvrirModaleJa(record) {
    $('#form-nouveau-ja')[0].reset();
    njaIdLaPoste = null;
    $('#nja-laposte-msg').text('').css('color', '');
    $('#nja-suggestions').hide();
    $('#nja-suggestions-list').empty();
    njaSyncArbVoisins();

    if (record) {
        njaEditId = record.id;
        $('#modal-nouveau-ja-titre').html('<i class="bi bi-pencil-fill me-2"></i>Modifier le Juge-Arbitre');
        $('#btn-enregistrer-ja').html('<i class="bi bi-check-lg me-1"></i>Enregistrer');
        $('#nja-id-label').html('N° Licence');
        $('#nja-id').val(record.id).prop('disabled', true);
        $('#nja-nom').val(record.nom || '');
        $('#nja-prenom').val(record.prenom || '');
        $('#nja-email').val(record.email || '');
        $('#nja-telephone').val(record.telephone || '');
        $('#nja-cp').val(record.cp || '');
        $('#nja-ville').val(record.ville || '');
        $('#nja-cpte-ebp').val(record.num_compte_ebp || '');
        $('#nja-type-licence').val(record.type_licence || '');
        $('.nja-grade-chk').each(function () { this.checked = !!record[this.dataset.cle]; });
        $('#nja-defisc').prop('checked', !!record.defiscalisation);
        $('#nja-nationale').prop('checked', !!record.nationale);
        $('#nja-dept').val(record.codedept || '');   // avant njaSyncArbVoisins : filtre les voisins
        $('#nja-arb-voisins').prop('checked', !!record.arbitre_autres_depts);
        const arbSel = new Set((record.depts_arbitrage || '').split(',').filter(Boolean));
        $('.nja-arb-dept').each(function () { $(this).prop('checked', arbSel.has(this.value)); });
        njaSyncArbVoisins();
        njaIdLaPoste = record.id_laposte ?? null;
        if (njaIdLaPoste && (record.cp || record.ville)) {
            $('#nja-laposte-msg').text(`✓ ${record.cp} ${record.ville}`).css('color', '#065f46');
        }
        njaChargerClubs('', record.id_club || '');
    } else {
        njaEditId = null;
        $('#modal-nouveau-ja-titre').html('<i class="bi bi-person-plus-fill me-2"></i>Créer un nouveau Juge-Arbitre');
        $('#btn-enregistrer-ja').html('<i class="bi bi-check-lg me-1"></i>Créer le JA');
        $('#nja-id-label').html('N° Licence <span class="text-danger">*</span>');
        $('#nja-id').val('').prop('disabled', false);
        $('.nja-grade-chk').each(function () { this.checked = this.dataset.cle === 'ja1'; });
        $('#nja-type-licence').val('');
        $('#nja-nationale').prop('checked', true); // cohérent avec le défaut 1 de ja.Nationale
        $('#nja-id-club').html('<option value="">— Sélectionnez d\'abord un département —</option>').prop('disabled', false);
    }

    new bootstrap.Modal('#modal-nouveau-ja').show();
}

$('#btn-nouveau-ja').on('click', function () { ouvrirModaleJa(null); });

// Recherche laposte dans la modale
function njaRechercherLaPoste() {
    const cp    = $('#nja-cp').val().trim();
    const ville = $('#nja-ville').val().trim();
    if (cp === '' && ville === '') { njaIdLaPoste = null; return; }

    $.post(`${LAPOSTE_BASE}/recherche-laposte`, { cp, ville }, function (res) {
        $('#nja-suggestions').hide();
        $('#nja-suggestions-list').empty();
        if (!res.ok && !res.multi) {
            njaIdLaPoste = null;
            $('#nja-laposte-msg').text('Commune non trouvée.').css('color', '#c00');
            return;
        }
        if (res.multi) {
            $('#nja-laposte-msg').text('').css('color', '');
            const $list = $('#nja-suggestions-list').empty();
            res.suggestions.forEach(s => {
                $('<button>').addClass('btn btn-sm btn-outline-primary')
                    .text(`${s.cp} ${s.ville}`)
                    .on('click', function () {
                        njaIdLaPoste = s.id_laposte;
                        $('#nja-cp').val(s.cp);
                        $('#nja-ville').val(s.ville);
                        $('#nja-laposte-msg').text(`✓ ${s.cp} ${s.ville}`).css('color', '#065f46');
                        $('#nja-suggestions').hide();
                    })
                    .appendTo($list);
            });
            $('#nja-suggestions').show();
            return;
        }
        njaIdLaPoste = res.id_laposte;
        $('#nja-cp').val(res.cp);
        $('#nja-ville').val(res.ville);
        $('#nja-laposte-msg').text(`✓ ${res.cp} ${res.ville}`).css('color', '#065f46');
    }, 'json').fail(() => { njaIdLaPoste = null; $('#nja-laposte-msg').text('Erreur réseau.').css('color', '#c00'); });
}

// Chargement des clubs selon le département sélectionné
function njaChargerClubs(dept, selectionner) {
    const $sel = $('#nja-id-club');
    $sel.html('<option value="">Chargement…</option>').prop('disabled', true);
    $.get(`${JUGEARBITRE_BASE}/clubs`, { dept }, function (res) {
        $sel.prop('disabled', false);
        if (!res.ok || !res.clubs.length) {
            $sel.html('<option value="">— Aucun club trouvé —</option>');
            return;
        }
        let opts = '<option value="">— Choisir un club —</option>';
        res.clubs.forEach(c => {
            opts += `<option value="${c.Id_Club}">${c.Id_Club} — ${$('<span>').text(c.Nom).html()}</option>`;
        });
        $sel.html(opts);
        if (selectionner) $sel.val(selectionner);
    }, 'json').fail(() => {
        $sel.prop('disabled', false).html('<option value="">— Erreur chargement —</option>');
    });
}

$('#nja-dept').on('change', function () {
    njaChargerClubs($(this).val());
});

// Cartouche « arbitre dans les départements voisins » (même case que EN22)
function njaSyncArbVoisins() {
    const on = $('#nja-arb-voisins').is(':checked');
    $('#nja-arb-voisins-depts').toggleClass('d-none', !on);
    if (!on) $('.nja-arb-dept').prop('checked', false);
    njaMajArbVoisins();
}
$('#nja-arb-voisins').on('change', njaSyncArbVoisins);

// N'affiche que les départements voisins (région) du « Exerce dans » saisi.
// Sans département choisi : on laisse tout visible (rien à voisiner).
function njaMajArbVoisins() {
    const dept    = String($('#nja-dept').val() || '');
    const voisins = dept && VOISINS_PAR_DEPT[dept] ? VOISINS_PAR_DEPT[dept] : null;
    $('.nja-arb-dept').each(function () {
        const visible = !voisins || voisins.includes(this.value);
        $(this).closest('label').toggle(visible);
        if (!visible) this.checked = false;
    });
}
$('#nja-dept').on('change', njaMajArbVoisins);

$('#nja-cp, #nja-ville').on('blur', function () { njaRechercherLaPoste(); });
$('#nja-nom').on('input', function () { $(this).val($(this).val().toUpperCase()); });

// Enregistrer
$('#btn-enregistrer-ja').on('click', function () {
    const nom    = $('#nja-nom').val().trim().toUpperCase();
    const prenom = $('#nja-prenom').val().trim();

    if (!nom || !prenom) {
        toast('Nom et Prénom sont obligatoires.', false);
        return;
    }

    let idJa = njaEditId;
    if (!idJa) {
        idJa = parseInt($('#nja-id').val(), 10);
        if (!idJa || idJa <= 0) {
            toast('Le N° JA (numéro de licence FFTT) est obligatoire à la création.', false);
            return;
        }
    }

    const record = {
        id:              idJa,
        nom,
        prenom,
        email:           $('#nja-email').val().trim() || null,
        telephone:       $('#nja-telephone').val().trim() || null,
        id_club:         $('#nja-id-club').val() || null,
        dept:            $('#nja-dept').val() || null,
        cp:              $('#nja-cp').val().trim() || null,
        ville:           $('#nja-ville').val().trim() || null,
        id_laposte:      njaIdLaPoste,
        num_compte_ebp:  $('#nja-cpte-ebp').val().trim() || null,
        defiscalisation: $('#nja-defisc').is(':checked') ? 1 : 0,
        nationale:       $('#nja-nationale').is(':checked') ? 1 : 0,
        type_licence:    $('#nja-type-licence').val() || null,
    };
    // Les 5 grades (ja1, ja2, ja3, jan, jai) : toujours envoyés → réécrits en UPDATE
    $('.nja-grade-chk').each(function () { record[this.dataset.cle] = this.checked ? 1 : 0; });

    spinner(true);
    $.post(`${JUGEARBITRE_BASE}/maj-bdd`, { lignes: JSON.stringify([record]) }, function (res) {
        spinner(false);
        toast(res.msg, res.ok);
        if (res.ok) {
            // Préférence « arbitre dans les départements voisins » : endpoint
            // partagé avec EN22 (gate session/token — l'admin connecté passe).
            $.post('<?= site_url('disponibilite-ja/sauvegarder-arbitrage-voisins') ?>', {
                id_ja:        idJa,
                actif:        $('#nja-arb-voisins').is(':checked') ? 1 : 0,
                departements: $('.nja-arb-dept:checked').map(function () { return this.value; }).get(),
            }, function (r) {
                if (!r.ok) toast('JA enregistré, mais préférence départements voisins non sauvée : ' + r.err, false);
            }, 'json');
            bootstrap.Modal.getInstance('#modal-nouveau-ja')?.hide();
            chargerListe();
        }
    }, 'json').fail(() => { spinner(false); toast('Erreur réseau.', false); });
});

// ── Import CSV numéros de compte EBP ─────────────────────────────────────────
$('#btn-import-ebp').on('click', () => $('#file-input-ebp').val('').trigger('click'));

$('#file-input-ebp').on('change', function () {
    const file = this.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (e) {
        const text = e.target.result;
        // Parsing CSV : séparateur virgule, ignorer lignes vides
        const lignesCsv = text.split(/\r?\n/)
            .map(l => l.trim())
            .filter(Boolean)
            .map((l, i) => {
                const idx = l.indexOf(';');
                if (idx === -1) return { num: l.trim(), nom: '', _src: l };
                return {
                    num: l.substring(0, idx).trim(),
                    nom: l.substring(idx + 1).trim().replace(/^"|"$/g, ''),
                    _src: l,
                };
            });

        if (!lignesCsv.length) {
            nijacToast('Fichier CSV vide ou illisible.', 'warning');
            return;
        }

        spinner(true);
        $.post(`${JUGEARBITRE_BASE}/import-csv-ebp`, { lignes: JSON.stringify(lignesCsv) }, function (r) {
            spinner(false);
            if (!r.ok) { nijacToast('Erreur : ' + (r.msg || 'inconnue'), 'danger'); return; }

            // Résumé
            $('#ebp-resume').html(
                `<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>${r.maj} compte(s) mis à jour.</span>` +
                (r.echecs.length ? ` &nbsp;<span class="text-danger">${r.echecs.length} ligne(s) non traitée(s).</span>` : '')
            );

            // Tableau des échecs
            const $tbody = $('#ebp-echecs-body').empty();
            if (r.echecs.length) {
                r.echecs.forEach(ec => {
                    $tbody.append(`<tr><td>${ec.ligne}</td><td>${$('<span>').text(ec.texte).html()}</td><td class="text-danger">${$('<span>').text(ec.raison).html()}</td></tr>`);
                });
                $('#ebp-echecs-bloc').show();

                // Rapport CSV téléchargeable
                $('#btn-ebp-telecharger').off('click').on('click', function () {
                    const csv = 'Ligne,Nom / Prénom,Raison\n' +
                        r.echecs.map(ec => `${ec.ligne},"${ec.texte.replace(/"/g, '""')}","${ec.raison.replace(/"/g, '""')}"`).join('\n');
                    const blob = new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8;' });
                    const url  = URL.createObjectURL(blob);
                    const a    = document.createElement('a');
                    a.href     = url;
                    a.download = 'rapport_import_ebp.csv';
                    a.click();
                    URL.revokeObjectURL(url);
                });
            } else {
                $('#ebp-echecs-bloc').hide();
            }

            new bootstrap.Modal(document.getElementById('modal-import-ebp')).show();
            if (r.maj > 0) chargerListe();
        }, 'json').fail(() => { spinner(false); nijacToast('Erreur réseau.', 'danger'); });
    };
    reader.readAsText(file, 'UTF-8');
});

// ── Ajouter 1 JA depuis le fichier 102 : n° de licence → recherche → confirmation ──
(function () {
    let modal = null, ligneUn = null;
    const getModal = () => modal || (modal = new bootstrap.Modal(document.getElementById('modal-un-ja')));
    const msg = (h, cls) => $('#un-msg').attr('class', 'small mt-2 ' + (cls || '')).html(h);

    function etapeSaisie() {
        ligneUn = null;
        $('#un-etape-saisie, #btn-un-chercher').show();
        $('#un-etape-confirm, #btn-un-confirmer').hide();
        msg('');
    }

    $('#btn-importer-un').on('click', function () {
        $('#un-licence').val(''); $('#un-fichier').val('');
        etapeSaisie();
        getModal().show();
        setTimeout(() => $('#un-licence').trigger('focus'), 300);
    });

    $('#btn-un-chercher').on('click', function () {
        const licence = $.trim($('#un-licence').val());
        const file    = $('#un-fichier')[0].files[0];
        if (!/^\d+$/.test(licence)) { msg('Saisissez un n° de licence (chiffres uniquement).', 'text-danger'); return; }
        if (!file) { msg('Sélectionnez le fichier 102_*.csv.', 'text-danger'); return; }

        const fd = new FormData();
        fd.append('fichier', file);
        fd.append('licence', licence);
        spinner(true);
        $.ajax({ url: `${JUGEARBITRE_BASE}/import-excel`, type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
            .done(function (res) {
                spinner(false);
                if (!res.ok) { msg(escHtml(res.msg), 'text-danger'); return; }
                if (!res.data.length) {
                    msg(`Licence <strong>${escHtml(licence)}</strong> introuvable dans le fichier (ou grade autre que JA1, JA2, JA3, JAN, JAI).`, 'text-danger');
                    return;
                }
                ligneUn = res.data[0];
                const l = ligneUn;
                const grades = ['ja1', 'ja2', 'ja3', 'jan', 'jai'].filter(g => l[g] !== undefined).map(g => g.toUpperCase() + (+l[g] ? ' (actif)' : ' (inactif)')).join(', ');
                const ligne = (lib, val) => `<tr><th class="fw-semibold text-nowrap pe-3">${lib}</th><td>${val ? escHtml(val) : '<span class="text-muted">—</span>'}</td></tr>`;
                $('#un-etape-confirm').html(
                    `<p class="mb-2">${l.existant
                        ? '<span class="badge bg-warning text-dark">JA déjà en base : mise à jour</span>'
                        : '<span class="badge bg-success">Nouveau JA</span>'}</p>
                    <table class="table table-sm mb-0"><tbody>`
                    + ligne('N° licence', String(l.id)) + ligne('Nom', l.nom) + ligne('Prénom', l.prenom)
                    + ligne('Grade', l.grade) + ligne('Qualification', grades)
                    + ligne('Club', (l.id_club || '') + (l.nom_club ? ' — ' + l.nom_club : ''))
                    + ligne('Code postal / Ville', ((l.cp || '') + ' ' + (l.ville || '')).trim())
                    + ligne('Email', l.email) + ligne('Téléphone', l.telephone)
                    + ligne('Date de validation', l.date_validation_fftt)
                    + '</tbody></table>');
                $('#un-etape-saisie, #btn-un-chercher').hide();
                $('#un-etape-confirm, #btn-un-confirmer').show();
                msg('Confirmer l\'enregistrement de ce JA ?', 'fw-semibold');
            })
            .fail(() => { spinner(false); msg('Erreur réseau.', 'text-danger'); });
    });

    $('#btn-un-confirmer').on('click', function () {
        if (!ligneUn) return;
        const l = Object.assign({}, ligneUn, { id_laposte: null });
        delete l.existant;
        spinner(true);
        const enregistrer = function () {
            $.post(`${JUGEARBITRE_BASE}/maj-bdd`, { lignes: JSON.stringify([l]) }, function (res) {
                spinner(false);
                getModal().hide();
                nijacToast(res.msg || (res.ok ? 'JA enregistré.' : 'Échec de l\'enregistrement.'), res.ok ? 'success' : 'danger');
                if (res.ok) chargerListe();
            }, 'json').fail(() => { spinner(false); msg('Erreur réseau.', 'text-danger'); });
        };
        if (!l.cp && !l.ville) { enregistrer(); return; }
        $.post(`${LAPOSTE_BASE}/recherche-laposte`, { cp: l.cp, ville: l.ville }, function (r) {
            if (r.ok && !r.multi) { l.id_laposte = r.id_laposte; l.cp = r.cp; l.ville = r.ville; }
            enregistrer();
        }, 'json').fail(enregistrer);
    });
}());
// ── Init ──────────────────────────────────────────────────────────────────────
$(function () { chargerListe(); });
</script>
<script src="<?= base_url('asset/js/nijac-csrf.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-toast.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-sortable-table.js') ?>"></script>
</body>
</html>

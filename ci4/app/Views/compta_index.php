<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>NIJAC – Comptes EBP des JA (ED55)</title>
    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac-liste-edit.css') ?>">
    <style>
        #panel-liste { width: 62%; }

        /* Bandeau de filtres : mêmes comboboxes « label en encoche » que EN11
           (nijac.css .combo-field). Fond orange très clair (skin
           nijac-skin-orange : var(--or-tint)), avec --strip-bg aligné dessus
           pour que l'encoche du label s'y fonde. */
        #menu-strip {
            --strip-bg: var(--or-tint, #fff1e6);
            background: var(--or-tint, #fff1e6);
            border-bottom: 1px solid #f6d8c2;
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
            flex-shrink: 0;
        }
        /* Badge de comptage « n / n ». nijac-liste-edit.css force
           #lbl-count{display:inline-block} (spécificité id > .count-badge) et
           casse donc le align-items de .count-badge : on rétablit inline-flex +
           align-items ici. + largeur mini et centrage horizontal du texte,
           la pastille étant placée au centre du bandeau entre deux spacers. */
        #lbl-count {
            display: inline-flex; align-items: center;
            justify-content: center; text-align: center; min-width: 5.5rem;
        }

        #ja-list-wrapper { flex: 1; overflow-y: auto; }

        /* Menu « Action » : même rendu que le menu Actions d'EN11 */
        .win-menu-wrap { position: relative; }
        .win-menu-btn { display: inline-flex; align-items: center; gap: .4rem; padding: .25rem .75rem; background: #fff; border: 1px solid #c8d4e8; border-radius: 4px; font-size: .83rem; cursor: pointer; white-space: nowrap; color: #212529; user-select: none; }
        .win-menu-btn:hover, .win-menu-btn.open { background: #ffe9d6; border-color: #e8b98f; }
        .win-menu-btn i.caret { font-size: .7rem; margin-left: .15rem; }
        .win-menu-drop { display: none; position: absolute; top: calc(100% + 2px); left: 0; min-width: 260px; background: #fff; border: 1px solid #c8d4e8; border-radius: 4px; box-shadow: 2px 4px 12px rgba(0,0,0,.15); z-index: 9000; padding: .25rem 0; }
        .win-menu-drop.open { display: block; }
        .win-menu-drop .drop-titre { padding: .25rem 1rem; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; color: #8a97ab; }
        .win-menu-drop .drop-item { display: flex; align-items: center; gap: .55rem; padding: .35rem 1rem; font-size: .84rem; color: #212529; cursor: pointer; white-space: nowrap; background: none; border: none; width: 100%; text-align: left; }
        .win-menu-drop .drop-item:hover { background: #ffe9d6; }
        .win-menu-drop .drop-item i { font-size: 1rem; width: 1.1rem; text-align: center; }
        .win-menu-drop .drop-sep { border: none; border-top: 1px solid #dee2e6; margin: .25rem 0; }
        /* Tableau : mêmes couleurs de corps qu'ED51 (zébrage bleu-gris, survol,
           filet de ligne) ; en-tête et pied en orange, comme le reste de l'écran
           (skin nijac-skin-orange : var(--or-700)). */
        #tbl-ja { width: 100%; font-size: .82rem; border-collapse: collapse; }
        #tbl-ja thead th {
            background: var(--or-700, #c2410c); color: #fff; font-weight: 600;
            padding: .35rem .5rem; position: sticky; top: 0; z-index: 2; white-space: nowrap;
        }
        #tbl-ja tbody tr:hover { background: #f0f4fa; }
        #tbl-ja tbody tr:nth-child(even) { background: #f8faff; }
        #tbl-ja tbody tr:nth-child(even):hover { background: #e8edf8; }
        #tbl-ja tbody tr.selected,
        #tbl-ja tbody tr.selected:hover { background: var(--or-sel, #ffd7bd); }
        #tbl-ja tbody td {
            padding: .28rem .5rem; border-bottom: 1px solid #e8edf5; vertical-align: middle;
        }
        .col-sort { cursor: pointer; user-select: none; }
        td.col-num { text-align: right; font-variant-numeric: tabular-nums; }
        td.col-center { text-align: center; }
        tr.ja-inactif td { color: #9aa5b8; }
        /* Pastille JA(1,2,3,N,I) — même rendu que EN11 */
        .badge-actif   { background: #d1fae5; color: #065f46; border-radius: 10px; padding: .1rem .45rem; font-size: .75rem; font-weight: 600; }
        .badge-inactif { background: #fee2e2; color: #991b1b; border-radius: 10px; padding: .1rem .45rem; font-size: .75rem; font-weight: 600; }

        /* Comboboxes Défisc. / JA1 : valeur « Oui » verte, « Non » rouge.
           (le color sur <option> est ignoré par Chrome/Edge Windows → classe en JS) */
        #menu-strip select.val-oui { color: #065f46; font-weight: 600; }
        #menu-strip select.val-non { color: #991b1b; font-weight: 600; }
        #sel-defisc option[value="1"], #sel-actif option[value="1"] { color: #065f46; }
        #sel-defisc option[value="0"], #sel-actif option[value="0"] { color: #991b1b; }
        /* JA défiscalisé ayant roulé mais CV = 0 ou énergie non renseignée → à relancer */
        tr.ja-defisc-incomplet td { color: #c0392b; font-weight: 700; }

        #import-result {
            margin: .6rem .75rem 0;
            padding: .75rem 1rem;
            border-radius: 6px;
            font-size: .82rem;
            position: relative;
            max-height: 45vh;
            overflow-y: auto;
        }
        #import-result.ok  { background:#d1fae5; border:1px solid #6ee7b7; color:#065f46; }
        #import-result.err { background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; }
        #import-result .ir-close {
            position: absolute; top: .4rem; right: .5rem;
            background: none; border: none; font-size: 1rem;
            opacity: .6; cursor: pointer; line-height: 1;
        }
        #import-result .ir-close:hover { opacity: 1; }
        #import-result h6 { font-size: .85rem; font-weight: 700; margin: .6rem 0 .3rem; }
        #import-result ul { margin: 0; padding-left: 1.1rem; }
        #import-result li { margin-bottom: .15rem; }
        #import-result .ir-search { color: inherit; font-weight: 600; text-decoration: underline; cursor: pointer; }
        #import-result .ir-search:hover { text-decoration: none; }
    </style>
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac-skin-orange.css') ?>">
    <script src="<?= base_url('asset/js/nijac-utils.js') ?>"></script>
</head>
<body>

<?= view('partials/page_header', [
    'phIcon' => 'person-vcard', 'phTitle' => 'Comptes EBP des JA', 'phCode' => 'ED55',
    'phCrumbLabel' => 'Défiscalisateur', 'phCrumbUrl' => site_url('defiscalisateur-menu'), 'phBackUrl' => site_url('defiscalisateur-menu'),
    'phCrumbColor' => '#ffe0c2', 'phBadgeColor' => '#ffe0c2',
]) ?>

<?= view('partials/toolbar', ['tbNomComplet' => $nomComplet, 'tbDepartement' => $departement]) ?>

<div id="split-container">

    <div id="panel-liste">
        <div id="menu-strip">
            <div class="win-menu-wrap">
                <button type="button" class="win-menu-btn" id="win-menu-trigger">
                    <i class="bi bi-grid-3x3-gap-fill"></i>Action
                    <i class="bi bi-chevron-down caret"></i>
                </button>
                <div class="win-menu-drop" id="win-menu-drop">
                    <div class="drop-titre">Importations</div>
                    <button type="button" class="drop-item" data-action="import-ebp" title="Importer une balance EBP (.csv)">
                        <i class="bi bi-upload"></i>Importer CSV (balance EBP)
                    </button>
                    <hr class="drop-sep">
                    <div class="drop-titre">Exportations</div>
                    <button type="button" class="drop-item" data-action="export-defisc" title="Rencontres CRA défiscalisées (choix de chaque rencontre) — JA avec kilométrage > 0">
                        <i class="bi bi-download"></i>Exporter Défisc. CSV
                    </button>
                    <button type="button" class="drop-item" data-action="export-sans-defisc" title="Rencontres CRA non défiscalisées (choix de chaque rencontre)">
                        <i class="bi bi-download"></i>Exporter Sans défisc. CSV
                    </button>
                    <button type="button" class="drop-item" data-action="export-sans-compte" title="Exporter les JA actifs du périmètre sans n° de compte EBP et avec un total dû">
                        <i class="bi bi-download"></i>Exporter les JA sans compte EBP (CSV)
                    </button>
                </div>
            </div>

            <span class="combo-field">
                <label for="sel-annee">Année civile</label>
                <select id="sel-annee" style="width:130px;">
                    <?php foreach ($annees as $a): ?>
                    <option value="<?= $a ?>" <?= $a === $anneeDefaut ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endforeach; ?>
                </select>
            </span>
            <span class="combo-field">
                <label for="sel-compte">Compte EBP</label>
                <select id="sel-compte">
                    <option value="">Tous</option>
                    <option value="sans" selected>Sans compte</option>
                    <option value="avec">Avec compte</option>
                </select>
            </span>
            <span class="combo-field">
                <label for="sel-defisc">Défisc.</label>
                <select id="sel-defisc">
                    <option value="">Tous</option>
                    <option value="1">Oui</option>
                    <option value="0">Non</option>
                </select>
            </span>
            <span class="combo-field">
                <label for="sel-actif">JA Actif</label>
                <select id="sel-actif">
                    <option value="">Tous</option>
                    <option value="1" selected>Oui</option>
                    <option value="0">Non</option>
                </select>
            </span>
            <span class="combo-field">
                <label for="sel-total">Total dû</label>
                <select id="sel-total" style="width:100px;">
                    <option value="">Tous</option>
                    <option value="0">= 0</option>
                    <option value="1">&gt; 0</option>
                </select>
            </span>
            <button type="button" class="btn btn-sm btn-light" id="btn-reset-filtres" title="Réinitialiser les filtres">
                <i class="bi bi-x-circle"></i>
            </button>

            <span style="flex:1"></span>
            <span class="count-badge" id="lbl-count">0 / 0</span>
            <span style="flex:1"></span>
            <span class="combo-field">
                <label for="search-input">Recherche</label>
                <input type="search" id="search-input" placeholder="Nom / prénom…" style="width:340px;">
            </span>
        </div>
        <input type="file" id="file-input-csv" accept=".csv" style="display:none">
        <div id="import-result" style="display:none;"></div>
        <div id="ja-list-wrapper">
            <table id="tbl-ja">
                <thead>
                    <tr>
                        <th class="col-sort" style="width:145px" data-col="7">N° compte EBP <span class="sort-icon">↕</span></th>
                        <th class="col-sort th-pk" style="width:110px" data-col="8" title="Numéro de licence FFTT (= Id JA)">N° de licence <span class="sort-icon">↕</span></th>
                        <th class="col-sort" data-col="0">Nom <span class="sort-icon">↕</span></th>
                        <th class="col-sort" data-col="1">Prénom <span class="sort-icon">↕</span></th>
                        <th class="col-sort" style="width:110px" data-col="2" title="Qualifications JA actives : 1, 2, 3, N, I">JA Actif <span class="sort-icon">↕</span></th>
                        <th class="col-sort" style="width:70px" data-col="3" title="Défiscalisation demandée">Défisc. <span class="sort-icon">↕</span></th>
                        <th class="col-sort" style="width:95px" data-col="4" title="Total des kilomètres arbitrés">Km total <span class="sort-icon">↕</span></th>
                        <th class="col-sort" style="width:55px" data-col="5" title="Puissance fiscale (CV)">CV <span class="sort-icon">↕</span></th>
                        <th class="col-sort" style="width:85px" data-col="6">Énergie <span class="sort-icon">↕</span></th>
                        <th class="col-sort" style="width:95px" data-col="9" title="Péages + kilomètres × taux kilométrique, nominations CRA">Total dû <span class="sort-icon">↕</span></th>
                    </tr>
                </thead>
                <tbody id="tbody-liste">
                    <tr><td colspan="10" class="text-center text-muted py-3">Chargement…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div id="panel-form">

        <div id="no-selection">Sélectionnez un JA dans la liste pour saisir son n° de compte EBP.</div>

        <div id="form-ja" style="display:none;">
            <div class="row g-2 mb-2">
                <div class="col-auto">
                    <span class="form-label d-block">N° de licence</span>
                    <div class="form-readonly" id="txt-licence"></div>
                </div>
                <div class="col-auto">
                    <span class="form-label d-block">Nom</span>
                    <div class="form-readonly" id="txt-nom"></div>
                </div>
                <div class="col-auto">
                    <span class="form-label d-block">Prénom</span>
                    <div class="form-readonly" id="txt-prenom"></div>
                </div>
                <div class="col-auto">
                    <span class="form-label d-block">JA Actif</span>
                    <div class="form-readonly" id="txt-actif"></div>
                </div>
            </div>

            <div id="grp-defisc" class="mb-2" style="display:none;">
                <span class="form-label d-block">Défiscalisation</span>
                <div class="form-readonly" id="txt-defisc"></div>
            </div>

            <hr>

            <div class="mb-2">
                <label class="form-label" for="txt-compte">N° de compte EBP</label>
                <input type="text" id="txt-compte" class="form-control form-control-sm" maxlength="20" style="max-width:220px;" placeholder="ex. 4010682">
                <div class="small text-muted mt-1">Laisser vide pour effacer le n° de compte.</div>
            </div>

            <div id="panel-boutons">
                <button class="btn btn-sm btn-enregistrer px-3" id="btn-enregistrer"><i class="bi bi-floppy me-1"></i>Enregistrer</button>
            </div>

            <div id="form-status" class="mt-3 small fw-bold"></div>
        </div>
    </div>
</div>

<?= view('partials/page_footer', ['pfStatusAlign' => 'left']) ?>

<script src="<?= base_url('asset/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('asset/js/bootstrap.bundle.min.js') ?>"></script>
<script>
'use strict';
const COMPTA_BASE = '<?= site_url('compta') ?>';
let lignes      = [];
let currentId   = null;
let searchTerm  = '';
const sortState = { col: null, asc: true };

function setStatus(msg, ok = true) {
    $('#form-status').text(msg).removeClass('text-danger text-success').addClass(ok ? 'text-success' : 'text-danger');
}
function fmtEuro(v) {
    return (parseFloat(v) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
}
function fmtKm(v) {
    return (parseFloat(v) || 0).toLocaleString('fr-FR');
}
function energie(l) {
    if (l.VehiculeElectrique == null || l.VehiculeElectrique === '') return '???';
    return +l.VehiculeElectrique ? 'Élec.' : 'Therm.';
}

function lignesFiltrees() {
    const term    = searchTerm.toLowerCase();
    const fCompte = $('#sel-compte').val();
    const fDefisc = $('#sel-defisc').val();
    const fActif  = $('#sel-actif').val();
    const fTotal  = $('#sel-total').val();
    return lignes.filter(l => {
        const aCompte = String(l.NumCompteEBP ?? '') !== '';
        if (fCompte === 'sans' && aCompte) return false;
        if (fCompte === 'avec' && !aCompte) return false;
        if (fDefisc !== '' && String(+l.Defiscalisation) !== fDefisc) return false;
        if (fActif !== '' && String(+!!niveauxJa(l)) !== fActif) return false;
        if (fTotal !== '' && String(+(+l.TotalDu > 0)) !== fTotal) return false;
        if (term && !`${l.Nom ?? ''} ${l.Prenom ?? ''}`.toLowerCase().includes(term)) return false;
        return true;
    });
}

// Valeur de tri d'une ligne pour la colonne demandée (Km / CV numériques).
// Qualifications JA actives, ex. « 1, 3, N » ; vide = aucune.
function niveauxJa(l) {
    return [['JA1', '1'], ['JA2', '2'], ['JA3', '3'], ['JAN', 'N'], ['JAI', 'I']]
        .filter(([c]) => +l[c]).map(([, n]) => n).join(', ');
}

function valeurTri(l, col) {
    const def = +l.Defiscalisation === 1;
    switch (col) {
        case 0:  return (l.Nom ?? '').toLowerCase();
        case 1:  return (l.Prenom ?? '').toLowerCase();
        case 2:  return niveauxJa(l);
        case 3:  return def ? 'oui' : 'non';
        case 4:  return parseFloat(l.KmTotal) || 0;
        case 5:  return def ? (parseInt(l.PuissanceFiscale, 10) || 0) : -1;
        case 6:  return def ? energie(l) : '';
        case 7:  return String(l.NumCompteEBP ?? '');
        case 8:  return parseInt(l.Id_JA, 10) || 0;
        case 9:  return parseFloat(l.TotalDu) || 0;
        default: return '';
    }
}

function trierAffichees(arr) {
    $('#tbl-ja .sort-icon').text('↕');
    if (sortState.col == null) return arr;
    const c = parseInt(sortState.col, 10);
    $(`#tbl-ja .col-sort[data-col="${c}"] .sort-icon`).text(sortState.asc ? '↑' : '↓');
    return arr.sort((a, b) => {
        const va = valeurTri(a, c), vb = valeurTri(b, c);
        const cmp = (typeof va === 'number' && typeof vb === 'number')
            ? va - vb
            : String(va).localeCompare(String(vb), 'fr');
        return sortState.asc ? cmp : -cmp;
    });
}

function chargerListe(selectId = null) {
    $.get(`${COMPTA_BASE}/ja-sans-compte`, { tous: 1, annee: $('#sel-annee').val() }, function (res) {
        if (!res.ok) { toast(res.msg, false); return; }
        lignes = res.data;
        renderListe();
        if (selectId) {
            const $tr = $(`#tbody-liste tr[data-id="${selectId}"]`);
            if ($tr.length) selectionnerLigne($tr);
        }
    }, 'json').fail(() => toast('Erreur réseau.', false));
}

function renderListe() {
    const $body = $('#tbody-liste').empty();
    const affichees = trierAffichees(lignesFiltrees());
    $('#lbl-count').text(`${affichees.length} / ${lignes.length}`);

    if (!affichees.length) {
        $body.append('<tr><td colspan="10" class="text-center text-muted py-3">Aucun JA.</td></tr>');
        return;
    }

    affichees.forEach(l => {
        const def = +l.Defiscalisation === 1;
        const cvManquant     = (parseInt(l.PuissanceFiscale, 10) || 0) === 0;
        const energieManquante = l.VehiculeElectrique == null || l.VehiculeElectrique === '';
        const aRelancer = def && (parseFloat(l.KmTotal) || 0) > 0 && (cvManquant || energieManquante);
        $('<tr>').attr('data-id', l.Id_JA)
            .toggleClass('ja-inactif', !niveauxJa(l))
            .toggleClass('ja-defisc-incomplet', aRelancer)
            .append(
            $('<td>').text(l.NumCompteEBP ?? ''),
            $('<td>').addClass('col-num').text(l.Id_JA),
            $('<td>').text(l.Nom ?? ''),
            $('<td>').text(l.Prenom ?? ''),
            $('<td>').addClass('col-center').html(niveauxJa(l)
                ? `<span class="badge-actif">${niveauxJa(l)}</span>`
                : '<span class="badge-inactif">Non</span>'),
            $('<td>').addClass('col-center').html(def
                ? '<span class="badge-actif">Oui</span>'
                : '<span class="badge-inactif">Non</span>'),
            $('<td>').addClass('col-num').text(fmtKm(l.KmTotal)),
            $('<td>').addClass('col-center').text(def ? (l.PuissanceFiscale ?? '') : ''),
            $('<td>').addClass('col-center').text(def ? energie(l) : ''),
            $('<td>').addClass('col-num').text(+l.TotalDu ? fmtEuro(l.TotalDu) : '')
        ).on('click', function () { selectionnerLigne($(this)); }).appendTo($body);
    });

    if (currentId) {
        const $tr = $(`#tbody-liste tr[data-id="${currentId}"]`);
        if ($tr.length) $tr.addClass('selected');
    }
}

function selectionnerLigne($tr) {
    $('#tbody-liste tr').removeClass('selected');
    $tr.addClass('selected');
    const id = +$tr.attr('data-id');
    const l  = lignes.find(x => x.Id_JA == id);
    if (!l) return;

    currentId = id;
    $('#no-selection').hide();
    $('#form-ja').show();
    $('#txt-licence').text(l.Id_JA ?? '');
    $('#txt-nom').text(l.Nom ?? '');
    $('#txt-prenom').text(l.Prenom ?? '');
    $('#txt-actif').text(niveauxJa(l) || 'Non');
    if (+l.Defiscalisation === 1) {
        const cv = l.PuissanceFiscale ? `${l.PuissanceFiscale} CV` : 'CV non renseigné';
        $('#txt-defisc').text(`${cv} · ${(+l.VehiculeElectrique ? 'électrique' : 'thermique')} · ${fmtKm(l.KmTotal)} km cumulés`);
        $('#grp-defisc').show();
    } else {
        $('#grp-defisc').hide();
    }
    $('#txt-compte').val(l.NumCompteEBP ?? '');
    setStatus('');
}

$('#btn-enregistrer').on('click', function () {
    if (!currentId) return;
    const val = $('#txt-compte').val().trim();
    $.post(`${COMPTA_BASE}/maj-compte`, { id_ja: currentId, num_compte: val })
        .done(function (res) {
            if (!res.ok) { toast(res.msg, false); setStatus(res.msg, false); return; }
            const l = lignes.find(x => x.Id_JA == currentId);
            if (l) l.NumCompteEBP = val;
            toast(res.msg);
            setStatus(res.msg);
            renderListe();
        })
        .fail(() => toast('Erreur réseau.', false));
});

$('#search-input').on('input', function () {
    searchTerm = $(this).val().trim();
    renderListe();
});
// Couleur de la valeur affichée des menus Défisc. / JA1 (Oui vert / Non rouge)
function colorerSelectOuiNon() {
    $('#sel-defisc, #sel-actif').each(function () {
        $(this).toggleClass('val-oui', this.value === '1')
               .toggleClass('val-non', this.value === '0');
    });
}
colorerSelectOuiNon();

$('#sel-compte, #sel-defisc, #sel-actif, #sel-total').on('change', function () {
    // « Total dû > 0 » doit montrer tous les JA à payer, inactifs et déjà dotés d'un compte compris
    if (this.id === 'sel-total' && this.value === '1') $('#sel-actif, #sel-compte').val('');
    colorerSelectOuiNon();
    renderListe();
});
$('#sel-annee').on('change', () => chargerListe(currentId));
$('#btn-reset-filtres').on('click', function () {
    const $a = $('#sel-annee'), defaut = '<?= $anneeDefaut ?>';
    if ($a.val() !== defaut) { $a.val(defaut); chargerListe(currentId); }
    searchTerm = '';
    $('#search-input').val('');
    $('#sel-compte').val('sans');
    $('#sel-defisc').val('');
    $('#sel-actif').val('1');
    $('#sel-total').val('');
    colorerSelectOuiNon();
    renderListe();
});

// ── Export CSV des frais par JA, rencontres avec (defisc = 1) ou sans (0) défiscalisation ──
function exporterDefiscCsv(defisc) {
    const annee = $('#sel-annee').val();
    $.get(`${COMPTA_BASE}/export-csv`, { annee, defisc })
        .done(function (res) {
            if (!res.ok) { toast(res.msg || 'Erreur.', false); return; }
            if (!res.csv || res.csv.indexOf('\n') === -1) { toast(defisc ? 'Aucun JA défiscalisé avec kilométrage à exporter.' : 'Aucun JA non défiscalisé à exporter.', false); return; }
            // BOM : Excel lit alors le fichier en UTF-8 (accents) ; sans effet sur le ré-import (en-tête ignoré).
            const blob = new Blob(['\uFEFF' + res.csv], { type: 'text/csv;charset=utf-8;' });
            const url  = URL.createObjectURL(blob);
            const a    = document.createElement('a');
            a.href = url; a.download = defisc ? `defiscalisation_ja_${annee}.csv` : `sans_defiscalisation_ja_${annee}.csv`; a.click();
            URL.revokeObjectURL(url);
            toast('Export téléchargé.');
        })
        .fail(() => toast('Erreur réseau.', false));
}

// ── Export CSV des JA sans compte EBP (liste déjà chargée, tous départements du périmètre) ──
function exporterSansCompteCsv() {
    const sans = lignes.filter(l => String(l.NumCompteEBP ?? '') === '' && niveauxJa(l) !== '' && +l.TotalDu > 0);   // actif (au moins une qualification JA) et total dû
    if (!sans.length) { toast('Aucun JA actif sans compte EBP avec un total dû.', false); return; }
    const cel = v => '"' + String(v ?? '').replace(/"/g, '""').replace(/^([=+\-@])/, "'$1") + '"';
    const csv = ['﻿N° licence;Nom;Prénom']
        .concat(sans.map(l => [l.Id_JA, l.Nom, l.Prenom].map(cel).join(';')))
        .join('\r\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    const a   = document.createElement('a');
    a.href = url; a.download = `ja_sans_compte_ebp_${$('#sel-annee').val()}.csv`; a.click();
    URL.revokeObjectURL(url);
    toast(`${sans.length} JA exporté(s).`);
}

// ── Menu Action : un clic sur une entrée lance l'action et referme le menu ──
$('#win-menu-trigger').on('click', function (e) {
    e.stopPropagation();
    $(this).toggleClass('open', $('#win-menu-drop').toggleClass('open').hasClass('open'));
});
$(document).on('click', function () { $('#win-menu-drop').removeClass('open'); $('#win-menu-trigger').removeClass('open'); });
$('#win-menu-drop').on('click', '.drop-item', function () {
    const v = this.dataset.action;
    if (v === 'import-ebp')              $('#file-input-csv').val('').trigger('click');
    else if (v === 'export-defisc')      exporterDefiscCsv(1);
    else if (v === 'export-sans-defisc') exporterDefiscCsv(0);
    else if (v === 'export-sans-compte') exporterSansCompteCsv();
});

// ── Import d'une balance EBP (.csv) ──────────────────────────────────────────
$('#file-input-csv').on('change', function () {
    const file = this.files[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('fichier', file);

    $('#import-result').hide();
    toast('Import en cours…');
    $.ajax({
        url: `${COMPTA_BASE}/import-ebp`, type: 'POST',
        data: fd, processData: false, contentType: false, dataType: 'json',
    }).done(function (res) {
        if (!res.ok) { afficherResultatImport(false, res.msg); return; }
        afficherResultatImport(true, res);
        chargerListe(currentId);
    }).fail(() => afficherResultatImport(false, 'Erreur réseau.'));
});

function afficherResultatImport(ok, res) {
    const $box = $('#import-result').removeClass('ok err').addClass(ok ? 'ok' : 'err');
    let html = '<button type="button" class="ir-close" title="Fermer">✕</button>';

    if (!ok) {
        html += `<div><strong>❌ ${escHtml(res)}</strong></div>`;
        $box.html(html).show();
        $box.find('.ir-close').on('click', () => $box.hide());
        return;
    }

    const g = { maj: [], inchange: [], introuvable: [], ambigu: [] };
    res.resultats.forEach(r => { (g[r.statut] || (g[r.statut] = [])).push(r); });

    const sect = (titre, arr, clickable) =>
        `<h6>${titre}</h6><ul>` + arr.map(r => {
            const nom = clickable
                ? `<a href="#" class="ir-search" data-nom="${escHtml(r.nom)}">${escHtml(r.nom)}</a>`
                : escHtml(r.nom);
            return `<li>${nom} → ${escHtml(r.compte)}</li>`;
        }).join('') + '</ul>';

    html += `<div><strong>✅ ${res.nb_maj} compte(s) mis à jour sur ${res.nb_lignes} ligne(s) analysée(s)</strong></div>`;
    if (g.introuvable.length) html += sect(`Sans correspondance (${g.introuvable.length}) — cliquer un nom pour le chercher dans la liste`, g.introuvable, true);
    if (g.ambigu.length)      html += sect(`Ambigus, non modifiés (${g.ambigu.length})`, g.ambigu, true);
    if (g.maj.length)         html += sect(`Renseignés (${g.maj.length})`, g.maj);
    if (g.inchange.length)    html += `<h6>Déjà à jour (${g.inchange.length})</h6>`;

    $box.html(html).show();
    $box.find('.ir-close').on('click', () => $box.hide());
    $box.find('.ir-search').on('click', function (e) {
        e.preventDefault();
        // Recherche sur le 1er mot (le nom de famille) : plus tolérant aux
        // écarts de graphie prénom (« JEANCLAUDE » vs « Jean-Claude »).
        const motNom = String($(this).data('nom')).trim().split(/\s+/)[0] || '';
        searchTerm = motNom.toLowerCase();
        $('#search-input').val(motNom);
        $('#sel-compte').val('');
        $('#sel-actif').val('');
        $('#sel-total').val('');
        colorerSelectOuiNon();
        renderListe();
        $('#ja-list-wrapper').scrollTop(0);
    });
}

// ── Tri sur clic en-tête (nijac-sortable-table.js chargé après ce script) ────
$(function () {
    nijacSortableTable('#tbl-ja thead th.col-sort', 'col', sortState, renderListe);
    chargerListe();
});
</script>
<script src="<?= base_url('asset/js/nijac-csrf.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-toast.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-sortable-table.js') ?>"></script>
<?= view('partials/alerte_parametres_frais') ?>
</body>
</html>

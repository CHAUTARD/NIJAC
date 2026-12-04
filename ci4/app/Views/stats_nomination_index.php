<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= csrf_hash() ?>">
<title>NIJAC – Statistiques des nominations (EN26)</title>
<link rel="stylesheet" href="<?= base_url('asset/css/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('asset/css/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('asset/css/nijac.css') ?>">
<style>
:root { --nom-green: #2e7d32; }
body { background:#f0f4fa; font-family:'Segoe UI',system-ui,sans-serif; }
#page-header { background:var(--nom-green); color:#fff; padding:.5rem 1.25rem; font-size:.9rem; font-weight:600; display:flex; align-items:center; gap:.75rem; }
#toolbar { background:#f8fafc; border-bottom:1px solid #dde5f0; padding:.3rem 1rem; font-size:.85rem; }

.wrap { max-width:1100px; margin:1rem auto 3rem; padding:0 1rem; }

.journee-bloc { background:#fff; border:1px solid #dee2e6; border-radius:8px; margin-bottom:1.25rem; overflow:hidden; }
.journee-titre { background:#e8f5e9; color:#2e7d32; font-weight:700; font-size:.9rem; padding:.5rem .85rem; cursor:pointer; user-select:none; list-style-position:inside; }
details.journee-bloc[open] .journee-titre { border-bottom:1px solid #c8e6c9; }
.journee-titre::marker { color:#2e7d32; }
.recap-scroll { overflow-x:auto; -webkit-overflow-scrolling:touch; }
table.recap { width:100%; border-collapse:collapse; font-size:.83rem; }
table.recap th { background:#f8f9fa; text-align:left; padding:.4rem .6rem; border-bottom:2px solid #dee2e6; white-space:nowrap; }
table.recap td { padding:.35rem .6rem; border-bottom:1px solid #f0f0f0; vertical-align:middle; }
table.recap tr:hover td { background:#f4f9f4; }
.div-badge { font-size:.68rem; font-weight:700; color:#fff; background:#1a3a6b; padding:.1rem .4rem; border-radius:3px; }
.cell-ja { white-space:nowrap; }
.statut-badge { font-size:.66rem; font-weight:700; padding:.1rem .45rem; border-radius:10px; }
.statut-badge.valide { background:#e8f5e9; color:#2e7d32; }
.statut-badge.envoye { background:#e3f2fd; color:#1565c0; }

table.tbl-sans tbody tr:nth-child(odd) td { background:#f2f6fb; }
table.tbl-sans tbody tr:nth-child(even) td { background:#e1eaf5; }
table.tbl-sans tbody tr:hover td { background:#cfdff2; }
tr.ligne-ja { cursor:pointer; }
#nom-ja-body tr.nom-passee.teinte0 td { background:#e3f5e1; }
#nom-ja-body tr.nom-passee.teinte1 td { background:#c8ebc4; }
#nom-ja-body tr.nom-avenir.teinte0 td { background:#e1effa; }
#nom-ja-body tr.nom-avenir.teinte1 td { background:#c3e0f6; }
tr.ligne-ja:hover td { background:#eef3fb; }
span.pastille-club { display:inline-block; min-width:2rem; padding:.05rem .6rem; text-align:center; border:1px solid #2e9e4f; border-radius:999px; background:#e6f6ea; color:#1e7e34; font-weight:700; }
table.tbl-sans td.nb { text-align:right; font-weight:700; font-variant-numeric:tabular-nums; }

details.dept-det { margin:.4rem 0; border:1px solid #d6e4f5; border-radius:8px; overflow:hidden; }
.dept-titre { font-size:.9rem; font-weight:700; color:#1565c0; background:#e3f2fd; padding:.45rem .8rem; cursor:pointer; user-select:none; list-style-position:inside; }
table.tbl-sans { width:100%; border-collapse:collapse; font-size:.85rem; background:#fff; }
table.tbl-sans th, table.tbl-sans td { padding:.35rem .7rem; border-bottom:1px solid #eee; text-align:left; }
table.tbl-sans th { background:#1a3a6b; color:#fff; }

/* Cartouche restauré « Clubs avec équipes en régionale » (préfixe reg-) */
#tbl-clubs-reg { width:100%; min-width:560px; border-collapse:collapse; font-size:.85rem; background:#fff; }
#tbl-clubs-reg th, #tbl-clubs-reg td { padding:.4rem .7rem; border-bottom:1px solid #eee; text-align:left; }
#tbl-clubs-reg th { background:#1a3a6b; color:#fff; }
#tbl-clubs-reg th.num, #tbl-clubs-reg td.num { text-align:right; font-variant-numeric:tabular-nums; }
#tbl-clubs-reg td.ratio { text-align:right; font-weight:700; font-variant-numeric:tabular-nums; white-space:nowrap; }
#tbl-clubs-reg tr.complet td.ratio { color:#2e7d32; }
#tbl-clubs-reg tr.court   td.ratio { color:#e65100; }
#tbl-clubs-reg .jauge { position:relative; height:6px; border-radius:3px; background:#e9edf3; margin-top:.2rem; overflow:hidden; }
#tbl-clubs-reg .jauge > span { position:absolute; inset:0 auto 0 0; background:var(--nom-green); border-radius:3px; }
#tbl-clubs-reg tr.court .jauge > span { background:#f0a020; }

#tbl-clubs { width:100%; min-width:560px; border-collapse:collapse; font-size:.85rem; background:#fff; }
#tbl-clubs th, #tbl-clubs td { padding:.4rem .7rem; border-bottom:1px solid #eee; text-align:left; }
#tbl-clubs th { background:#1a3a6b; color:#fff; }
#tbl-clubs th.num, #tbl-clubs td.num { text-align:right; font-variant-numeric:tabular-nums; }
#tbl-clubs thead th[data-col] { cursor:pointer; user-select:none; white-space:nowrap; }
#tbl-clubs thead th .sort-icon::after { margin-left:.25rem; font-size:.7rem; opacity:.6; }
#tbl-clubs thead th.sort-asc  .sort-icon::after { content:'▲'; opacity:1; }
#tbl-clubs thead th.sort-desc .sort-icon::after { content:'▼'; opacity:1; }
#tbl-clubs thead th[data-col]:not(.sort-asc):not(.sort-desc) .sort-icon::after { content:'⇅'; }
#tbl-clubs td.ecart { font-weight:700; }
#tbl-clubs td.ecart.neg { color:#c62828; }
#tbl-clubs td.ecart.pos { color:#2e7d32; }
#tbl-clubs td.arb-club { color:#6c757d; font-style:italic; background:#f8f9fa; }
.clubs-legende { font-size:.78rem; color:#6c757d; margin-top:.4rem; }
#tbl-clubs tfoot td { font-weight:700; background:#f8f9fa; border-top:2px solid #dee2e6; }
.club-code { color:#888; font-size:.75rem; }
h2.section { font-size:1rem; color:#1a3a6b; margin:1.5rem 0 .6rem; }

/* ── Sections repliables façon boutons-cartes (forme donnée en exemple) ── */
details.sect-btn { background:#fff; border:1px solid #e6e9f0; border-left:5px solid #ccc; border-radius:14px; box-shadow:0 1px 6px rgba(0,0,0,.06); margin:1rem 0; overflow:hidden; }
details.sect-btn > summary.sect-head { display:flex; align-items:center; gap:1rem; padding:1rem 1.1rem; cursor:pointer; user-select:none; list-style:none; }
details.sect-btn > summary.sect-head::-webkit-details-marker { display:none; }
.sect-head .sect-ico { flex-shrink:0; width:46px; height:46px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.25rem; }
.sect-head .sect-txt { flex:1; min-width:0; }
.sect-head .sect-titre { display:block; font-weight:700; font-size:1.05rem; color:#1f2937; }
.sect-head .sect-desc { display:block; font-size:.8rem; color:#6b7280; font-weight:400; margin-top:.15rem; }
.sect-head .sect-chev { flex-shrink:0; font-size:1.1rem; transition:transform .15s; }
details.sect-btn[open] > summary.sect-head .sect-chev { transform:rotate(90deg); }
details.sect-btn > .sect-body { padding:0 1.1rem 1.1rem; }
details.cal-accent  { border-left-color:#2e7d32; } .cal-accent  .sect-ico { background:#e8f5e9; color:#2e7d32; } .cal-accent  .sect-chev { color:#2e7d32; }
details.ja-accent   { border-left-color:#1565c0; } .ja-accent   .sect-ico { background:#e3f2fd; color:#1565c0; } .ja-accent   .sect-chev { color:#1565c0; }
details.club-accent { border-left-color:#e65100; } .club-accent .sect-ico { background:#fff3e0; color:#e65100; } .club-accent .sect-chev { color:#e65100; }
#chargement { text-align:center; color:#888; padding:2rem; }

/* ── Calendrier (repris d'EN22) : affichage permanent, mois repliés par défaut ── */
.cal-mois-grille { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:1rem; margin-bottom:1rem; align-items:start; }
.cal-mois { border:1px solid #d0d8e8; border-radius:10px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,.07); background:#fff; }
.cal-mois-titre { background:#1a3a6b; color:#fff; font-size:.95rem; font-weight:700; padding:.5rem .7rem; cursor:pointer; user-select:none; list-style-position:inside; }
.cal-mois-titre::marker { color:#fff; }
.cal-mois-nb { float:right; font-weight:400; font-size:.8rem; opacity:.85; }
.cal-semaine-header { display:grid; grid-template-columns:repeat(7,1fr); text-align:center; font-size:.78rem; font-weight:700; color:#888; padding:.35rem 0 .1rem; }
.cal-grid { display:grid; grid-template-columns:repeat(7,1fr); padding:.3rem .35rem .5rem; }
.cal-jour { aspect-ratio:1; display:flex; align-items:center; justify-content:center; border-radius:50%; font-size:.9rem; margin:2px; user-select:none; }
.cal-jour.vide { color:transparent; }
.cal-jour.jour-j { font-weight:700; cursor:pointer; background:var(--nom-green); color:#fff; transition:filter .12s, transform .1s; }
.cal-jour.jour-j:hover { filter:brightness(1.12); transform:scale(1.1); }
.cal-jour.today { outline:2px solid #1a3a6b; outline-offset:1px; }

/* ── Adaptation smartphone ──────────────────────────────────────────────── */
@media (max-width: 640px) {
    #page-header { padding:.5rem .8rem; }
    #toolbar { padding:.3rem .8rem; flex-wrap:wrap; }
    .wrap { padding:0 .6rem; margin:.6rem auto 2rem; }
    h2.section { font-size:.95rem; margin:1.1rem 0 .5rem; }
    details.sect-btn { margin:.8rem 0; }
    .sect-head .sect-titre { font-size:1rem; }

    /* Tableau récap : masquer Poule + Heure, resserrer, combo plus étroite */
    table.recap th:nth-child(3), table.recap td:nth-child(3),
    table.recap th:nth-child(4), table.recap td:nth-child(4) { display:none; }
    table.recap { font-size:.8rem; }
    table.recap th, table.recap td { padding:.3rem .35rem; }
    .cell-ja { white-space:normal; }

    .cal-mois-grille { grid-template-columns:1fr; gap:.75rem; }
    .cal-mois-titre { font-size:.9rem; }
    .cal-jour { font-size:.95rem; }
}
</style>
    <script src="<?= base_url('asset/js/nijac-utils.js') ?>"></script>
</head>
<body>

<?= view('partials/page_header', [
    'phIcon' => 'bar-chart-line-fill', 'phTitle' => 'Statistiques des nominations', 'phCode' => 'EN26',
    'phCrumbLabel' => 'Nomination JA', 'phCrumbUrl' => site_url('nomination'), 'phBackUrl' => site_url('nomination'),
    'phCrumbColor' => '#d0f0d0', 'phBadgeColor' => '#d0f0d0',
]) ?>

<?= view('partials/toolbar', ['tbNomComplet' => $nomComplet, 'tbDepartement' => $departement, 'tbShowPwdWarning' => false]) ?>

<div class="wrap">

    <div id="chargement"><span class="spinner-border spinner-border-sm me-2"></span>Chargement…</div>

    <div id="contenu" style="display:none">
        <details class="sect-btn cal-accent" open>
        <summary class="sect-head">
            <span class="sect-ico"><i class="bi bi-calendar3"></i></span>
            <span class="sect-txt">
                <span class="sect-titre">Calendrier</span>
                <span class="sect-desc">Cliquer un mois pour voir ses dates, puis une date pour ouvrir la journée</span>
            </span>
            <i class="bi bi-chevron-right sect-chev"></i>
        </summary>
        <div class="sect-body"><div id="cal-grille" class="cal-mois-grille"></div></div>
        </details>

        <h2 class="section"><i class="bi bi-list-check me-1"></i>Journées de rencontre</h2>
        <div id="journees"></div>

        <details class="sect-btn ja-accent">
        <summary class="sect-head">
            <span class="sect-ico"><i class="bi bi-person-badge"></i></span>
            <span class="sect-txt">
                <span class="sect-titre">JA nominés</span>
                <span class="sect-desc">Nombre de nominations par juge-arbitre</span>
            </span>
            <i class="bi bi-chevron-right sect-chev"></i>
        </summary>
        <div class="sect-body">
        <div id="compteurs-body"></div>
        </div>
        </details>

        <details class="sect-btn ja-accent">
        <summary class="sect-head">
            <span class="sect-ico"><i class="bi bi-person-x"></i></span>
            <span class="sect-txt">
                <span class="sect-titre">JA sans nomination <span class="badge bg-secondary" id="nb-ja-sans"></span></span>
                <span class="sect-desc">JA actifs (JA1) de la ligue n’ayant aucune nomination, par département</span>
            </span>
            <i class="bi bi-chevron-right sect-chev"></i>
        </summary>
        <div class="sect-body" id="ja-sans-body"></div>
        </details>

        <details class="sect-btn ja-accent">
        <summary class="sect-head">
            <span class="sect-ico"><i class="bi bi-receipt"></i></span>
            <span class="sect-txt">
                <span class="sect-titre">JA en défiscalisation <span class="badge bg-secondary" id="nb-ja-defisc"></span></span>
                <span class="sect-desc">JA de la ligue ayant demandé la défiscalisation (carte grise, attestation, péage, km), par département</span>
            </span>
            <i class="bi bi-chevron-right sect-chev"></i>
        </summary>
        <div class="sect-body" id="ja-defisc-body"></div>
        </details>

        <details class="sect-btn club-accent">
        <summary class="sect-head">
            <span class="sect-ico"><i class="bi bi-building"></i></span>
            <span class="sect-txt">
                <span class="sect-titre">Clubs avec équipes en régionale</span>
                <span class="sect-desc">Nominations faites par les JA du club sur le nombre à effectuer
                    (<span id="reg-coef-nat"></span> par équipe nationale, <span id="reg-coef-reg"></span> par équipe régionale)</span>
            </span>
            <i class="bi bi-chevron-right sect-chev"></i>
        </summary>
        <div class="sect-body">
        <div class="recap-scroll">
        <table id="tbl-clubs-reg">
            <thead><tr>
                <th>Club</th>
                <th class="num">Éq. rég.</th>
                <th class="num">Éq. nat.</th>
                <th class="num">Réalisées</th>
                <th class="num">À effectuer</th>
                <th class="ratio">Avancement</th>
            </tr></thead>
            <tbody id="reg-clubs-body"></tbody>
        </table>
        </div>
        </div>
        </details>

        <details class="sect-btn club-accent">
        <summary class="sect-head">
            <span class="sect-ico"><i class="bi bi-building"></i></span>
            <span class="sect-txt">
                <span class="sect-titre">Prestations par club</span>
                <span class="sect-desc">Prestations dues (Nationale × <span id="coef-nat"></span> · Régionale × <span id="coef-reg"></span>)
                    et prestations faites par les JA du club (nominations des rencontres jouées, toutes prestations)</span>
            </span>
            <i class="bi bi-chevron-right sect-chev"></i>
        </summary>
        <div class="sect-body">
        <div class="d-flex align-items-end flex-wrap gap-2 mb-2" style="--strip-bg:#fff">
            <span class="combo-field">
                <label for="sel-dept-club">Département</label>
                <select id="sel-dept-club"><option value="">Tous les départements</option></select>
            </span>
            <span class="badge bg-secondary mb-2" id="nb-clubs"></span>
            <span class="ms-auto" id="wrap-export-csv" tabindex="0">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-export-csv">
                    <i class="bi bi-filetype-csv me-1"></i>Exporter CSV
                </button>
            </span>
        </div>
        <div class="recap-scroll">
        <table id="tbl-clubs">
            <thead><tr>
                <th data-col="Nom">Club<span class="sort-icon"></span></th>
                <th class="num" data-col="NbNat">Éq. nationale<span class="sort-icon"></span></th>
                <th class="num" data-col="NbReg">Éq. régionale<span class="sort-icon"></span></th>
                <th class="num" data-col="Quota">Prestations dues<span class="sort-icon"></span></th>
                <th class="num" data-col="NbNom">Prestations faites<span class="sort-icon"></span></th>
                <th class="num" data-col="NbClub" title="Part des prestations faites réalisée en arbitrage club — incluse dans Prestations faites">dont arbitrages club<span class="sort-icon"></span></th>
                <th class="num" data-col="Ecart">Écart<span class="sort-icon"></span></th>
            </tr></thead>
            <tbody id="clubs-body"></tbody>
            <tfoot id="clubs-foot"></tfoot>
        </table>
        </div>
        <div class="clubs-legende"><i class="bi bi-info-circle me-1"></i>Écart = prestations faites − prestations dues.
            Prestations faites inclut les arbitrages club (colonne « dont arbitrages club »).</div>
        </div>
        </details>
    </div>

</div>

<div class="modal fade" id="modal-nom-ja" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Nominations de <span id="nom-ja-nom"></span> <span class="badge bg-secondary" id="nom-ja-nb"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body" id="nom-ja-body"></div>
    </div>
  </div>
</div>

<script src="<?= base_url('asset/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('asset/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-csrf.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-sortable-table.js') ?>"></script>
<script>
'use strict';

const DATA_URL = '<?= site_url('stats-nomination/data') ?>';
const JA_URL   = '<?= site_url('stats-nomination/ja') ?>';


function fmtDate(d) {
    if (!d) return '';
    const [y, m, j] = d.split('-');
    return `${j}/${m}/${y}`;
}

function statutBadge(r) {
    if (!r.IdJaAffecte) return '';
    if (parseInt(r.EmailEnvoye) === 1) return '<span class="statut-badge envoye">Convoqué</span>';
    return '<span class="statut-badge valide">Validé</span>';   // une nomination existante est toujours valide
}

// ── Calendrier de sélection (repris d'EN22) ──────────────────────────────────
const MOIS_NOMS    = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
const JOURS_COURTS = ['L','M','M','J','V','S','D'];

function buildCalendrier(groupes) {
    // Mois actuellement ouverts, à rouvrir après un rechargement (charger() re-render tout).
    const moisOuverts = new Set(
        [...document.querySelectorAll('#cal-grille details.cal-mois[open]')].map(d => d.dataset.mois)
    );

    // Regroupe les journées par mois (clé "annee-mois"), dans l'ordre chronologique.
    const parMois = new Map();
    groupes.forEach(g => {
        const [y, m] = g.date.split('-');
        const cle = `${y}-${parseInt(m, 10) - 1}`;
        if (!parMois.has(cle)) parMois.set(cle, { annee: +y, mois: parseInt(m, 10) - 1, dates: {} });
        parMois.get(cle).dates[g.date] = { cle: g.journee + '|' + g.date, journee: g.journee, nb: g.lignes.length };
    });

    if (!parMois.size) { $('#cal-grille').html('<p class="text-muted">Aucune journée.</p>'); return; }

    const today = new Date(); today.setHours(0, 0, 0, 0);
    let html = '';
    parMois.forEach((info, cle) => {
        html += buildMois(info.annee, info.mois, info.dates, today, moisOuverts.has(cle));
    });
    $('#cal-grille').html(html);
}

function buildMois(annee, mois, parDate, today, ouvert) {
    const nbJournees = Object.keys(parDate).length;
    let h = `<details class="cal-mois" data-mois="${annee}-${mois}"${ouvert ? ' open' : ''}>
        <summary class="cal-mois-titre">${MOIS_NOMS[mois]} ${annee}<span class="cal-mois-nb">${nbJournees} journée${nbJournees > 1 ? 's' : ''}</span></summary>
        <div class="cal-semaine-header">` + JOURS_COURTS.map(j => `<span>${j}</span>`).join('') + '</div><div class="cal-grid">';
    const premier = (new Date(annee, mois, 1).getDay() + 6) % 7;
    for (let i = 0; i < premier; i++) h += '<div class="cal-jour vide"></div>';
    const nbJours = new Date(annee, mois + 1, 0).getDate();
    for (let j = 1; j <= nbJours; j++) {
        const ds   = `${annee}-${String(mois + 1).padStart(2, '0')}-${String(j).padStart(2, '0')}`;
        const day  = parDate[ds];
        let cls = 'cal-jour';
        if (day) cls += ' jour-j';
        if (new Date(annee, mois, j).getTime() === today.getTime()) cls += ' today';
        h += day
            ? `<div class="${cls}" data-cle="${escHtml(day.cle)}" title="Journée ${escHtml(day.journee)} — ${day.nb} rencontre(s)">${j}</div>`
            : `<div class="${cls}">${j}</div>`;
    }
    return h + '</div></details>';
}

$(document).on('click', '.cal-jour.jour-j', function () {
    const $bloc = $('details.journee-bloc[data-cle="' + $(this).data('cle') + '"]');
    if (!$bloc.length) return;
    $bloc.css('display', '').prop('open', true);   // révèle + ouvre la journée choisie
    $bloc[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
});

function rendu(res) {
    // Regroupement par journée (les rencontres arrivent déjà triées)
    const groupes = [];
    let cle = null;
    res.rencontres.forEach(r => {
        const k = r.Journee + '|' + r.Date;
        if (k !== cle) { groupes.push({ journee: r.Journee, date: r.Date, lignes: [] }); cle = k; }
        groupes[groupes.length - 1].lignes.push(r);
    });

    // Mémorise les journées actuellement ouvertes pour les rouvrir après un rechargement
    // (charger() re-render tout). Par défaut aucune n'est ouverte.
    const ouverts = new Set(
        [...document.querySelectorAll('details.journee-bloc[open]')].map(d => d.dataset.cle)
    );

    let html = '';
    if (!groupes.length) html = '<p class="text-muted">Aucune rencontre dans votre périmètre.</p>';
    groupes.forEach(g => {
        const cle    = g.journee + '|' + g.date;
        const visible = ouverts.has(cle);   // masquée par défaut ; révélée via le calendrier
        html += `<details class="journee-bloc" data-cle="${escHtml(cle)}"${visible ? ' open' : ' style="display:none"'}>
            <summary class="journee-titre">Journée ${escHtml(g.journee)} — ${fmtDate(g.date)}</summary>
            <div class="recap-scroll">
            <table class="recap">
                <thead><tr><th>Div.</th><th>Rencontre</th><th>Poule</th><th>Heure</th><th>Juge-arbitre</th><th>Statut</th></tr></thead>
                <tbody>`;
        g.lignes.forEach(r => {
            const color = r.DivisionColor || '#1a3a6b';
            html += `<tr data-renc="${r.Id_Rencontre}">
                <td><span class="div-badge" style="background:${escHtml(color)}">${escHtml(r.DivisionCode)}</span></td>
                <td>${escHtml(r.NomDom)} <span class="text-muted">vs</span> ${escHtml(r.NomExt || '')}</td>
                <td>${escHtml(r.Poule || '')}</td>
                <td>${escHtml((r.Heure || '').slice(0,5))}</td>
                <td class="cell-ja">${r.IdJaAffecte ? escHtml(r.NomJaAffecte) : '<span class="text-muted">—</span>'}</td>
                <td class="cell-statut">${statutBadge(r)}</td>
            </tr>`;
        });
        html += '</tbody></table></div></details>';
    });
    $('#journees').html(html);

    // Listes par département (JA nominés, JA sans nomination) : une section repliable par département,
    // fermée par défaut ; l'état ouvert est conservé au rechargement (charger() re-render tout).
    const nomsDept = res.nomsDept || {};
    const ouvertsDept = new Set([...document.querySelectorAll('details.dept-det[open]')].map(d => d.dataset.cle));
    function sectionsParDept(liste, prefixe, enTete, ligne, vide) {
        if (!liste.length) return vide;
        const parDept = new Map();
        liste.forEach(x => {
            const d = String(x.CodeDept ?? '');
            if (!parDept.has(d)) parDept.set(d, []);
            parDept.get(d).push(x);
        });
        let h = '';
        parDept.forEach((items, d) => {
            const cle = prefixe + '|' + d;
            const titre = d ? escHtml(d) + (nomsDept[d] ? ' — ' + escHtml(nomsDept[d]) : '') : 'Département non renseigné';
            h += `<details class="dept-det" data-cle="${escHtml(cle)}"${ouvertsDept.has(cle) ? ' open' : ''}>
                <summary class="dept-titre">${titre} <span class="badge bg-secondary">${items.length}</span></summary>
                <div class="recap-scroll"><table class="tbl-sans"><thead><tr>${enTete}</tr></thead><tbody>${items.map(ligne).join('')}</tbody></table></div>
                </details>`;
        });
        return h;
    }

    // Cartouche « JA nominés » : classés par département puis par nombre de nominations décroissant (ordre du serveur)
    $('#compteurs-body').html(sectionsParDept(res.compteurs, 'nom',
        '<th>Juge-arbitre</th><th style="text-align:right">CRA</th><th style="text-align:right">Club</th><th style="text-align:right">Total</th><th></th>',
        c => `<tr class="ligne-ja" data-id="${escHtml(c.Id_JA)}" title="Double-clic : voir les nominations"><td>${escHtml(c.Nom + ' ' + c.Prenom)}</td><td class="nb">${escHtml(c.NbCra ?? 0)}</td><td class="nb">${escHtml(c.NbClub ?? 0)}</td><td class="nb">${(+c.NbCra === 0 && +c.NbClub > 0) ? '<span class="pastille-club" title="Arbitrages club uniquement">' + escHtml(c.Nb) + '</span>' : escHtml(c.Nb)}</td><td style="text-align:center"><button type="button" class="btn btn-sm btn-outline-primary py-0 btn-voir-nom" title="Voir les nominations"><i class="bi bi-eye"></i></button></td></tr>`,
        '<p class="text-muted mb-0">Aucune nomination.</p>'));

    // Cartouche « JA sans nomination » (licence, prénom, nom)
    const jaSans = res.jaSans || [];
    $('#ja-sans-body').html(sectionsParDept(jaSans, 'sans',
        '<th>N° licence</th><th>Prénom</th><th>Nom</th>',
        j => `<tr><td>${escHtml(j.Id_JA)}</td><td>${escHtml(j.Prenom)}</td><td>${escHtml(j.Nom)}</td></tr>`,
        '<p class="text-muted mb-0">Tous les JA actifs de la ligue ont au moins une nomination.</p>'));
    $('#nb-ja-sans').text(jaSans.length);

    // Cartouche « JA en défiscalisation » (licence, prénom, nom, puissance fiscale, véhicule électrique)
    const jaDefisc = res.jaDefisc || [];
    $('#ja-defisc-body').html(sectionsParDept(jaDefisc, 'defisc',
        '<th>N° licence</th><th>Prénom</th><th>Nom</th><th style="text-align:right">Puissance fiscale</th><th>Véhicule électrique</th><th>Carte grise</th><th>Attestation signée</th><th style="text-align:right">Péage</th><th style="text-align:right">Km</th>',
        j => `<tr><td>${escHtml(j.Id_JA)}</td><td>${escHtml(j.Prenom)}</td><td>${escHtml(j.Nom)}</td><td class="nb">${j.PuissanceFiscale === null ? '<span class="text-muted">non renseignée</span>' : escHtml(j.PuissanceFiscale) + ' CV'}</td><td>${parseInt(j.VehiculeElectrique) === 1 ? 'Oui' : 'Non'}</td><td>${+j.CarteGrise ? 'Déposée' : '<span class="text-muted">—</span>'}</td><td>${+j.Attestation ? 'Signée' : '<span class="text-muted">—</span>'}</td><td class="nb">${(+j.Peage).toFixed(2).replace('.', ',')} €</td><td class="nb">${escHtml(j.Kilometre)} km</td></tr>`,
        '<p class="text-muted mb-0">Aucun JA n’a demandé la défiscalisation.</p>'));
    $('#nb-ja-defisc').text(jaDefisc.length);

    // Cartouche restauré « Clubs avec équipes en régionale » — nominations faites par les JA du club / nombre à effectuer
    $('#reg-coef-nat').text('× ' + (res.coefNat ?? ''));
    $('#reg-coef-reg').text('× ' + (res.coefReg ?? ''));
    let regBody = '';
    const regClubs = res.clubsRegionale || [];
    if (!regClubs.length) regBody = '<tr><td colspan="6" class="text-muted">Aucun club avec équipe en régionale dans votre périmètre.</td></tr>';
    regClubs.forEach(k => {
        const quota = parseInt(k.Quota) || 0;
        const nom   = parseInt(k.NbNom) || 0;
        const pct   = quota ? Math.min(100, Math.round(nom / quota * 100)) : 0;
        const cls   = quota && nom >= quota ? 'complet' : 'court';
        regBody += `<tr class="${cls}">
            <td>${escHtml(k.Nom)}</td>
            <td class="num">${escHtml(k.NbReg)}</td>
            <td class="num">${escHtml(k.NbNat)}</td>
            <td class="num">${nom}</td>
            <td class="num">${quota}</td>
            <td class="ratio">${nom} / ${quota}
                <div class="jauge"><span style="width:${pct}%"></span></div>
            </td>
        </tr>`;
    });
    $('#reg-clubs-body').html(regBody);

    // Cartouche « Prestations par club »
    $('#coef-nat').text(res.coefNat ?? '');
    $('#coef-reg').text(res.coefReg ?? '');
    clubs = res.clubs || [];
    const $sel = $('#sel-dept-club'), deptChoisi = $sel.val();
    $sel.find('option:not(:first)').remove();
    (res.deptsClubs || []).forEach(d => $sel.append($('<option>').val(d.code).text(d.nom ? `${d.code} — ${d.nom}` : d.code)));
    $sel.val($sel.find(`option[value="${deptChoisi}"]`).length ? deptChoisi : '');   // conservé au rechargement
    rendreClubs();

    buildCalendrier(groupes);   // affichage permanent ; mois repliés par défaut, état conservé au rechargement

    $('#chargement').hide();
    $('#contenu').show();
}

// ── Prestations par club : filtre département, tri (club alphabétique par défaut), totaux, export CSV ──
// [EN26-CLUBS-PUR] fonctions sans DOM (extraites par le test node du scratchpad)
const collFr = new Intl.Collator('fr', { sensitivity: 'base' });   // insensible casse + accents

function lignesClubsVisibles(clubs, dept, tri) {
    const col = tri.col, sens = tri.asc ? 1 : -1;
    return clubs.filter(k => !dept || k.Dept === dept).sort((a, b) => sens * (col === 'Nom'
        ? collFr.compare(String(a.Nom), String(b.Nom))
        : (a[col] - b[col]) || collFr.compare(String(a.Nom), String(b.Nom))));
}

function totauxClubs(lignes) {
    // NbNom inclut déjà les arbitrages club ; NbClub (leur part) a son propre total, jamais réadditionné
    const tot = { NbNat: 0, NbReg: 0, Quota: 0, NbNom: 0, NbClub: 0, Ecart: 0 };
    lignes.forEach(k => Object.keys(tot).forEach(c => tot[c] += k[c]));
    return tot;
}

function csvCellule(v) {
    let s = String(v ?? '');
    if (typeof v === 'string' && /^[=+\-@]/.test(s)) s = "'" + s;   // anti-injection de formule (cf. csvSafe())
    return /[;"\r\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
}

function csvClubs(lignes) {
    const t = totauxClubs(lignes);
    const rows = [['Département', 'Id club', 'Club', 'Équipes Nationale', 'Équipes Régionale', 'Prestations dues', 'Prestations faites', 'Dont arbitrages club', 'Écart']]
        .concat(lignes.map(k => [String(k.Dept), String(k.Id_Club), String(k.Nom), k.NbNat, k.NbReg, k.Quota, k.NbNom, k.NbClub, k.Ecart]))
        .concat([['TOTAL', '', '', t.NbNat, t.NbReg, t.Quota, t.NbNom, t.NbClub, t.Ecart]]);
    return '\uFEFF' + rows.map(r => r.map(csvCellule).join(';')).join('\r\n') + '\r\n';
}
// [/EN26-CLUBS-PUR]

let clubs = [];
let clubsAffiches = [];
const triClubs = { col: 'Nom', asc: true };

function rendreClubs() {
    const lignes = clubsAffiches = lignesClubsVisibles(clubs, $('#sel-dept-club').val() || '', triClubs);
    const tot = totauxClubs(lignes);
    const ecartTd = e => `<td class="num ecart ${e < 0 ? 'neg' : e > 0 ? 'pos' : ''}">${e > 0 ? '+' : ''}${e}</td>`;
    let h = '';
    lignes.forEach(k => {
        h += `<tr data-dept="${escHtml(k.Dept)}">
            <td>${escHtml(k.Nom)} <span class="club-code">${escHtml(k.Id_Club)}</span></td>
            <td class="num">${k.NbNat}</td>
            <td class="num">${k.NbReg}</td>
            <td class="num">${k.Quota}</td>
            <td class="num">${k.NbNom}</td>
            <td class="num arb-club">${k.NbClub}</td>
            ${ecartTd(k.Ecart)}
        </tr>`;
    });
    $('#clubs-body').html(h || '<tr><td colspan="7" class="text-muted">Aucun club.</td></tr>');
    $('#clubs-foot').html(lignes.length ? `<tr><td>Total</td><td class="num">${tot.NbNat}</td><td class="num">${tot.NbReg}</td>
        <td class="num">${tot.Quota}</td><td class="num">${tot.NbNom}</td><td class="num arb-club">${tot.NbClub}</td>${ecartTd(tot.Ecart)}</tr>` : '');
    $('#nb-clubs').text(lignes.length + ' club' + (lignes.length > 1 ? 's' : ''));
    $('#btn-export-csv').prop('disabled', !lignes.length);
    $('#wrap-export-csv').attr('title', lignes.length ? '' : 'Aucun club affiché : rien à exporter');
}

nijacSortableTable('#tbl-clubs thead th[data-col]', 'col', triClubs, rendreClubs, false);
$('#sel-dept-club').on('change', rendreClubs);

$('#btn-export-csv').on('click', function () {
    if (!clubsAffiches.length) return;
    const d = new Date(), p = n => String(n).padStart(2, '0');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csvClubs(clubsAffiches)], { type: 'text/csv;charset=utf-8' }));
    a.download = `prestations-par-club-${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}.csv`;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
});

let dernierChargement = 0;

// Double-clic sur un JA nominé (ou bouton œil) : liste de ses nominations dans une popup
$(document).on('dblclick click', 'tr.ligne-ja', function (e) {
    if (e.type === 'click' && !$(e.target).closest('.btn-voir-nom').length) return;
    const id = $(this).data('id');
    $('#nom-ja-nom').text($(this).find('td:first').text());
    $('#nom-ja-nb').text('');
    $('#nom-ja-body').html('<p class="text-muted mb-0">Chargement…</p>');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-nom-ja')).show();
    $.get(JA_URL, { id: id }, function (r) {
        if (!r.ok) { $('#nom-ja-body').html('<p class="text-danger mb-0">' + escHtml(r.err || 'Erreur.') + '</p>'); return; }
        $('#nom-ja-nb').text(r.lignes.length);
        let teinte = 1, derniere = null;
        const d0 = new Date(), aujourdhui = d0.getFullYear() + '-' + String(d0.getMonth() + 1).padStart(2, '0') + '-' + String(d0.getDate()).padStart(2, '0');
        $('#nom-ja-body').html(r.lignes.length
            ? '<table class="tbl-sans"><thead><tr><th>Date</th><th>Division</th><th>Rencontre</th></tr></thead><tbody>'
              + r.lignes.map(l => { const dt = String(l.Date).substr(0, 10); if (dt !== derniere) { teinte = 1 - teinte; derniere = dt; } return `<tr class="${dt < aujourdhui ? 'nom-passee' : 'nom-avenir'} teinte${teinte}"><td>${escHtml(fmtDate(l.Date))}${l.Heure ? ' ' + escHtml(String(l.Heure).substr(0, 5)) : ''}</td><td>${escHtml(l.DivisionCode)}${l.Poule ? ' ' + escHtml(l.Poule) : ''}</td><td>${escHtml(l.NomDom)} – ${escHtml(l.NomExt || '')}</td></tr>`; }).join('')
              + '</tbody></table>'
            : '<p class="text-muted mb-0">Aucune nomination.</p>');
    }, 'json').fail(function () { $('#nom-ja-body').html('<p class="text-danger mb-0">Erreur réseau.</p>'); });
});

function charger() {
    dernierChargement = Date.now();
    $.get(DATA_URL, function (res) {
        if (!res.ok) { nijacToast(res.err || 'Erreur de chargement', 'danger'); return; }
        rendu(res);
    }, 'json').fail(() => nijacToast('Erreur réseau', 'danger'));
}

$(charger);

// Fenêtre ouverte à côté d'EN14 : les nominations y changent pendant qu'elle reste ouverte. On rafraîchit
// au retour sur l'onglet (au plus toutes les 15 s) ; les mois / journées ouverts sont conservés par rendu().
document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible' && Date.now() - dernierChargement > 15000) charger();
});
</script>
<script src="<?= base_url('asset/js/nijac-toast.js') ?>"></script>
</body>
</html>

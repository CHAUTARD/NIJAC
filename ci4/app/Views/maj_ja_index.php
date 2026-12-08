<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>NIJAC – Mise à jour des JA (EN16)</title>

    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac-chrome.css') ?>">

    <style>
        :root { --ph-bg: #2e7d32; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f0f4fa; min-height: 100vh; display: flex; flex-direction: column; }
        main { flex: 1; width: 100%; max-width: 1400px; margin: 0 auto; padding: 1.2rem; font-size: .88rem; line-height: 1.7; }
        #xlsx-log { max-height: 320px; overflow-y: auto; font-size: .78rem; background: #f8fafc; border: 1px solid #e0e8f0; border-radius: 4px; padding: .5rem; font-family: monospace; }
    </style>
    <script src="<?= base_url('asset/js/nijac-utils.js') ?>"></script>
</head>
<body>

<?= view('partials/page_header', [
    'phIcon' => 'calendar-month-fill', 'phTitle' => 'Mise à jour des JA', 'phCode' => 'EN16',
    'phCrumbLabel' => 'Paramètres', 'phCrumbUrl' => site_url('admin-menu') . '#tab-mensuel', 'phBackUrl' => site_url('admin-menu') . '#tab-mensuel',
]) ?>
<?= view('partials/toolbar', ['tbNomComplet' => $nomComplet, 'tbDepartement' => $departement]) ?>

<main>
    <div class="row g-3 align-items-start">
    <div class="col-lg-7">
    <div class="card">
        <div class="card-header fw-semibold"><i class="bi bi-question-circle-fill me-2"></i>Où trouver le fichier 102 sur le site FFTT ?</div>
        <div class="card-body">
    <ol style="padding-left:1.3rem;margin:0;">
        <li style="margin-bottom:1rem;">
            <details>
            <summary><strong>Se connecter au SPID FFTT</strong></summary>
            Rendez-vous sur
            <a href="https://spid.fftt.com/" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right me-1"></i>spid.fftt.com
            </a>
            et connectez-vous avec vos identifiants.
            </details>
        </li>
        <li style="margin-bottom:1rem;">
            <details>
            <summary><strong>Menu Licenciés → Éditions</strong></summary>
            Dans le menu de gauche <strong>Licenciés</strong>, cliquez sur <strong>Éditions</strong>.
            <br><img src="<?= base_url('asset/aide/Image1.png') ?>" alt="Menu Licenciés" style="max-width:100%;border:1px solid #dee2e6;border-radius:6px;margin-top:.5rem;">
            </details>
        </li>
        <li style="margin-bottom:1rem;">
            <details>
            <summary><strong>Choisir l'édition « 102 »</strong></summary>
            Dans la liste des éditions, sélectionnez
            <code style="background:#f0f4fa;padding:.15rem .4rem;border-radius:4px;">102 - Liste des arbitres et juges-arbitres</code>,
            puis renseignez :
            <ul style="margin-top:.5rem;margin-bottom:.3rem;">
                <li style="margin-bottom:.3rem;"><strong>Organismes</strong> : L09 - NORMANDIE</li>
                <li style="margin-bottom:.3rem;"><strong>Grade</strong> : un fichier par grade <span class="text-muted">(générez et importez-les dans n'importe quel ordre : chaque fichier ne met à jour que son grade, actif ou inactif, sans toucher aux autres grades du JA)</span>
                    <ul>
                        <li>Juge Arbitre par Equipe (JA1)</li>
                        <li>Juge Arbitre Crit. Federal (JA2)</li>
                        <li>Juge Arbitre Ep Regionales (JA3)</li>
                        <li>Juge Arbitre National (JAN)</li>
                        <li>Juge Arbitre International (JAI)</li>
                    </ul>
                </li>
                <li style="margin-bottom:.3rem;"><strong>Inactivité</strong> : Non</li>
                <li><strong>Format</strong> : CSV</li>
            </ul>
            <img src="<?= base_url('asset/aide/Image2.png') ?>" alt="Édition 102" style="max-width:100%;border:1px solid #dee2e6;border-radius:6px;margin-top:.5rem;">
            </details>
        </li>
        <li style="margin-bottom:1rem;">
            <details>
            <summary><strong>Générer et sauvegarder</strong></summary>
            Cliquez sur <strong>Générer</strong>, puis enregistrez le fichier sur votre poste.
            </details>
        </li>
        <li>
            <details>
            <summary><strong>Importer le fichier</strong></summary>
            Dans « Import du fichier 102 », choisissez le fichier enregistré : le grade est lu dans sa colonne « Grade Arb/Ja ». Confirmez avant l'enregistrement.
            </details>
        </li>
    </ol>
        </div>
    </div>

    </div>

    <div class="col-lg-5 sticky-lg-top" style="top:1rem;">
    <div class="alert alert-info py-2">
        <i class="bi bi-clock-history me-1"></i><?= $majJa ? 'Dernière mise à jour : ' . date('d/m/Y', strtotime($majJa)) : 'Aucune mise à jour enregistrée' ?>
    </div>
    <div class="card">
        <div class="card-header fw-semibold"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Import du fichier 102</div>
        <div class="card-body">
            <label for="fichier-102" class="form-label fw-semibold">Fichier 102 (.csv ou .txt)</label>
            <input type="file" id="fichier-102" class="form-control" accept=".csv,.txt">

            <div id="xlsx-zone" class="mt-3" style="display:none;">
                <div class="d-flex justify-content-between small mb-1">
                    <span id="xlsx-progress-label">Envoi du fichier…</span>
                    <span id="xlsx-progress-pct">0 %</span>
                </div>
                <div class="progress mb-2" style="height:20px;">
                    <div id="xlsx-progress-bar" class="progress-bar" style="width:0%;transition:width .3s ease;"></div>
                </div>
                <div id="confirm-adresses" class="border border-warning rounded p-2 mb-2" style="display:none;">
                    <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>Vérifiez les adresses avant l'enregistrement</div>
                    <div class="small text-muted mb-2">Choisissez la commune à enregistrer pour chaque juge-arbitre ; par défaut l'adresse actuelle est conservée. Rien n'est enregistré avant validation.</div>
                    <div class="form-check small mb-1">
                        <input type="checkbox" class="form-check-input" id="adresses-toutes">
                        <label class="form-check-label" for="adresses-toutes">Prendre l'adresse du fichier pour toutes les lignes</label>
                    </div>
                    <div style="max-height:320px;overflow:auto;">
                        <table class="table table-sm small mb-2">
                            <thead><tr><th>Juge-arbitre</th><th>Adresse actuelle</th><th>Commune à enregistrer</th></tr></thead>
                            <tbody id="adresses-lignes"></tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-warning btn-sm" id="btn-valider-adresses"><i class="bi bi-check-lg me-1"></i>Valider et enregistrer</button>
                </div>
                <div id="xlsx-log" aria-live="polite"></div>
                <div id="xlsx-footer" class="mt-2" style="display:none;">
                    <a href="<?= site_url('jugearbitre') ?>" class="btn btn-success btn-sm"><i class="bi bi-people-fill me-1"></i>Voir la liste des JA (EN11)</a>
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>
</main>

<?= view('partials/page_footer', ['pfStatusAlign' => 'left']) ?>

<script src="<?= base_url('asset/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-csrf.js') ?>"></script>
<script src="<?= base_url('asset/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-toast.js') ?>"></script>
<script>
'use strict';

const JUGEARBITRE_BASE = '<?= site_url('jugearbitre') ?>';
const LAPOSTE_BASE = '<?= site_url('laposte') ?>';

function xlsxLog(html, cls) {
    const $d = $('<div>').html(html);
    if (cls) $d.addClass(cls);
    $('#xlsx-log').append($d).scrollTop(9999);
}

function xlsxProgress(pct, label) {
    $('#xlsx-progress-bar').css('width', pct + '%');
    $('#xlsx-progress-pct').text(pct + ' %');
    if (label !== undefined) $('#xlsx-progress-label').text(label);
}

function importerFichier102(file) {
    if (!file) return;

    // Réinitialiser la zone de progression
    $('#xlsx-log').empty();
    $('#xlsx-footer').hide();
    $('#xlsx-progress-bar')
        .css('width', '0%')
        .removeClass('bg-danger')
        .addClass('bg-success progress-bar-animated progress-bar-striped');
    xlsxProgress(5, 'Envoi du fichier…');
    $('#xlsx-zone').show();
    $('#fichier-102').prop('disabled', true);
    let lignes = [];
    xlsxLog(`<i class="bi bi-cloud-upload"></i> Envoi de <strong>${escHtml(file.name)}</strong> (${(file.size/1024).toFixed(0)} Ko)…`);

    const fd = new FormData();
    fd.append('fichier', file);

    $.ajax({
        url: `${JUGEARBITRE_BASE}/import-excel`, type: 'POST',
        data: fd, processData: false, contentType: false, dataType: 'json',

        xhr() {
            const xhr = $.ajaxSettings.xhr();
            xhr.upload.addEventListener('progress', function (e) {
                if (e.lengthComputable) {
                    const pct = Math.round(e.loaded / e.total * 30);
                    xlsxProgress(5 + pct, pct < 30 ? 'Envoi du fichier…' : 'Analyse du fichier CSV…');
                }
            });
            return xhr;
        },

        success(res) {
            if (!res.ok) {
                xlsxLog(`<i class="bi bi-x-circle-fill text-danger"></i> ${escHtml(res.msg)}`, 'text-danger fw-semibold');
                xlsxProgress(100, 'Erreur');
                $('#xlsx-progress-bar').removeClass('bg-success progress-bar-animated').addClass('bg-danger');
                finImport();
                return;
            }

            const rows = res.data;
            xlsxProgress(40, `${rows.length} JA trouvés — résolution des communes…`);
            xlsxLog(`<i class="bi bi-check-circle-fill text-success"></i> <strong>${rows.length}</strong> Juge(s)-Arbitre(s) trouvé(s) dans le fichier.`);
            if (res.clubs_crees && res.clubs_crees.length) {
                const noms = res.clubs_crees.map(c => c.nom).join(', ');
                xlsxLog(`<i class="bi bi-building-fill-add text-success"></i> <strong>${res.clubs_crees.length}</strong> club(s) créé(s) automatiquement via l'API FFTT : ${escHtml(noms)}`);
            }

            // Initialiser le tableau de lignes (id_laposte = null pour l'instant)
            // Clés de grade : seules celles fournies par le CSV (grade de la
            // ligne / fusion par JA) — surtout ne pas créer les absentes
            // (NaN → null en JSON → maj-bdd les écrirait à 0).
            lignes = rows.map((r, i) => Object.assign({}, r, {
                _idx:            i,
                // pas de clés « defiscalisation » / « nationale » : maj-bdd ne doit jamais les écrire à l'import
                cp:              r.cp    ?? '',
                ville:           r.ville ?? '',
                id_laposte:      null,
            }));

            // Collecter les paires CP/Ville uniques à résoudre
            const pairesUniques = {};
            lignes.forEach(l => {
                if (l.cp || l.ville) {
                    const cle = (l.cp || '') + '|' + (l.ville || '');
                    if (!pairesUniques[cle]) pairesUniques[cle] = { cp: l.cp, ville: l.ville, id_laposte: null, resolved: false };
                }
            });
            const paires = Object.entries(pairesUniques); // [[cle, obj], ...]
            const total  = paires.length;

            if (total === 0) {
                finaliserImportExcel(0, 0, 0);
                return;
            }

            xlsxLog(`<i class="bi bi-geo-alt"></i> Résolution de <strong>${total}</strong> commune(s) unique(s)…`);
            let done = 0, resolues = 0, multiples = 0, inconnues = 0;

            function resoudreProchaine() {
                if (done >= total) {
                    // Appliquer les résultats sur les lignes
                    lignes.forEach(l => {
                        const cle = (l.cp || '') + '|' + (l.ville || '');
                        const r = pairesUniques[cle];
                        if (r && r.resolved) {
                            l.id_laposte  = r.id_laposte;
                            l.cp          = r.cp;
                            l.ville       = r.ville;
                            l.suggestions = r.suggestions;
                        }
                    });
                    finaliserImportExcel(resolues, multiples, inconnues);
                    return;
                }

                const pct = 40 + Math.round(done / total * 55);
                xlsxProgress(pct, `Communes : ${done + 1} / ${total}`);

                const [cle, obj] = paires[done];
                $.post(`${LAPOSTE_BASE}/recherche-laposte`,
                    { cp: obj.cp, ville: obj.ville },
                    function (r) {
                        if (r.ok && !r.multi) {
                            obj.id_laposte = r.id_laposte;
                            obj.cp         = r.cp;
                            obj.ville      = r.ville;
                            obj.resolved   = true;
                            resolues++;
                        } else if (r.multi) {
                            // Plusieurs communes : choix proposé avant l'enregistrement (confirmerAdresses())
                            obj.suggestions = r.suggestions;
                            obj.resolved = true;
                            multiples++;
                            xlsxLog(`<span class="text-warning">⚠ Plusieurs communes pour CP <strong>${escHtml(obj.cp)}</strong> — à choisir avant l'enregistrement.</span>`);
                        } else {
                            inconnues++;
                            xlsxLog(`<span class="text-danger">✗ Commune non trouvée : ${escHtml(obj.cp)} ${escHtml(obj.ville)}</span>`);
                        }
                        done++;
                        resoudreProchaine();
                    }, 'json'
                ).fail(() => { inconnues++; done++; resoudreProchaine(); });
            }

            resoudreProchaine();
        },

        error() {
            xlsxLog('<i class="bi bi-x-circle-fill text-danger"></i> Erreur réseau lors de l\'import.', 'fw-semibold');
            xlsxProgress(100, 'Erreur réseau');
            $('#xlsx-progress-bar').removeClass('bg-success progress-bar-animated').addClass('bg-danger');
            finImport();
        }
    });

    function finaliserImportExcel(resolues, multiples, inconnues) {
        xlsxLog(`<hr class="my-1">`);
        xlsxLog(`<i class="bi bi-check-circle-fill text-success"></i> <strong>${resolues}</strong> commune(s) résolue(s).`);
        if (multiples) xlsxLog(`<span class="text-warning"><i class="bi bi-exclamation-triangle-fill"></i> <strong>${multiples}</strong> CP avec plusieurs communes — à choisir ci-dessus.</span>`);
        if (inconnues) xlsxLog(`<span class="text-danger"><i class="bi bi-x-circle-fill"></i> <strong>${inconnues}</strong> commune(s) introuvable(s) — à corriger dans la liste des JA.</span>`);
        confirmerAdresses(lignes, changementsAdresse(lignes), confirmerGrades);
    }

    // maj-bdd n'écrit que la colonne du grade de chaque ligne ; reset_grade met inactifs les JA
    // de ces grades absents du fichier : on les annonce avant d'enregistrer.
    function confirmerGrades() {
        const grades = ['JA1', 'JA2', 'JA3', 'JAN', 'JAI'].filter(g => lignes.some(l => g.toLowerCase() in l));
        const liste  = grades.join(', ');
        xlsxLog(`<i class="bi bi-award"></i> Grade(s) lu(s) dans le fichier : <strong>${liste}</strong>`);
        nijacConfirm(`Enregistrer ${lignes.length} ligne(s) de grade ${liste} ? Les JA ${liste} absents du fichier seront mis inactifs.`,
            () => enregistrerImportExcel(liste.replace(/ /g, '')),
            () => { xlsxProgress(100, 'Annulé'); xlsxLog('<strong>Import annulé : aucun JA modifié.</strong>'); finImport(); },
            { type: 'warning', title: 'Mise à jour des JA', confirmLabel: 'Enregistrer' });
    }

    function enregistrerImportExcel(grades) {
        xlsxLog(`<hr class="my-1"><i class="bi bi-database-fill-up text-primary"></i> Enregistrement en base de données…`);
        xlsxProgress(98, 'Enregistrement en base…');

        $.post(`${JUGEARBITRE_BASE}/maj-bdd`, { lignes: JSON.stringify(lignes), reset_grade: grades }, function (res) {
            xlsxProgress(100, 'Terminé');
            $('#xlsx-progress-bar').removeClass('progress-bar-animated progress-bar-striped');
            if (res.ok) {
                xlsxLog(`<i class="bi bi-check-circle-fill text-success"></i> <strong>${escHtml(res.msg)}</strong>`);
                if (lignes.length) {
                    $.post(`${JUGEARBITRE_BASE}/maj-terminee`, {}, null, 'json')
                        .fail(() => nijacToast('Date de mise à jour non enregistrée.', 'warning'));
                }
            } else {
                xlsxLog(`<span class="text-warning"><i class="bi bi-exclamation-triangle-fill"></i> ${escHtml(res.msg)}</span>`);
            }
            finImport();
        }, 'json').fail(() => {
            xlsxProgress(100, 'Erreur réseau');
            xlsxLog(`<span class="text-danger"><i class="bi bi-x-circle-fill"></i> Erreur réseau lors de l'enregistrement.</span>`);
            $('#xlsx-progress-bar').removeClass('bg-success progress-bar-animated').addClass('bg-danger');
            xlsxLog('<strong>Rechoisissez le fichier pour réessayer.</strong>');
            finImport();
        });
    }

}

// Compare l'adresse du fichier à celle en base. Retourne les JA dont le CP ou la ville changerait ;
// les autres JA connus gardent leur adresse (même lieu écrit autrement, ou fichier sans adresse).
function changementsAdresse(lignes) {
    const ville = v => String(v || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase()
        .replace(/[-'’\s]+/g, ' ').replace(/\bSAINT(E?)\b/g, 'ST$1').trim();
    const cp = v => v ? String(v).trim().padStart(5, '0') : '';

    return lignes.filter(l => {
        const b = l.base;
        if (!b || (!b.cp && !b.ville)) return false;   // nouveau JA ou adresse vide : rien à perdre
        const absente = !l.cp && !l.ville;
        if (absente || (cp(l.cp) === cp(b.cp) && ville(l.ville) === ville(b.ville))) {
            garderAdresse(l, absente ? null : l.id_laposte);
            return false;
        }
        return true;
    });
}

function garderAdresse(l, idLaPosteFichier = null) {
    l.cp         = l.base.cp;
    l.ville      = l.base.ville;
    l.id_laposte = l.base.id_laposte || idLaPosteFichier;
}

async function confirmerAdresses(lignes, changements, enregistrer) {
    // JA à vérifier : commune ou CP différent de la base, ou commune à choisir parmi plusieurs
    const aVoir = lignes.filter(l => changements.includes(l) || (l.suggestions && !l.id_laposte));
    if (!aVoir.length) { enregistrer(); return; }

    // Autres communes du CP importé, proposées en plus de celle du fichier
    const communes = {};
    const cps = [...new Set(aVoir.filter(l => !l.suggestions && l.cp).map(l => l.cp))];
    await Promise.all(cps.map(cp => $.post(`${LAPOSTE_BASE}/recherche-laposte`, { cp, ville: '' }, null, 'json')
        .then(r => { communes[cp] = r.multi ? r.suggestions : []; }, () => {})));

    aVoir.forEach(l => {
        const fichier = { cp: l.cp, ville: l.ville, id_laposte: l.id_laposte };
        l.candidats = l.suggestions && !l.id_laposte
            ? l.suggestions
            : [fichier, ...(communes[l.cp] || []).filter(c => String(c.id_laposte) !== String(l.id_laposte))];
    });

    const adresse = (c, v) => escHtml(`${c || ''} ${v || ''}`.trim() || '—');
    $('#adresses-lignes').html(aVoir.map((l, i) => {
        const modif   = changements.includes(l);
        const fichier = !(l.suggestions && !l.id_laposte);   // 1er candidat = adresse du fichier
        const defaut  = modif ? `Conserver : ${adresse(l.base.cp, l.base.ville)}` : `${adresse(l.cp, l.ville)} — choisir la commune`;
        return `<tr><td><label for="adresse-${i}">${escHtml(l.nom)} ${escHtml(l.prenom)}</label></td>
            <td>${l.base ? adresse(l.base.cp, l.base.ville) : '<span class="badge bg-success">Nouveau</span>'}</td>
            <td><select class="form-select form-select-sm adresse-commune" id="adresse-${i}" data-i="${i}" data-fichier="${modif && fichier ? 1 : 0}">
                <option value="">${defaut}</option>` +
                l.candidats.map((c, k) => `<option value="${k}">${k === 0 && fichier ? 'Fichier : ' : ''}${adresse(c.cp, c.ville)}</option>`).join('') +
            '</select></td></tr>';
    }).join(''));

    $('#adresses-toutes').prop('checked', false);
    $('#confirm-adresses').show();
    xlsxProgress(97, `En attente de votre validation : ${aVoir.length} adresse(s)`);

    $('#btn-valider-adresses').off('click').one('click', function () {
        $('.adresse-commune').each(function () {
            const l = aVoir[this.dataset.i];
            if (this.value !== '') {
                const c = l.candidats[this.value];
                Object.assign(l, { cp: c.cp, ville: c.ville, id_laposte: c.id_laposte });
            } else if (changements.includes(l)) {
                garderAdresse(l);
            }
        });
        $('#confirm-adresses').hide();
        enregistrer();
    });
}

$('#adresses-toutes').on('change', function () { $('.adresse-commune[data-fichier="1"]').val(this.checked ? '0' : ''); });

function finImport() {
    $('#fichier-102').prop('disabled', false).val('');
    $('#xlsx-footer').show();
}

$('#fichier-102').on('change', function () {
    if (this.files[0]) importerFichier102(this.files[0]);
});
</script>
</body>
</html>

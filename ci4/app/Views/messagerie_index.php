<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>NIJAC – Gestion des messages (EA93)</title>

    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac.css') ?>">
    <link rel="stylesheet" href="<?= base_url('asset/css/nijac-liste-edit.css') ?>">

    <style>
        /* Violet quand ouvert depuis le menu CSR (E004), vert Nominateur sinon — voir isCsr(). */
        #page-header { background: <?= $isCsr ? '#6a1b9a' : '#2e7d32' ?>; }
        #panel-liste { width: 44%; }
        #table-wrapper { min-height: 9rem; }
        #panel-form { display: flex; flex-direction: column; }
        /* Id : affichage seul — on masque l'aspect « champ de saisie » (bordure, fond, padding). */
        #txt-id {
            width: 60px;
            border: 0;
            background: transparent;
            padding: 0;
            box-shadow: none;
            font-weight: 700;
            color: #374151;
        }

        #txt-message {
            resize: vertical;
            min-height: 220px;
        }
        /* Éditeur HTML visuel (TinyMCE) à la place du textarea */
        .tox-tinymce { flex: 1 1 auto; min-height: 320px; }

        #cartouche-marqueurs code {
            display: inline-block;
            background: #e8eef7;
            border: 1px solid #b8cce4;
            border-radius: 3px;
            padding: .05rem .3rem;
            font-size: .76rem;
            cursor: pointer;
            user-select: none;
            transition: background .12s, transform .1s;
        }

        #cartouche-marqueurs code:hover {
            background: #cfe0f8;
            border-color: #7aaddf;
            transform: scale(1.06);
        }

        #cartouche-marqueurs code:active {
            transform: scale(.95);
        }

        /* Libellés « Type : » / « Sujet : » alignés devant leur champ */
        .lib-ligne { width: 3.5rem; flex-shrink: 0; }

        /* Afficher / masquer les marqueurs (fermés par défaut, choix mémorisé) */
        #cart-bascule { display: flex; justify-content: space-between; align-items: center; cursor: pointer; user-select: none; }
        #cartouche-marqueurs .cart-bascule-txt { color: #1f4e8c; text-transform: none; letter-spacing: 0; font-weight: 600; }
        #cartouche-marqueurs .txt-afficher { display: none; }
        #cartouche-marqueurs.replie .txt-afficher { display: inline; }
        #cartouche-marqueurs.replie .txt-masquer  { display: none; }
        #cartouche-marqueurs.replie .bi-chevron-up { transform: rotate(180deg); }
        #cartouche-marqueurs.replie #cart-bascule { margin-bottom: 0 !important; }
        #cartouche-marqueurs.replie > :not(#cart-bascule) { display: none !important; }

    </style>
    <script src="<?= base_url('asset/js/nijac-utils.js') ?>"></script>
</head>
<body>

<?php
// Retour : CSR -> menu CSR ; Admin -> menu admin, onglet « Gestion des tables » (#tab-tables) ; Nominateur -> menu nominateur.
if ($isCsr) {
    $backLabel = 'CSR';         $backUrl = site_url('csr-menu');
} elseif ($isCraConvoc) {
    $backLabel = 'CRA Convoc';  $backUrl = site_url('cra-convoc-menu');
} elseif ($isAdmin) {
    $backLabel = 'Admin';       $backUrl = site_url('admin-menu') . '#tab-tables';
} else {
    $backLabel = 'Nominateur';  $backUrl = site_url('nominateur-menu');
}
// Menu d'origine explicite (?retour=…, liste blanche) : prioritaire sur le rôle — un cumul de rôles ne renvoie plus au mauvais menu.
$menusRetour = [
    'csr-menu'         => ['CSR',        site_url('csr-menu')],
    'cra-convoc-menu'  => ['CRA Convoc', site_url('cra-convoc-menu')],
    'admin-menu'       => ['Admin',      site_url('admin-menu') . '#tab-tables'],
    'nominateur-menu'  => ['Nominateur', site_url('nominateur-menu')],
];
$retourDemande = (string) service('request')->getGet('retour');
if (isset($menusRetour[$retourDemande])) {
    [$backLabel, $backUrl] = $menusRetour[$retourDemande];
}
?>
<?= view('partials/page_header', [
    'phIcon' => 'envelope-fill', 'phTitle' => 'Gestion des messages', 'phCode' => 'EA93',
    'phCrumbLabel' => $backLabel,
    'phCrumbUrl'   => $backUrl,
    'phBackUrl'    => $backUrl,
    'phCrumbColor' => '#d0f0d0', 'phBadgeColor' => '#d0f0d0',
]) ?>

<!-- Toolbar : recopié de includes/toolbar.php -->
<?= view('partials/toolbar', ['tbNomComplet' => $nomComplet, 'tbDepartement' => $departement]) ?>

<!-- Split -->
<div id="split-container">

    <!-- ── Liste ── -->
    <div id="panel-liste">
        <div id="liste-header">Messages</div>
        <div id="table-wrapper">
            <table id="tbl-messagerie">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Sujet</th>
                        <th>Source</th>
                        <th title="Nominateur en copie">Cc</th>
                        <th title="Email du nominateur en Reply-To">RT</th>
                    </tr>
                </thead>
                <tbody id="tbody-liste">
                    <tr><td colspan="5" class="text-center text-muted py-3">Chargement…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Formulaire ── -->
    <div id="panel-form">

        <div class="d-flex align-items-center gap-2 mb-2">
            <label class="form-label mb-0">Id :</label>
            <input type="text" id="txt-id" class="form-control form-control-sm" readonly tabindex="-1">
        </div>

        <!-- Libellé et champ sur une même ligne (Type, puis Sujet) -->
        <div class="mb-2 d-flex align-items-center gap-2<?= $isCsr ? ' d-none' : '' ?>">
            <label class="form-label mb-0 lib-ligne" for="cbo-type">Type :</label>
            <select id="cbo-type" class="form-select form-select-sm" style="max-width:280px">
                <?php foreach ($enumTypes as $v): ?>
                <option value="<?= esc($v) ?>"><?= esc($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-2 d-flex align-items-center gap-2<?= $isCsr ? ' d-none' : '' ?>">
            <label class="form-label mb-0 lib-ligne" for="txt-sujet">Sujet :</label>
            <input type="text" id="txt-sujet" class="form-control form-control-sm flex-grow-1" maxlength="150" autocomplete="off">
        </div>

        <!-- Cases Cc et Reply-To sur une même ligne (libellé complet en info-bulle) -->
        <div class="mb-2 d-flex flex-wrap align-items-center column-gap-4<?= $isCsr ? ' d-none' : '' ?>">
            <div class="form-check mb-0" title="Mettre le nominateur en copie (Cc) lors de l'envoi">
                <input class="form-check-input" type="checkbox" id="chk-cc">
                <label class="form-check-label" for="chk-cc">Nominateur en copie (Cc)</label>
            </div>
            <div class="form-check mb-0" title="Utiliser l'email du nominateur (Reply-To) pour les réponses à l'email">
                <input class="form-check-input" type="checkbox" id="chk-replyto">
                <label class="form-check-label" for="chk-replyto">Réponses au nominateur (Reply-To)</label>
            </div>
        </div>

        <div class="mb-2 flex-grow-1 d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between mb-0">
                <label class="form-label mb-0" for="txt-message">Message :</label>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0" id="btn-apercu-html">
                    <i class="bi bi-eye me-1"></i>Aperçu HTML
                </button>
            </div>
            <textarea id="txt-message" class="form-control form-control-sm flex-grow-1"></textarea>
        </div>

        <!-- Boutons -->
        <div id="panel-boutons">
            <button class="btn btn-sm btn-nouveau px-3<?= $isCsr || $isCraConvoc ? ' d-none' : '' ?>" id="btn-nouveau">
                <i class="bi bi-plus-circle me-1"></i>Nouveau
            </button>
            <button class="btn btn-sm btn-enregistrer px-3" id="btn-enregistrer">
                <i class="bi bi-floppy me-1"></i>Enregistrer
            </button>
            <button class="btn btn-sm btn-supprimer px-3<?= $isCsr ? ' d-none' : '' ?>" id="btn-supprimer" disabled>
                <i class="bi bi-trash3 me-1"></i>Supprimer
            </button>
        </div>
        <div id="msg-systeme-info" class="mt-2 small text-warning d-none">
            <i class="bi bi-lock-fill me-1"></i>Message système — lecture seule (modifiable par un administrateur).
        </div>

        <!-- Cartouche des marqueurs disponibles -->
        <!-- Fermé par défaut ; clic sur le titre = ouvrir / fermer (choix mémorisé dans le navigateur) -->
        <div id="cartouche-marqueurs" class="mt-3 border rounded p-2 replie" style="background:#f8f9fa;font-size:.78rem;">
            <div class="fw-bold text-secondary mb-1" id="cart-bascule" role="button" tabindex="0" aria-expanded="false"
                 title="Afficher / masquer les marqueurs" style="font-size:.75rem;letter-spacing:.04em;text-transform:uppercase;">
                <span><i class="bi bi-braces me-1"></i>Marqueurs disponibles</span>
                <span class="cart-bascule-txt"><span class="txt-masquer">Masquer</span><span class="txt-afficher">Afficher</span><i class="bi bi-chevron-up ms-1"></i></span>
            </div>
            <div class="mb-1">
                <span class="badge bg-secondary me-1 fw-normal">Tous types</span>
                <code data-marqueur="{PRENOM}" class="me-2">{PRENOM}</code>
                <code data-marqueur="{NOM}" class="me-2">{NOM}</code>
                <code data-marqueur="{NOM_COMPLET}" class="me-2">{NOM_COMPLET}</code>
                <code data-marqueur="{ID_JA}" class="me-2">{ID_JA}</code>
                <code data-marqueur="{UTI_NOM}" class="me-2">{UTI_NOM}</code>
                <code data-marqueur="{UTI_PRENOM}" class="me-2">{UTI_PRENOM}</code>
                <code data-marqueur="{URL_LIGUE}" class="me-2">{URL_LIGUE}</code>
                <code data-marqueur="{YEAR_PHASE}" class="me-2">{YEAR_PHASE}</code>
                <code data-marqueur="{PHASE}" class="me-2">{PHASE}</code>
            </div>
            <div class="mb-1">
                <span class="badge me-1 fw-normal" style="background:#1a7f4b;">Convocation</span>
                <code data-marqueur="{DATE}" class="me-2">{DATE}</code>
                <code data-marqueur="{DATE_LONGUE}" class="me-2">{DATE_LONGUE}</code>
                <code data-marqueur="{DATE_EDITION}" class="me-2">{DATE_EDITION}</code>
                <code data-marqueur="{SAISON}" class="me-2">{SAISON}</code>
                <code data-marqueur="{EPREUVE}" class="me-2">{EPREUVE}</code>
                <code data-marqueur="{NB_TABLES}" class="me-2">{NB_TABLES}</code>
                <code data-marqueur="{HEURE}" class="me-2">{HEURE}</code>
                <code data-marqueur="{JOURNEE}" class="me-2">{JOURNEE}</code>
                <code data-marqueur="{POULE}" class="me-2">{POULE}</code>
                <code data-marqueur="{DIVISION}" class="me-2">{DIVISION}</code>
                <code data-marqueur="{DOM}" class="me-2">{DOM}</code>
                <code data-marqueur="{EXT}" class="me-2">{EXT}</code>
                <code data-marqueur="{NOM_CLUB}" class="me-2">{NOM_CLUB}</code>
                <code data-marqueur="{SALLE_NOM}" class="me-2">{SALLE_NOM}</code>
                <code data-marqueur="{SALLE_ADRESSE}" class="me-2">{SALLE_ADRESSE}</code>
                <code data-marqueur="{SALLE_CP}" class="me-2">{SALLE_CP}</code>
                <code data-marqueur="{SALLE_VILLE}" class="me-2">{SALLE_VILLE}</code>
                <code data-marqueur="{CORR_NOM}" class="me-2">{CORR_NOM}</code>
                <code data-marqueur="{CORR_EMAIL}" class="me-2">{CORR_EMAIL}</code>
                <code data-marqueur="{CORR_TEL}" class="me-2">{CORR_TEL}</code>
                <code data-marqueur="{ID_CONVOCATION}" class="me-2">{ID_CONVOCATION}</code>
                <code data-marqueur="{SEXE}" class="me-2">{SEXE}</code>
                <code data-marqueur="{URL_CONVOCATION_JA}" class="me-2">{URL_CONVOCATION_JA}</code>
                <code data-marqueur="{LISTE_JA_DISPONIBLES}" class="me-2" title="Lignes &lt;tr&gt; à placer dans un tableau Nom et prénom / Coordonnées">{LISTE_JA_DISPONIBLES}</code>
            </div>
            <div class="mb-1">
                <span class="badge me-1 fw-normal" style="background:#1a3a6b;">Convocation clubs (copie EN14)</span>
                <code data-marqueur="{COORDONNEES_JA}" class="me-2" title="Bloc HTML « Téléphone : … · Email : … » du JA convoqué, parties vides omises, vide si aucune coordonnée">{COORDONNEES_JA}</code>
                <code data-marqueur="{TEL_JA}" class="me-2">{TEL_JA}</code>
                <code data-marqueur="{EMAIL_JA}" class="me-2">{EMAIL_JA}</code>
                <span class="text-muted">+ mêmes marqueurs que Convocation ({PRENOM}/{NOM} = JA convoqué), sans {URL_…_JA} : liens personnels retirés à l'envoi.</span>
            </div>
            <div class="mb-1">
                <span class="badge me-1 fw-normal" style="background:#6f42c1;">Liste nomination</span>
                <code data-marqueur="{LISTE_NOMINATIONS}" class="me-2">{LISTE_NOMINATIONS}</code>
            </div>
            <div class="mb-1">
                <span class="badge me-1 fw-normal" style="background:#0d6efd;">Disponibilités / Rappel dispo</span>
                <code data-marqueur="{URL_DISPONIBILITE_JA}" class="me-2">{URL_DISPONIBILITE_JA}</code>
            </div>
            <div class="mb-1">
                <span class="badge me-1 fw-normal" style="background:#e06c00;">Demande adresse</span>
                <code data-marqueur="{URL_ADRESSE_JA}" class="me-2">{URL_ADRESSE_JA}</code>
            </div>
            <div class="mb-1">
                <span class="badge me-1 fw-normal" style="background:#c2185b;">Désidératas club (EN12 / ES31 CSR)</span>
                <code data-marqueur="{NOM_CLUB}" class="me-2">{NOM_CLUB}</code>
                <code data-marqueur="{CORR_NOM}" class="me-2">{CORR_NOM}</code>
                <code data-marqueur="{URL_DESIDERATA}" class="me-2">{URL_DESIDERATA}</code>
            </div>
            <div>
                <span class="badge me-1 fw-normal" style="background:#495057;">Mot de passe oublié (E007)</span>
                <code data-marqueur="{URL_RESET_MDP}" class="me-2">{URL_RESET_MDP}</code>
            </div>
            <div>
                <span class="badge me-1 fw-normal" style="background:#495057;">Code de sécurité (E010, admin)</span>
                <code data-marqueur="{CODE}" class="me-2" title="Code de 6 chiffres envoyé au titulaire du compte — seul marqueur de ce message">{CODE}</code>
            </div>
            <div>
                <span class="badge me-1 fw-normal" style="background:#8d6e00;">Invitation JA (EN15, admin)</span>
                <code data-marqueur="{LOGIN}" class="me-2" title="Login du compte JA (= adresse email du JA) — obligatoire">{LOGIN}</code>
                <code data-marqueur="{MOT_DE_PASSE}" class="me-2" title="Mot de passe provisoire généré à l'envoi — obligatoire, corps uniquement (jamais dans le sujet)">{MOT_DE_PASSE}</code>
                <code data-marqueur="{LIEN_CONNEXION}" class="me-2" title="Lien vers la page de connexion E001">{LIEN_CONNEXION}</code>
            </div>
            <!-- Convocations CRA (EC73) : affiché seulement pour un Type « CRA Convocation … », voir majMarqueursCra(). -->
            <div id="marqueurs-cra" class="mt-1 d-none">
                <span class="badge me-1 fw-normal" style="background:#00796b;">Convocation CRA (EC73)</span>
                <code data-marqueur="{SAISON}" class="me-2">{SAISON}</code>
                <code data-marqueur="{EPREUVE}" class="me-2">{EPREUVE}</code>
                <code data-marqueur="{DATE_LONGUE}" class="me-2">{DATE_LONGUE}</code>
                <code data-marqueur="{DATE_EDITION}" class="me-2">{DATE_EDITION}</code>
                <code data-marqueur="{NB_TABLES}" class="me-2">{NB_TABLES}</code>
                <code data-marqueur="{SALLE_NOM}" class="me-2">{SALLE_NOM}</code>
                <code data-marqueur="{SALLE_ADRESSE}" class="me-2">{SALLE_ADRESSE}</code>
                <code data-marqueur="{SALLE_CP}" class="me-2">{SALLE_CP}</code>
                <code data-marqueur="{SALLE_VILLE}" class="me-2">{SALLE_VILLE}</code>
                <code data-marqueur="{NOM_COMPLET}" class="me-2">{NOM_COMPLET}</code>
                <br><span class="badge me-1 fw-normal" style="background:#00796b;">JA + adjoint</span>
                <code data-marqueur="{TITRE_ADJOINTS}" class="me-2">{TITRE_ADJOINTS}</code>
                <code data-marqueur="{NB_ADJOINTS}" class="me-2">{NB_ADJOINTS}</code>
                <code data-marqueur="{ADJOINTS_TEXTE}" class="me-2">{ADJOINTS_TEXTE}</code>
                <code data-marqueur="{ADJOINTS_INTRO}" class="me-2">{ADJOINTS_INTRO}</code>
                <code data-marqueur="{ADJOINTS_CONTACT}" class="me-2">{ADJOINTS_CONTACT}</code>
                <code data-marqueur="{ADJOINTS_A_SOLLICITER}" class="me-2">{ADJOINTS_A_SOLLICITER}</code>
                <code data-marqueur="{ADJOINTS_RETENUS}" class="me-2">{ADJOINTS_RETENUS}</code>
                <code data-marqueur="{ADJOINTS_SOLLICITES}" class="me-2">{ADJOINTS_SOLLICITES}</code>
                <code data-marqueur="{TITRE_LISTE_ADJOINTS}" class="me-2">{TITRE_LISTE_ADJOINTS}</code>
                <code data-marqueur="{LISTE_JA_DISPONIBLES}" class="me-2" title="Lignes &lt;tr&gt; à placer dans un tableau Nom et prénom / Coordonnées">{LISTE_JA_DISPONIBLES}</code>
                <code data-marqueur="{VOTRE_ADJOINT}" class="me-2">{VOTRE_ADJOINT}</code>
                <code data-marqueur="{LUI_LEUR}" class="me-2">{LUI_LEUR}</code>
                <br><span class="badge me-1 fw-normal" style="background:#00796b;">Adjoint</span>
                <code data-marqueur="{NOM_JA_PRINCIPAL}" class="me-2">{NOM_JA_PRINCIPAL}</code>
                <code data-marqueur="{TEL_JA_PRINCIPAL}" class="me-2">{TEL_JA_PRINCIPAL}</code>
                <code data-marqueur="{EMAIL_JA_PRINCIPAL}" class="me-2">{EMAIL_JA_PRINCIPAL}</code>
            </div>
        </div>

        <!-- Statut -->
        <div id="form-status" class="mt-2 small fw-bold"></div>

    </div><!-- /panel-form -->
</div><!-- /split-container -->

<!-- Modale aperçu HTML -->
<div class="modal fade" id="modal-apercu" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2" style="background:var(--nijac-blue);color:#fff;">
                <h6 class="modal-title mb-0"><i class="bi bi-eye me-1"></i>Aperçu HTML du message</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="iframe-apercu" sandbox="" referrerpolicy="no-referrer" style="width:100%;height:60vh;border:0;"></iframe>
            </div>
        </div>
    </div>
</div>

<!-- Pied de page : recopié de includes/footer.php -->
<?= view('partials/page_footer', ['pfStatusAlign' => 'left']) ?>

<script src="<?= base_url('asset/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('asset/js/bootstrap.bundle.min.js') ?>"></script>
<?= view('partials/editeur_html') ?>
<script>
'use strict';

const MESSAGERIE_BASE = '<?= site_url('messagerie') ?>';
const IS_ADMIN         = <?= $isAdmin ? 'true' : 'false' ?>;
const IS_CSR            = <?= $isCsr ? 'true' : 'false' ?>;


// ── Valeurs d'exemple pour l'aperçu des marqueurs ──────────────────────────────
const MARQUEURS_EXEMPLE = {
    '{PRENOM}':            'Jean',
    '{NOM}':                'Dupont',
    '{NOM_COMPLET}':        'Jean Dupont',
    '{ID_JA}':              '12345',
    '{UTI_NOM}':            'Martin',
    '{UTI_PRENOM}':         'Sophie',
    '{URL_LIGUE}':          'https://www.ligue-normandie-tt.fr',
    '{URL_ADRESSE_JA}':     <?= json_encode(site_url('adresse-ja') . '?ja=AbCd1234') ?>,
    '{URL_DISPONIBILITE_JA}': <?= json_encode(site_url('disponibilite-ja') . '?ja=AbCd1234') ?>,
    '{URL_CONVOCATION_JA}': <?= json_encode(site_url('convocation-ja/12345/AbCd1234')) ?>,
    '{YEAR_PHASE}':         <?= json_encode(getAnneePhase()) ?>,
    '{PHASE}':              <?= json_encode(getConfig('phase', '1')) ?>,
    '{DATE}':               '15/03/2026',
    '{DATE_LONGUE}':        'dimanche 15 mars 2026',
    '{DATE_EDITION}':       '1 octobre 2026',
    '{SAISON}':             <?= json_encode(getConfig('saison', '2026-2027')) ?>,
    '{EPREUVE}':            '1er tour Seniors Régionale 2 Normandie — Zone 1',
    '{NB_TABLES}':          '8',
    '{HEURE}':              '14:30',
    '{JOURNEE}':            '12',
    '{POULE}':              'A',
    '{DIVISION}':           'R2M',
    '{DOM}':                'Club A',
    '{EXT}':                'Club B',
    '{SALLE_NOM}':          'Salle Omnisports',
    '{SALLE_ADRESSE}':      '12 rue des Sports',
    '{SALLE_CP}':           '76000',
    '{SALLE_VILLE}':        'Rouen',
    '{CORR_NOM}':           'Durand',
    '{CORR_EMAIL}':         'correspondant@club.fr',
    '{CORR_TEL}':           '06 12 34 56 78',
    '{ID_CONVOCATION}':     'AB12CD34',
    '{SEXE}':               'Messieurs',
    '{LISTE_NOMINATIONS}':  '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;">'
        + '<tr style="background:#1a3a6b;color:#fff;"><th>Date</th><th>Heure</th><th>Division</th><th>Domicile</th><th>Extérieur</th></tr>'
        + '<tr style="background:#f0f4fa"><td>13/09/2026</td><td>14:00</td><td>R2M</td><td>US EXEMPLE 1</td><td>AS EXEMPLE 2</td></tr>'
        + '<tr style="background:#ffffff"><td>27/09/2026</td><td>16:00</td><td>R3F</td><td>TT EXEMPLE 3</td><td>CP EXEMPLE 4</td></tr>'
        + '</table>',
    '{LISTE_JA_DISPONIBLES}': '<tr><td style="border:1px solid #999;text-align:left;background:#D9E2F3;">Jean EXEMPLE</td><td style="border:1px solid #999;text-align:left;background:#D9E2F3;">06 12 34 56 78 — jean.exemple@mail.fr</td></tr>'
        + '<tr><td style="border:1px solid #999;text-align:left;">Marie EXEMPLE</td><td style="border:1px solid #999;text-align:left;">marie.exemple@mail.fr</td></tr>',
    // Convocations CRA (EC73) — exemple : 2 adjoints attendus, aucun encore désigné.
    '{NB_ADJOINTS}':          '2',
    '{TITRE_ADJOINTS}':       '2 ADJOINTS',
    '{ADJOINTS_TEXTE}':       'deux Juges-Arbitres adjoints',
    '{ADJOINTS_A_SOLLICITER}': 'deux JA2 ou JA3',
    '{ADJOINTS_RETENUS}':     'les personnes retenues afin de confirmer leur disponibilité et leur accord',
    '{ADJOINTS_SOLLICITES}':  'les noms et prénoms des Juges-Arbitres adjoints sollicités ainsi que la confirmation de leur accord. Après validation par la CRA, leur convocation leur sera adressée',
    '{ADJOINTS_INTRO}':       'Vous devez solliciter deux JA2 ou JA3 parmi les personnes disponibles ci-dessous, puis transmettre votre proposition à la CRA pour validation.',
    '{ADJOINTS_CONTACT}':     'Merci de prendre directement contact avec les personnes retenues afin de confirmer leur disponibilité et leur accord avant d’en informer la CRA.',
    '{TITRE_LISTE_ADJOINTS}': 'Juges-Arbitres disponibles',
    '{VOTRE_ADJOINT}':        'vos adjoints',
    '{LUI_LEUR}':             'leur',
    '{NOM_JA_PRINCIPAL}':     'Jean DUPONT',
    '{TEL_JA_PRINCIPAL}':     '06.12.34.56.78',
    '{EMAIL_JA_PRINCIPAL}':   'jean.dupont@mail.fr',
    // Convocation clubs (copie EN14) : coordonnées du JA convoqué.
    '{TEL_JA}':               '06.12.34.56.78',
    '{EMAIL_JA}':             'jean.dupont@mail.fr',
    '{COORDONNEES_JA}':       '<br><span style="font-weight:normal;font-size:13px;color:#4b5563;">Téléphone : 06.12.34.56.78 · Email : <a href="mailto:jean.dupont@mail.fr" style="color:#1a3a6b;">jean.dupont@mail.fr</a></span>',
    '{NOM_CLUB}':          'ASSUN TT',
    '{URL_DESIDERATA}':     <?= json_encode(site_url('desiderata-club') . '?club=' . tokenDesiderataClub('09760136')) ?>,
    '{URL_RESET_MDP}':      <?= json_encode(site_url('reinitialiser-mot-de-passe') . '?t=12-1893456000-abcdef') ?>,
    '{CODE}':               '042917',
    // Invitation JA (EN15) : identifiants du compte JA créé à l'envoi (mot de passe fictif ici).
    '{LOGIN}':              'jean.dupont@mail.fr',
    '{MOT_DE_PASSE}':       'Exemple-Mdp7k',
    '{LIEN_CONNEXION}':     <?= json_encode(site_url('login')) ?>
};

function resoudreMarqueurs(txt) {
    let out = String(txt ?? '');
    for (const [m, v] of Object.entries(MARQUEURS_EXEMPLE)) {
        out = out.split(m).join(v);
    }
    return out;
}

// ── Aperçu HTML : masqué pour les messages en texte brut ──────────────────────
function estMessageHtml(texte) {
    return /<\/?[a-z][\s\S]*?>/i.test(String(texte ?? ''));
}

function majBoutonApercu() {
    $('#btn-apercu-html').toggleClass('d-none', !estMessageHtml($('#txt-message').val()));
}

// Marqueurs CRA visibles seulement pour un Type « CRA Convocation … » (EC73).
function majMarqueursCra() {
    $('#marqueurs-cra').toggleClass('d-none', !String($('#cbo-type').val() || '').startsWith('CRA Convocation'));
}
$('#cbo-type').on('change', majMarqueursCra);

let currentId       = null;
let currentEstSys   = false; // true si message système (Id_Utilisateur === null)

// ── Utilitaires ───────────────────────────────────────────────────────────────
function setStatus(msg, ok = true) {
    $('#form-status').text(msg).removeClass('text-danger text-success').addClass(ok ? 'text-success' : 'text-danger');
}

// ── Liste ─────────────────────────────────────────────────────────────────────
function chargerListe(selectId = null) {
    $.get(`${MESSAGERIE_BASE}/data`, function (res) {
        const $body = $('#tbody-liste').empty();
        if (!res.ok || !res.data.length) {
            $body.append('<tr><td colspan="5" class="text-center text-muted py-3">Aucun message.</td></tr>');
            return;
        }
        res.data.forEach(m => {
            const estSys = !!parseInt(m.EstSysteme) || m.Id_Utilisateur === null || m.Id_Utilisateur === '';
            let sourceLabel;
            if (estSys) {
                sourceLabel = '<span class="badge bg-secondary">Défaut</span>';
            } else if (IS_ADMIN && m.NomUtilisateur) {
                sourceLabel = `<span class="badge" style="background:#1a7f4b">${escHtml(m.NomUtilisateur)}</span>`;
            } else {
                sourceLabel = '<span class="badge" style="background:#1a7f4b">Personnalisé</span>';
            }
            const ccLabel      = parseInt(m.Cc) === 1 ? '<i class="bi bi-check-lg text-success"></i>' : '';
            const replyToLabel = parseInt(m.ReplyTo) === 1 ? '<i class="bi bi-check-lg text-success"></i>' : '';
            const $tr = $('<tr>')
                .attr('data-id', m.Id_Messagerie)
                .attr('data-sys', estSys ? '1' : '0')
                .append(
                    $('<td>').text(m.Type),
                    $('<td>').text(m.Sujet),
                    $('<td>').html(sourceLabel),
                    $('<td class="text-center">').html(ccLabel),
                    $('<td class="text-center">').html(replyToLabel)
                )
                .on('click', function () { selectionnerLigne($(this)); });
            $body.append($tr);
        });

        if (selectId) {
            const $tr = $(`#tbody-liste tr[data-id="${selectId}"]`);
            if ($tr.length) selectionnerLigne($tr);
        }
    }, 'json');
}

function selectionnerLigne($tr) {
    $('#tbody-liste tr').removeClass('selected');
    $tr.addClass('selected');
    const id     = $tr.data('id');
    const estSys = $tr.data('sys') === 1 || $tr.data('sys') === '1';
    $.get(`${MESSAGERIE_BASE}/data/${id}`, function (res) {
        if (!res.ok) return;
        const m = res.data;
        currentId     = parseInt(m.Id_Messagerie);
        currentEstSys = estSys;
        $('#txt-id').val(currentId);
        $('#cbo-type').val(m.Type);
        $('#txt-sujet').val(m.Sujet);
        $('#txt-message').val(m.Message || '');
        $('#chk-cc').prop('checked', parseInt(m.Cc) === 1);
        $('#chk-replyto').prop('checked', parseInt(m.ReplyTo) === 1);

        const locked = estSys && !IS_ADMIN && !IS_CSR;
        $('#cbo-type, #txt-sujet, #txt-message').prop('readonly', locked);
        $('#cbo-type').prop('disabled', locked);
        $('#chk-cc').prop('disabled', locked);
        $('#chk-replyto').prop('disabled', locked);
        $('#btn-enregistrer').prop('disabled', locked);
        $('#btn-supprimer').prop('disabled', locked);
        $('#msg-systeme-info').toggleClass('d-none', !locked);
        majBoutonApercu();
        majMarqueursCra();
        setStatus('');
    }, 'json');
}

// ── Nouveau ───────────────────────────────────────────────────────────────────
$('#btn-nouveau').on('click', function () {
    currentId     = null;
    currentEstSys = false;
    $('#tbody-liste tr').removeClass('selected');
    $('#txt-id').val('');
    $('#cbo-type').prop('disabled', false).val($('#cbo-type option:first').val());
    $('#txt-sujet').prop('readonly', false).val('').trigger('focus');
    $('#txt-message').prop('readonly', false).val('');
    $('#chk-cc').prop('disabled', false).prop('checked', false);
    $('#chk-replyto').prop('disabled', false).prop('checked', false);
    $('#btn-enregistrer').prop('disabled', false);
    $('#btn-supprimer').prop('disabled', true);
    $('#msg-systeme-info').addClass('d-none');
    majBoutonApercu();
    majMarqueursCra();
    setStatus('');
});

// ── Aperçu HTML ──────────────────────────────────────────────────────────────
$('#btn-apercu-html').on('click', function () {
    document.getElementById('iframe-apercu').srcdoc = resoudreMarqueurs($('#txt-message').val());
    new bootstrap.Modal('#modal-apercu').show();
});

// ── Enregistrer ───────────────────────────────────────────────────────────────
$('#btn-enregistrer').on('click', function () {
    const isNew = currentId === null;
    const payload = {
        type:    $('#cbo-type').val(),
        sujet:   $('#txt-sujet').val().trim(),
        message: $('#txt-message').val().trim(),
        cc:      $('#chk-cc').is(':checked') ? '1' : '0',
        replyto: $('#chk-replyto').is(':checked') ? '1' : '0',
    };
    const url    = isNew ? MESSAGERIE_BASE : `${MESSAGERIE_BASE}/${currentId}`;
    const method = isNew ? 'POST' : 'PUT';

    $.ajax({ url, method, data: payload, dataType: 'json' }).done(function (res) {
        if (res.ok) { toast(res.msg); chargerListe(res.id); if (res.avertissement) nijacToast(res.avertissement, 'warning', 8000); }
        else { toast(res.msg, false); setStatus(res.msg, false); }
    });
});

// ── Supprimer ─────────────────────────────────────────────────────────────────
$('#btn-supprimer').on('click', function () {
    if (!currentId) return;
    const sujet = $('#txt-sujet').val();
    nijacConfirm(`Supprimer le message « ${sujet} » ?`, function () {
        $.ajax({ url: `${MESSAGERIE_BASE}/${currentId}`, method: 'DELETE', dataType: 'json' }).done(function (res) {
            if (res.ok) { toast(res.msg); chargerListe(); $('#btn-nouveau').trigger('click'); }
            else toast(res.msg, false);
        });
    }, null, {type: 'danger'});
});

// ── Afficher / masquer les marqueurs (fermés par défaut, choix mémorisé) ────
const CLE_MARQUEURS = 'nijac_ea93_marqueurs_visibles';
function afficherMarqueurs(visible, memoriser) {
    $('#cartouche-marqueurs').toggleClass('replie', !visible);
    $('#cart-bascule').attr('aria-expanded', visible ? 'true' : 'false');
    if (memoriser) { try { localStorage.setItem(CLE_MARQUEURS, visible ? '1' : '0'); } catch (e) { /* stockage indisponible */ } }
}
try { afficherMarqueurs(localStorage.getItem(CLE_MARQUEURS) === '1', false); } catch (e) { /* fermés */ }
$('#cart-bascule').on('click', () => afficherMarqueurs($('#cartouche-marqueurs').hasClass('replie'), true))
    .on('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); } });

// ── Clic sur un marqueur : insérer à la position du curseur ──────────────────
$(document).on('click', '[data-marqueur]', function () {
    const ta    = document.getElementById('txt-message');
    const texte = $(this).data('marqueur');
    // Éditeur HTML visuel (nijac-editeur.js) : insertion au curseur de l'éditeur.
    if (window.nijacEditeur && nijacEditeur.inserer('txt-message', texte)) { majBoutonApercu(); return; }
    const debut = ta.selectionStart ?? ta.value.length;
    const fin   = ta.selectionEnd   ?? debut;
    ta.setRangeText(texte, debut, fin, 'end');
    ta.focus();
    majBoutonApercu();
});

$('#txt-message').on('input', majBoutonApercu);

// ── Init ──────────────────────────────────────────────────────────────────────
$(function () {
    // Éditeur HTML visuel (si TinyMCE est installé) ; « Code source » réservé aux administrateurs.
    // Menu « Marqueurs » de l'éditeur (utile en plein écran) = marqueurs visibles du cartouche.
    const marqueursActifs = () => [...new Set($('#cartouche-marqueurs [data-marqueur]')
        .filter(function () { return !$(this).closest('.d-none').length; })
        .map(function () { return String($(this).attr('data-marqueur')); }).get())];
    if (window.nijacEditeur) nijacEditeur.attacher('txt-message', { source: IS_ADMIN, marqueurs: marqueursActifs });
    chargerListe();
    majBoutonApercu();
});
</script>
<script src="<?= base_url('asset/js/nijac-csrf.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-toast.js') ?>"></script>
<script src="<?= base_url('asset/js/nijac-sortable-table.js') ?>"></script>
</body>
</html>

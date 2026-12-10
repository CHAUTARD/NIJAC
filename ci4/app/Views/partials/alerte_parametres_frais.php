<?php
/**
 * Popup « paramètres de frais manquants » : s'affiche au chargement de la page quand
 * `indemnite_forfaitaire` ou `frais_kilometrique` est absent (ou vide) de la table
 * `configuration` — les montants sont alors calculés à 0, sans valeur de repli en dur.
 * Appel : <?= view('partials/alerte_parametres_frais') ?> avant </body> (Bootstrap chargé).
 * Requiert config/app_config.php (parametresFraisManquants, estAdmin), chargé par chaque contrôleur.
 */
$manquants = parametresFraisManquants();
if (!$manquants) return;
$admin = !empty($_SESSION['utilisateur']) && estAdmin();
?>
<div class="modal fade" id="modal-parametres-frais" tabindex="-1" aria-labelledby="modal-parametres-frais-titre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title" id="modal-parametres-frais-titre"><i class="bi bi-exclamation-triangle-fill me-2"></i>Paramètres de frais manquants</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p>Ces paramètres ne sont pas renseignés dans la configuration :</p>
                <ul>
                    <?php foreach ($manquants as $cle => $libelle): ?>
                    <li><strong><?= esc($libelle) ?></strong> (<code><?= esc($cle) ?></code>)</li>
                    <?php endforeach; ?>
                </ul>
                <p class="mb-0">Les montants qui en dépendent sont affichés à <strong>0</strong>.
                <?= $admin ? 'Renseignez-les dans l\'écran Paramètres (EA91).' : 'Prévenez la Ligue : un administrateur doit les renseigner.' ?></p>
            </div>
            <div class="modal-footer">
                <?php if ($admin): ?>
                <a href="<?= site_url('configuration') ?>" class="btn btn-sm btn-primary"><i class="bi bi-gear me-1"></i>Ouvrir les paramètres (EA91)</a>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<script>
window.addEventListener('load', () => new bootstrap.Modal(document.getElementById('modal-parametres-frais')).show());
</script>

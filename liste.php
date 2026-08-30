<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
exigerConnexion();
$titrePage = 'Interventions de maintenance';
require_once __DIR__ . '/includes/header.php';
?>

<div class="carte">
    <div class="barre-filtres">
        <div class="champ recherche">
            <label for="fRecherche">Recherche</label>
            <input type="text" id="fRecherche" placeholder="Bogie, locomotive, anomalie, technicien...">
        </div>
        <div class="champ">
            <label for="fDateDebut">Du</label>
            <input type="date" id="fDateDebut">
        </div>
        <div class="champ">
            <label for="fDateFin">Au</label>
            <input type="date" id="fDateFin">
        </div>
        <div class="champ">
            <label for="fLocomotive">Locomotive</label>
            <input type="text" id="fLocomotive" placeholder="ex : CC 2503">
        </div>
        <div class="champ">
            <label for="fElement">Élément</label>
            <select id="fElement">
                <option value="">Tous</option>
                <?php foreach (listeElementsConcernes() as $el): ?>
                    <option value="<?= e($el) ?>"><?= e($el) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="champ">
            <label for="fType">Type de maintenance</label>
            <select id="fType">
                <option value="">Tous</option>
                <?php foreach (listeTypesMaintenance() as $t): ?>
                    <option value="<?= e($t) ?>"><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="champ">
            <label for="fTechnicien">Technicien</label>
            <input type="text" id="fTechnicien" placeholder="Nom">
        </div>
        <div class="champ">
            <label for="fStatut">Statut</label>
            <select id="fStatut">
                <option value="">Tous</option>
                <?php foreach (listeStatuts() as $s): ?>
                    <option value="<?= e($s) ?>"><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-secondaire" id="btnReinitialiserFiltres">Réinitialiser</button>
        <button class="btn btn-accent" id="btnExporter">⭳ Exporter Excel</button>
    </div>
</div>

<div class="carte" style="padding:0;">
    <div class="conteneur-tableau">
        <table class="tableau-donnees">
            <thead>
                <tr>
                    <th data-tri="date_intervention">Date entrée</th>
                    <th data-tri="date_sortie_locomotive">Date sortie</th>
                    <th data-tri="numero_locomotive">Locomotive</th>
                    <th>Bogies — entrée</th>
                    <th>Bogies — sortie</th>
                    <th data-tri="type_maintenance">Maintenance</th>
                    <th data-tri="element_concerne">Élément</th>
                    <th>Moteurs — entrée</th>
                    <th>Moteurs — sortie</th>
                    <th>Essieux — entrée</th>
                    <th>Essieux — sortie</th>
                    <th data-tri="nature_anomalie">Anomalie</th>
                    <th data-tri="intervention_realisee">Intervention</th>
                    <th data-tri="technicien_responsable">Technicien</th>
                    <th data-tri="statut">Statut</th>
                    <th data-tri="observations">Observation</th>
                    <th data-tri="action">Action</th>
                </tr>
            </thead>
            <tbody id="corpsTableau">
                <tr><td colspan="17" class="etat-vide">Chargement des interventions...</td></tr>
            </tbody>
        </table>
    </div>
    <div class="pagination">
        <div class="pagination-info" id="infoPagination"></div>
        <div class="pagination-boutons" id="boutonsPagination"></div>
    </div>
</div>

<!-- Modale de confirmation de suppression -->
<div class="modal-overlay" id="modalSuppression">
    <div class="modal-boite">
        <h3>Supprimer cette intervention ?</h3>
        <p>Cette action est définitive et ne peut pas être annulée.</p>
        <div class="modal-actions">
            <button class="btn btn-secondaire" id="btnAnnulerSuppression">Annuler</button>
            <button class="btn btn-danger" id="btnConfirmerSuppression">Supprimer</button>
        </div>
    </div>
</div>

<script>
    const JETON_CSRF = <?= json_encode(jetonCSRF()) ?>;
    const ROLE_UTILISATEUR = <?= json_encode($_SESSION['role']) ?>;
</script>
<script src="assets/js/liste.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

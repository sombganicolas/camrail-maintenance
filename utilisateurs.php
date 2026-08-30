<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
exigerRole(['Administrateur']);
$titrePage = 'Gestion des utilisateurs';
require_once __DIR__ . '/includes/header.php';
?>

<div class="carte">
    <div class="flex-entre" style="margin-bottom:16px;">
        <h3 class="carte-titre mt-0" style="border:none; margin:0; padding:0;">Comptes utilisateurs</h3>
        <button class="btn btn-accent" id="btnNouvelUtilisateur">+ Nouvel utilisateur</button>
    </div>
    <div class="conteneur-tableau">
        <table class="tableau-donnees">
            <thead>
                <tr><th>Nom</th><th>Identifiant</th><th>Rôle</th><th>Atelier</th><th>Statut</th><th>Dernière connexion</th><th>Actions</th></tr>
            </thead>
            <tbody id="corpsUtilisateurs"><tr><td colspan="7" class="etat-vide">Chargement...</td></tr></tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="modalUtilisateur">
    <div class="modal-boite" style="max-width:460px;">
        <h3 id="titreModalUtilisateur">Nouvel utilisateur</h3>
        <form id="formUtilisateur">
            <input type="hidden" id="uf_id">
            <div class="champ" style="margin-bottom:12px;">
                <label for="uf_nom">Nom complet <span class="obligatoire">*</span></label>
                <input type="text" id="uf_nom" required>
            </div>
            <div class="champ" style="margin-bottom:12px;">
                <label for="uf_identifiant">Identifiant <span class="obligatoire">*</span></label>
                <input type="text" id="uf_identifiant" required>
            </div>
            <div class="champ" style="margin-bottom:12px;">
                <label for="uf_pass">Mot de passe <span id="uf_pass_note" class="obligatoire">*</span></label>
                <input type="password" id="uf_pass" placeholder="Laisser vide pour ne pas changer">
            </div>
            <div class="champ" style="margin-bottom:12px;">
                <label for="uf_role">Rôle <span class="obligatoire">*</span></label>
                <select id="uf_role" required>
                    <?php foreach (listeRoles() as $r): ?>
                        <option value="<?= e($r) ?>"><?= e($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="champ" style="margin-bottom:12px;">
                <label for="uf_atelier">Atelier</label>
                <input type="text" id="uf_atelier">
            </div>
            <div class="champ" style="margin-bottom:6px; flex-direction:row; align-items:center; gap:8px;">
                <input type="checkbox" id="uf_actif" style="width:auto;" checked>
                <label for="uf_actif" style="margin:0;">Compte actif</label>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondaire" id="btnFermerModalUtilisateur">Annuler</button>
                <button type="submit" class="btn btn-accent">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>const JETON_CSRF = <?= json_encode(jetonCSRF()) ?>; const ID_UTILISATEUR_COURANT = <?= (int)$_SESSION['id_utilisateur'] ?>;</script>
<script src="assets/js/utilisateurs.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

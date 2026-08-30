<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
exigerConnexion();
$titrePage = 'Nouvelle saisie de maintenance';
require_once __DIR__ . '/includes/header.php';
?>

<div class="carte">
    <div class="flex-entre" style="margin-bottom:16px;">
        <h3 class="carte-titre mt-0" style="border:none; margin:0; padding:0;">Formulaire de saisie</h3>
        <span class="texte-muted" id="indicateurModification" style="display:none;">Mode modification — intervention #<span id="idEnModification"></span></span>
    </div>

    <div class="alerte alerte-succes" id="alerteSucces"></div>
    <div class="alerte alerte-erreur" id="alerteErreurGlobale"></div>

    <form id="formSaisie">
        <input type="hidden" id="id_intervention" value="">
        <div class="grille-formulaire">

            <div class="champ">
                <label for="date_intervention">Date d'entrée <span class="obligatoire">*</span></label>
                <input type="date" id="date_intervention" required>
                <div class="message-erreur"></div>
            </div>

            <div class="champ">
                <label for="date_sortie_locomotive">Date de sortie</label>
                <input type="date" id="date_sortie_locomotive">
                <div class="message-erreur"></div>
                <span class="texte-muted" style="font-size:12px;">À renseigner quand la locomotive quitte l'atelier.</span>
            </div>

            <div class="champ">
                <label for="numero_locomotive">Numéro de locomotive <span class="obligatoire">*</span></label>
                <input type="text" id="numero_locomotive" placeholder="ex : CC 3002" required>
                <div class="message-erreur"></div>
            </div>

            <div class="champ">
                <label for="nombre_moteurs_bogie">Nombre de moteurs par bogie <span class="obligatoire">*</span></label>
                <select id="nombre_moteurs_bogie" required>
                    <?php foreach (listeNombresMoteurs() as $n): ?>
                        <option value="<?= e($n) ?>"><?= e($n) ?> moteurs / bogie (<?= (int)$n * 2 ?> au total)</option>
                    <?php endforeach; ?>
                </select>
                <div class="message-erreur"></div>
                <span class="texte-muted" style="font-size:12px;">Détermine le nombre de moteurs/essieux à saisir (4 ou 6).</span>
            </div>

            <div class="champ">
                <label for="type_maintenance">Type de maintenance <span class="obligatoire">*</span></label>
                <select id="type_maintenance" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach (listeTypesMaintenance() as $t): ?>
                        <option value="<?= e($t) ?>"><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="message-erreur"></div>
            </div>

            <div class="champ">
                <label for="atelier">Atelier <span class="obligatoire">*</span></label>
                <input type="text" id="atelier" placeholder="ex : Atelier Mécanique Douala" required>
                <div class="message-erreur"></div>
            </div>

            <div class="champ">
                <label for="element_concerne">Élément concerné <span class="obligatoire">*</span></label>
                <select id="element_concerne" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach (listeElementsConcernes() as $el): ?>
                        <option value="<?= e($el) ?>"><?= e($el) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="message-erreur"></div>
            </div>
        </div>

        <h3 class="carte-titre" style="margin-top:22px;">Bogies (2 par locomotive)</h3>
        <div class="grille-formulaire grille-composants">
            <div class="champ">
                <label>Numéros de bogie — entrée</label>
                <div class="groupe-composants" id="conteneurBogiesEntree"></div>
            </div>
            <div class="champ">
                <label>Numéros de bogie — sortie</label>
                <div class="groupe-composants" id="conteneurBogiesSortie"></div>
                <span class="texte-muted" style="font-size:12px;">À renseigner à la sortie de la locomotive.</span>
            </div>
        </div>

        <h3 class="carte-titre" style="margin-top:22px;">Moteurs (4 ou 6 par locomotive)</h3>
        <div class="grille-formulaire grille-composants">
            <div class="champ">
                <label>Numéros de moteur — entrée</label>
                <div class="groupe-composants" id="conteneurMoteursEntree"></div>
            </div>
            <div class="champ">
                <label>Numéros de moteur — sortie</label>
                <div class="groupe-composants" id="conteneurMoteursSortie"></div>
                <span class="texte-muted" style="font-size:12px;">À renseigner à la sortie de la locomotive.</span>
            </div>
        </div>

        <h3 class="carte-titre" style="margin-top:22px;">Essieux (4 ou 6 par locomotive)</h3>
        <div class="grille-formulaire grille-composants">
            <div class="champ">
                <label>Numéros d'essieu — entrée</label>
                <div class="groupe-composants" id="conteneurEssieuxEntree"></div>
            </div>
            <div class="champ">
                <label>Numéros d'essieu — sortie</label>
                <div class="groupe-composants" id="conteneurEssieuxSortie"></div>
                <span class="texte-muted" style="font-size:12px;">À renseigner à la sortie de la locomotive.</span>
            </div>
        </div>

        <div class="grille-formulaire" style="margin-top:22px;">
            <div class="champ pleine-largeur">
                <label for="nature_anomalie">Nature de l'anomalie <span class="obligatoire">*</span></label>
                <textarea id="nature_anomalie" placeholder="Décrire l'anomalie constatée..." required></textarea>
                <div class="message-erreur"></div>
            </div>

            <div class="champ pleine-largeur">
                <label for="intervention_realisee">Intervention réalisée <span class="obligatoire">*</span></label>
                <textarea id="intervention_realisee" placeholder="Décrire l'intervention effectuée..." required></textarea>
                <div class="message-erreur"></div>
            </div>

            <div class="champ">
                <label for="technicien_responsable">Agent responsable <span class="obligatoire">*</span></label>
                <input type="text" id="technicien_responsable" placeholder="Nom du technicien" required>
                <div class="message-erreur"></div>
            </div>

            <div class="champ">
                <label for="statut">Statut <span class="obligatoire">*</span></label>
                <select id="statut" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach (listeStatuts() as $s): ?>
                        <option value="<?= e($s) ?>"><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="message-erreur"></div>
            </div>

            <div class="champ pleine-largeur">
                <label for="observations">Observations</label>
                <textarea id="observations" placeholder="Remarques complémentaires (optionnel)"></textarea>
            </div>
        </div>

        <div class="actions-formulaire">
            <button type="submit" class="btn btn-accent" id="btnEnregistrer">Enregistrer l'intervention</button>
            <button type="button" class="btn btn-secondaire" id="btnAnnulerModif" style="display:none;">Annuler la modification</button>
            <button type="reset" class="btn btn-secondaire" id="btnReinitialiser">Réinitialiser</button>
        </div>
    </form>
</div>

<script>
    const JETON_CSRF = <?= json_encode(jetonCSRF()) ?>;
</script>
<script src="assets/js/saisie.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

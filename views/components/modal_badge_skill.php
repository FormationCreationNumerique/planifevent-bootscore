<?php

include_once __DIR__ . '/desc_badge.php'; 

global $wpdb;

$g = pe_get_game_prefix(); // récupère le préfixe game_

// Charger tous les badges
$badges = $wpdb->get_results("SELECT id, label FROM {$g}badge ORDER BY label ASC");

// Préparer un tableau avec conditions et paliers
$badges_data = [];

foreach ($badges as $badge) {
    $bid = intval($badge->id);

    // Récupérer conditions avec JOIN sur game_condition_type
    $conditions = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT bc.id, bc.seuil, bc.filtre_role, bc.periode, bc.skill_code,
                    ct.code, ct.label AS type_label, ct.description, ct.format
             FROM {$g}badge_condition bc
             INNER JOIN {$g}condition_type ct ON ct.id = bc.condition_type_id
             WHERE bc.badge_id = %d
             ORDER BY bc.id ASC",
            $bid
        ),
        ARRAY_A
    );

    // Récupérer paliers
    $paliers = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT gpc.palier_id, gpc.seuil, gp.label AS palier_label
             FROM {$g}badge_palier_condition gpc
             JOIN {$g}badge_palier gp ON gp.id = gpc.palier_id
             WHERE gpc.badge_id = %d
             ORDER BY gpc.palier_id ASC",
            $bid
        ),
        ARRAY_A
    );

    $badges_data[$bid] = [
        'label'      => $badge->label,
        'conditions' => $conditions,
        'paliers'    => $paliers,
    ];
}

/**
 * Fonction pour afficher une condition sous forme lisible
 */
function pe_render_condition_text_old($cond) {
    if (empty($cond) || empty($cond['code'])) return 'Aucune condition définie';

    $text = $cond['format'] ?? '';
    $replace = [
        '{seuil}' => $cond['seuil'] ?? '',
        '{skill_code}' => $cond['skill_code'] ?? '',
        '{periode}' => $cond['periode'] ?? '',
        '{filtre_role}' => $cond['filtre_role'] ?? '',
    ];
    foreach ($replace as $k => $v) {
        $text = str_replace($k, esc_html($v), $text);
    }
    return $text;
}
?>

<div class="modal fade" tabindex="-1" role="dialog" id="modalUpdateBadgeBenevol">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header">
                <h5 class="modal-title">Gestion des badges du bénévole</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer">
                </button>
            </div>

            <!-- BODY -->
            <div class="modal-body">
                <div class="hidden loaderBadge alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Chargement des données ...
                </div>
                <div class="hidden warningBadge alert alert-warning" role="alert">
                    <h4>Erreur : Veuillez sélectionner au moins un badge.</h4>
                </div>

                <form id="formUpdateBadgeBenevol" class="hidden">
                    <input type="hidden" name="idBenevole" id="badge_idBenevole">

                    <!-- TABLEAU DES BADGES DU BENEVOLE -->
                    <div id="zoneSumUpBadge">
                        <div class="row">
                            <h6 class="col-9">Badges du bénévole :</h6>
                            <button type="button" id="btnShowAddBadge" class="btn btn-info btn-sm mb-3 float-end" onclick="editerBadge()">
                                <i class="fa fa-plus"></i> Ajouter un badge
                            </button>
                        </div>
                        <table class="table table-striped table-sm table-bordered" id="table_badges_benevole">
                            <thead class="thead-dark">
                                <tr>
                                    <th>Badge</th>
                                    <th>Palier</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody><!-- Dynamique via JS --></tbody>
                        </table>
                    </div>

                    <div id="zoneEditBadge" class="hidden">
                        <div id="selectBadgeContainer" class="mb-3">
                            <div class="row">
                                <div class="col-9">
                                    <label for="selectBadge">Choisissez un badge :</label>
                                    <select id="selectBadge" class="form-control" onchange="editBadge_changeSelectBadge(this)">
                                        <option value="-1">-- Sélectionnez un badge --</option>
                                        <?php foreach ($badges_data as $id => $badge): ?>
                                            <option value="<?php echo $id; ?>"><?php echo esc_html($badge['label']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-3">
                                    <button type="button" class="btn btn-info btn-sm float-end" onclick="retourZoneSumUpBadge()">
                                        <i class="fa-solid fa-arrow-left"></i> Retour
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="tab-content mt-3" id="badge_tab_content">
                            <?php foreach ($badges_data as $id => $badge): ?>
                                <div class="tab-pane fade" id="badge-<?php echo $id; ?>">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="card shadow-sm m-0 p-1">
                                                <div class="card-body">
                                                    <h5 class="card-title">🏅 <?php echo esc_html($badge['label']); ?></h5>

                                                    <!-- CONDITIONS -->
                                                    <h6 class="card-subtitle mb-2 text-muted"><strong>Condition(s) :</strong></h6>
                                                    <?php if (!empty($badge['conditions'])): ?>
                                                        <ul>
                                                            <?php foreach ($badge['conditions'] as $cond): ?>
                                                                <li><?php echo pe_render_condition_text($cond); ?></li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    <?php else: ?>
                                                        <p><em>Aucune condition définie</em></p>
                                                    <?php endif; ?>

                                                    <!-- PALIERS -->
                                                    <h6 class="mt-3"><strong>Paliers :</strong></h6>
                                                    <?php if (!empty($badge['paliers'])): ?>
                                                        <ul>
                                                            <?php foreach ($badge['paliers'] as $palier): ?>
                                                                <li>
                                                                    <span class="badge text-bg-info"><?php echo esc_html($palier['palier_label']); ?></span> → seuil :
                                                                    <strong><?php echo esc_html($palier['seuil']); ?></strong>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>

                                                    <?php else: ?>
                                                        <p><em>Aucun palier défini</em></p>
                                                    <?php endif; ?>

                                                </div>
                                            </div><!-- card shadow-sm mb-3" -->
                                        </div>
                                        <div class="col">
                                                <?php if (!empty($badge['paliers'])): ?>
                                                    <!-- INPUT PALIER -->
                                                    <div class="mb-3">
                                                        <label>Palier :</label>
                                                        <select id="palier-<?php echo $id; ?>" class="select_palier">
                                                            <?php foreach ($badge['paliers'] as $palier): ?>
                                                                <option value="<?php echo esc_html($palier['palier_id']); ?>">
                                                                    <?php echo esc_html($palier['palier_label']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                <?php endif; ?>
                                                <!-- BOUTON AJOUTER -->
                                                <button type="button" class="btn btn-success btnAddBadgeToTable"
                                                        onclick="btnAddBadgeToTable(this)"
                                                        data-badge-id="<?php echo $id; ?>"
                                                        data-badge-label="<?php echo esc_attr($badge['label']); ?>">
                                                    <i class="fa fa-plus"></i> Ajouter ce badge
                                                </button>
                                        </div>
                                    </div>
                                    
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </form>
            </div>

            <!-- FOOTER -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="btnValidateUpdateBadge">Enregistrer</button>
            </div>
        </div>
    </div>
</div>

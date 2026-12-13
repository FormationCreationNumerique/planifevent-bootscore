<?php
/**
 * Plugin Name: PlanifEvent - Badges Display (updated)
 * Description: Affiche la liste des badges, catégories, paliers et conditions (nouveau modèle relationnel)
 * Version: 1.1
 * Author: PlanifEvent
 */

if (!defined('ABSPATH')) exit;

$current_user_ID = null;
$current_user_ID = isset($__user_id) ? $__user_id : null;
if ( empty($current_user_ID) ){
    $current_user_ID = isset($_GET['idu']) ? (int) esc_sql($_GET['idu']) : null;
}

/**
 * Préfixe des tables game_
 */
function pe_get_game_prefix() {
    global $wpdb;
    $candidate = $wpdb->prefix . 'game_';
    if ($wpdb->get_var( $wpdb->prepare("SHOW TABLES LIKE %s", $candidate . "badge") )) return $candidate;
    return 'game_';
}

/**
 * Transforme une condition en texte lisible
 */
function pe_render_condition_text($cond) {
    if (empty($cond) || empty($cond['code'])) return 'Aucune condition définie';

    $text = $cond['format'] ?? '';
    $replace = [
        '{seuil}' => $cond['seuil'] ?? '',
        '{skill_code}' => $cond['skill_code'] ?? '',
        '{periode}' => $cond['periode'] ?? '',
        '{filtre_role}' => $cond['filtre_role'] ?? '',
    ];

    // gestion du prefix/suffix (optionnel)
    if (isset($cond['prefix'])) $text = $cond['prefix'] . $text;
    if (isset($cond['suffix'])) $text .= $cond['suffix'];

    foreach ($replace as $k => $v) {
        $text = str_replace($k, esc_html($v), $text);
    }

    return $text;
}

/**
 * Récupère tous les badges avec conditions et paliers
 */
function pe_fetch_all_badges_data() {
    global $wpdb;
    $g = pe_get_game_prefix(); // verifie que le prefix BDD "game_" soit ok

    $t_badge = $g . 'badge';
    $t_cat = $g . 'badge_categorie';
    $t_cond = $g . 'badge_condition';
    $t_cond_type = $g . 'condition_type';
    $t_pal = $g . 'badge_palier';
    $t_pal_cond = $g . 'badge_palier_condition';

    $badges = $wpdb->get_results("
        SELECT b.id, b.code, b.label, b.unique_per_user,
               c.code AS categorie_code, c.label AS categorie_label
        FROM {$t_badge} b
        LEFT JOIN {$t_cat} c ON c.id = b.categorie_id
        ORDER BY c.label, b.label
    ");

    if (empty($badges)) return [];

    $result = [];
    foreach ($badges as $b) {
        $bid = intval($b->id);

        // Conditions avec JOIN sur condition_type
        $conds = $wpdb->get_results($wpdb->prepare("
            SELECT bc.id, bc.seuil, bc.filtre_role, bc.periode, bc.skill_code,
                   ct.code, ct.label, ct.description, ct.format
            FROM {$t_cond} bc
            INNER JOIN {$t_cond_type} ct ON ct.id = bc.condition_type_id
            WHERE bc.badge_id = %d
            ORDER BY bc.id ASC
        ", $bid), ARRAY_A);

        // Paliers
        $paliers = $wpdb->get_results($wpdb->prepare("
            SELECT pc.id AS pc_id, p.id AS palier_id, p.label AS palier_label, pc.seuil
            FROM {$t_pal_cond} pc
            JOIN {$t_pal} p ON p.id = pc.palier_id
            WHERE pc.badge_id = %d
            ORDER BY p.ordre ASC
        ", $bid), ARRAY_A);

        $result[] = [
            'id' => $bid,
            'code' => $b->code,
            'label' => $b->label,
            'unique' => boolval($b->unique_per_user),
            'categorie' => ['code' => $b->categorie_code, 'label' => $b->categorie_label],
            'conditions' => $conds,
            'paliers' => $paliers,
        ];
    }

    return $result;
}


/**
 * Affichage des badges selon plusieurs modes
 *
 * @param int    $mode       Mode d'affichage
 *                          0 : Tous les badges sauf ceux du bénévole
 *                          1 : Tous les badges (y compris ceux du bénévole)
 *                          2 : Uniquement les badges du bénévole
 *                          3 : Uniquement les badges du bénévole sur une période donnée
 * @param int    $user_id    ID du bénévole
 * @param int    $periode_id ID de la période (optionnel)
 * @return string            HTML généré
 */
function pe_badges_full2($mode = 0, $user_id = null, $periode_id = null) {
    global $wpdb;

    // Récupère toutes les infos enrichies sur les badges
    $badges = pe_fetch_all_badges_data();
    if (empty($badges)) {
        return '<p>Aucun badge défini.</p>';
    }

    // Préfixe des tables
    $g = pe_get_game_prefix();
    $t_badge_user = $g . 'badge_user';

    // Badges utilisateur avec palier_id
    $user_badges = [];
    if (!empty($user_id) && $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $t_badge_user))) {
        $query = "SELECT badge_id, palier_id FROM {$t_badge_user} WHERE user_id=%d";
        if (!empty($periode_id) && $mode === 3) {
            $query .= $wpdb->prepare(" AND event_periode_id=%d", $periode_id);
        }
        $results = $wpdb->get_results($wpdb->prepare($query, $user_id), ARRAY_A);

        // Indexer les badges par leur ID
        foreach ($results as $row) {
            $user_badges[$row['badge_id']] = $row['palier_id'];
        }
    }

    // Filtrage des badges selon le mode choisi
    $badges = array_filter($badges, function($b) use ($mode, $user_badges) {
        switch ($mode) {
            case 0: return !isset($user_badges[$b['id']]);    // Tous sauf ceux du bénévole
            case 1: return true;                              // Tous
            case 2: return isset($user_badges[$b['id']]);     // Uniquement ceux du bénévole
            case 3: return isset($user_badges[$b['id']]);     // Badges du bénévole sur période
            default: return true;
        }
    });

    // Catégories uniques pour le sélecteur
    $categories = [];
    foreach ($badges as $b) {
        if (!isset($categories[$b['categorie']['code']])) {
            $categories[$b['categorie']['code']] = $b['categorie']['label'];
        }
    }

    ob_start(); ?>
    <div class="container mt-4">
        <?php if ($mode != 3) : ?>
        <!-- Filtres -->
        <div class="mb-3">
            <label for="pe_badge_category"><strong>Filtrer par catégorie :</strong></label>
            <select id="pe_badge_category" class="form-control">
                <?php if (!empty($user_id)): ?>
                    <option value="my_badges" selected>⭐ Mes badges</option>
                <?php endif; ?>
                <option value="all">Toutes les catégories</option>
                <?php foreach ($categories as $cat_code => $cat_label): ?>
                    <option value="<?php echo esc_attr($cat_code); ?>">
                        <?php echo esc_html($cat_label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <!-- Grille des badges -->
        <div class="row" id="pe_badges_grid">
            <?php foreach ($badges as $b): 
                $has_badge = isset($user_badges[$b['id']]) ? '1' : '0';
                $palier_user = null;

                // Si le user a le badge, on cherche le palier correspondant
                if ($has_badge === '1' && !empty($b['paliers'])) {
                    foreach ($b['paliers'] as $p) {
                        if ($p['palier_id'] == $user_badges[$b['id']]) {
                            $palier_user = $p['palier_label'];
                            break;
                        }
                    }
                }
            ?>
            <div class="col-12 col-md-6 pe-badge-card-wrapper"
                 data-category="<?php echo esc_attr($b['categorie']['code']); ?>"
                 data-has-badge="<?php echo esc_attr($has_badge); ?>">
                <div class="card shadow-sm pe-badge-card h-100">
                    <div class="card-body">
                        <h5 class="card-title">🏅 <?php echo esc_html($b['label']); ?></h5>
                        <h6 class="card-subtitle mb-2 text-muted">
                            Catégorie : <?php echo esc_html($b['categorie']['label']); ?>
                        </h6>
                        <p><strong>Unique :</strong> <?php echo $b['unique'] ? '✅ Oui' : '❌ Non'; ?></p>

                        <!-- Conditions -->
                        <?php if (!empty($b['conditions'])): ?>
                            <div><strong>Condition(s) :</strong><ul>
                                <?php foreach ($b['conditions'] as $cond): ?>
                                    <li><?php echo pe_render_condition_text($cond); ?></li>
                                <?php endforeach; ?>
                            </ul></div>
                        <?php else: ?>
                            <p><em>Aucune condition définie</em></p>
                        <?php endif; ?>

                        <!-- Paliers -->
                        <?php if (!empty($b['paliers'])): ?>
                            <div><strong>Paliers :</strong><ul>
                                <?php foreach ($b['paliers'] as $p): ?>
                                    <li>
                                        <span class="badge text-bg-info">
                                            <?php echo esc_html($p['palier_label']); ?>
                                        </span>
                                        → seuil : <strong><?php echo esc_html($p['seuil']); ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul></div>
                        <?php else: ?>
                            <p><em>Pas de paliers</em></p>
                        <?php endif; ?>

                        <!-- Statut utilisateur -->
                        <?php if (!empty($user_id)): ?>
                            <?php if ($has_badge === '1' ): ?>
                            <div class="alert alert-success mt-2">
                                <strong>Bravos pour son obtention !</strong>
                                <?php if ($has_badge === '1' && $palier_user): ?>
                                    <br>🎯 Palier atteint : <strong><?php echo esc_html($palier_user); ?></strong>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($mode != 3) : ?>
    <script>
    jQuery(document).ready(function($) {
        $('#pe_badge_category').on('change', function() {
            var sel = $(this).val();
            if(sel === 'all') {
                $('.pe-badge-card-wrapper').show();
            } else if(sel === 'my_badges') {
                $('.pe-badge-card-wrapper').hide();
                $('.pe-badge-card-wrapper[data-has-badge="1"]').show();
            } else {
                $('.pe-badge-card-wrapper').hide();
                $('.pe-badge-card-wrapper[data-category="'+sel+'"]').show();
            }
        }).change();
    });
    </script>
    <?php endif; ?>
    <?php
    return ob_get_clean();
}

/**
 * Affichage des badges selon plusieurs modes
 *
 * @param int    $mode        Mode d'affichage :
 *                            0 : Tous les badges sauf ceux du bénévole
 *                            1 : Tous les badges (y compris ceux du bénévole)
 *                            2 : Uniquement les badges du bénévole
 *                            3 : Uniquement les badges du bénévole sur une période donnée
 * @param int    $user_id     ID du bénévole
 * @param int    $periode_id  ID de la période (optionnel)
 * @return string             HTML généré
 */
function pe_badges_full($mode = 0, $user_id = null, $periode_id = null) {
    global $wpdb;
    $event = null;

	if (!empty($periode_id) ){
		// on remonte tous les events du benevoles
		$rqt = "SELECT DISTINCT e.*
				FROM mod17_events e, event_periode ep
				WHERE ep.event_id  = e.ide
				AND ep.id  = $periode_id";
		$event = $wpdb->get_row($rqt );
        if (empty($event) || $event->moderateur_bloc_badge){
            return "<div class='badge rounded-pill text-bg-warning me-2'>Désactivé par les modérateurs</div>";
        }
	}

    // Récupère toutes les infos enrichies sur les badges
    $badges = pe_fetch_all_badges_data();
    if (empty($badges)) {
        return '<p>Aucun badge défini.</p>';
    }

    // $countByCategory = [];
    // // on compre le nb de badge par cat pour savoir si on fait un col-mdr 12 ou col-md 6
    // foreach ($badges as $item) {
    //     $categoryCode = $item['categorie']['code'];
    //     if (!isset($countByCategory[$categoryCode])) {
    //         $countByCategory[$categoryCode] = 0;
    //     }
    //     $countByCategory[$categoryCode]++;
    // }

    // Préfixe des tables
    $g = pe_get_game_prefix();
    $t_badge_user = $g . 'badge_user';

    // Badges utilisateur avec palier_id, nb d'obtentions et périodes
    $user_badges = [];
    if (!empty($user_id) && $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $t_badge_user))) {
        $query = "SELECT bu.badge_id, bu.palier_id, ep.event_id, e.name event_name, COUNT(*) AS nb_obtentions
                  FROM {$t_badge_user}  bu, event_periode ep, mod17_events e
                  WHERE bu.user_id=%d
                  AND e.moderateur_bloc_badge = 0
                  AND e.moderateur_blocked = 0
                  AND ep.id = bu.event_periode_id
                  AND ep.event_id = e.ide";
        if (!empty($periode_id) && $mode === 3) {
            $query .= $wpdb->prepare(" AND event_periode_id=%d", $periode_id);
        }
        $query .= " GROUP BY bu.badge_id, bu.palier_id, ep.event_id, e.name";

        $results = $wpdb->get_results($wpdb->prepare($query, $user_id), ARRAY_A);

        // Indexer les badges par leur ID
        foreach ($results as $row) {
            $user_badges[$row['badge_id']][] = [
                'palier_id'       => $row['palier_id'],
                'nb_obtentions'   => $row['nb_obtentions'],
                'event_id'        => $row['event_id'],
                'event_name'      => $row['event_name']
            ];
        }
    }

    // Filtrage des badges selon le mode choisi
    $badges = array_filter($badges, function($b) use ($mode, $user_badges) {
        switch ($mode) {
            case 0: return !isset($user_badges[$b['id']]);    // Tous sauf ceux du bénévole
            case 1: return true;                              // Tous
            case 2: return isset($user_badges[$b['id']]);     // Uniquement ceux du bénévole
            case 3: return isset($user_badges[$b['id']]);     // Badges du bénévole sur période
            default: return true;
        }
    });

    // Catégories uniques pour le sélecteur
    $categories = [];
    foreach ($badges as $b) {
        if (!isset($categories[$b['categorie']['code']])) {
            $categories[$b['categorie']['code']] = $b['categorie']['label'];
        }
    }

    ob_start(); ?>
    <div class="container mt-4">
        <?php if ($mode != 3) : ?>
        <!-- Filtres -->
        <div class="mb-3">
            <label for="pe_badge_category"><strong>Filtrer par catégorie :</strong></label>
            <select id="pe_badge_category" class="form-control">
                <?php if (!empty($user_id)): ?>
                    <option value="my_badges" selected>⭐ Mes badges</option>
                <?php endif; ?>
                <option value="all">Toutes les catégories</option>
                <?php foreach ($categories as $cat_code => $cat_label): ?>
                    <option value="<?php echo esc_attr($cat_code); ?>">
                        <?php echo esc_html($cat_label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <!-- Grille des badges -->
        <div class="row" id="pe_badges_grid">
            <?php foreach ($badges as $b): 
                $has_badge = isset($user_badges[$b['id']]) ? '1' : '0';
                $palier_user = null;
                $infos_user = [];

                // Si le user a ce badge, on récupère ses infos d'obtention
                if ($has_badge === '1') {
                    foreach ($user_badges[$b['id']] as $badge_info) {
                        // Cherche le label du palier
                        $palier_label = null;
                        foreach ($b['paliers'] as $p) {
                            if ($p['palier_id'] == $badge_info['palier_id']) {
                                $palier_label = $p['palier_label'];
                                break;
                            }
                        }
                        $infos_user[] = [
                            'palier'          => $palier_label,
                            'nb_obtentions'   => $badge_info['nb_obtentions'],
                            'event_id'        => $badge_info['event_id'],
                            'event_name'      => $badge_info['event_name']
                        ];
                    }
                }
            ?>
            <div class=" col-md-6 pe-badge-card-wrapper"
                 data-category="<?php echo esc_attr($b['categorie']['code']); ?>"
                 data-has-badge="<?php echo esc_attr($has_badge); ?>">
                <div class="card shadow-sm pe-badge-card h-100">
                    <div class="card-body">
                        <h5 class="card-title">🏅 <?php echo esc_html($b['label']); ?></h5>
                        <h6 class="card-subtitle mb-2 text-muted">
                            Catégorie : <?php echo esc_html($b['categorie']['label']); ?>
                        </h6>
                        <p><strong>Unique :</strong> <?php echo $b['unique'] ? '✅ Oui' : '❌ Non'; ?></p>

                        <!-- Conditions -->
                        <?php if (!empty($b['conditions'])): ?>
                            <div><strong>Condition(s) :</strong><ul>
                                <?php foreach ($b['conditions'] as $cond): ?>
                                    <li><?php echo pe_render_condition_text($cond); ?></li>
                                <?php endforeach; ?>
                            </ul></div>
                        <?php else: ?>
                            <p><em>Aucune condition définie</em></p>
                        <?php endif; ?>

                        <!-- Paliers -->
                        <?php if (!empty($b['paliers'])): ?>
                            <div><strong>Paliers :</strong><ul>
                                <?php foreach ($b['paliers'] as $p): ?>
                                    <li>
                                        <span class="badge text-bg-info">
                                            <?php echo esc_html($p['palier_label']); ?>
                                        </span>
                                        → seuil : <strong><?php echo esc_html($p['seuil']); ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul></div>
                        <?php else: ?>
                            <p><em>Pas de paliers</em></p>
                        <?php endif; ?>

                        <!-- Statut utilisateur -->
                        <?php if (!empty($user_id) && $has_badge === '1'): ?>
                            <div class="alert alert-success mt-2">
                                <strong>🎉 Badge obtenu !</strong>
                                <?php foreach ($infos_user as $info): ?>
                                    <div class="mt-2">
                                        🎯 Palier atteint : <strong><?php echo esc_html($info['palier']); ?></strong>
                                        <?php if ( $mode == 1 || $mode == 2 ): ?>
                                        <br>
                                        <span class="badge text-bg-info" title="🔄 Nombre d'obtentions"><?php echo esc_html($info['nb_obtentions']); ?> fois</span> 
                                        <strong><?php echo esc_html($info['event_name']); ?></strong>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($mode != 3) : ?>
    <script>
    jQuery(document).ready(function($) {
        $('#pe_badge_category').on('change', function() {
            var sel = $(this).val();
            if(sel === 'all') {
                $('.pe-badge-card-wrapper').show();
            } else if(sel === 'my_badges') {
                $('.pe-badge-card-wrapper').hide();
                $('.pe-badge-card-wrapper[data-has-badge="1"]').show();
            } else {
                $('.pe-badge-card-wrapper').hide();
                $('.pe-badge-card-wrapper[data-category="'+sel+'"]').show();
            }
        }).change();
    });
    </script>
    <?php endif; ?>
    <?php
    return ob_get_clean();
}

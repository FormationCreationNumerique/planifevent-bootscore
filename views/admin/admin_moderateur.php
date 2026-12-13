<?php
// Sécurité
if (!defined('ABSPATH')) exit;

/**
 * Shortcode pour afficher le tableau des événements avec switch
 */
function mod17_events_table() {
    global $wpdb;

    // Récupération des événements avec jointure pour les infos utilisateur
    $events = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}events");

    // Ajout du nonce pour AJAX
    wp_localize_script('jquery', 'ajax_object', array(
        'security' => wp_create_nonce('planif_event_security')
    ));

    ob_start();
    ?>
    <div class="container-fluid p-0">
        <div class="row">
            <div class="col-12">
                <h2 class="my-4">Gestion des événements</h2>
                <div class="table-responsive" style="height: calc(100vh - 200px); overflow-y: auto;">
                    <table class="table table-striped table-bordered table-hover">
                        <custom-element data-json="%7B%22type%22%3A%22table-metadata%22%2C%22attributes%22%3A%7B%22title%22%3A%22%C3%89v%C3%A9nements%22%7D%7D" />
                        <thead class="thead-dark sticky-top">
                            <tr>
                                <th scope="col" style="width: 5%;">ID</th>
                                <th scope="col" style="width: 20%;">Nom de l'événement</th>
                                <th scope="col" style="width: 15%;">Organisateur</th>
                                <th scope="col" style="width: 15%;">Email</th>
                                <th scope="col" style="width: 20%;">Adresse</th>
                                <th scope="col" style="width: 10%;">Ville</th>
                                <th scope="col" class="text-center" style="width: 5%;">Bloquer</th>
                                <th scope="col" class="text-center" style="width: 5%;">Badges</th>
                                <th scope="col" class="text-center" style="width: 5%;">Jetons</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event) :
                            
                                $user = get_userdata($event->user_id);
                                $organizer_name = $user ? $user->display_name : '';
                                $user_email = $user ? $user->user_email : '';
                                $first_name = $user ? $user->first_name : '';
                                $last_name = $user ? $user->last_name : '';

                                // Préparation des noms
                                $organizer_name = '';
                                if (!empty($first_name) || !empty($last_name)) {
                                    $organizer_name = trim($first_name . ' ' . $last_name);
                                } elseif (!empty($event->display_name)) {
                                    $organizer_name = $event->display_name;
                                }
                            ?>
                                <tr>
                                    <td><?php echo esc_html($event->ide); ?></td>
                                    <td><?php echo esc_html($event->name); ?></td>
                                    <td><?php echo esc_html($organizer_name); ?></td>
                                    <td><?php echo esc_html($user_email); ?></td>
                                    <td><?php echo esc_html($event->adresse); ?></td>
                                    <td><?php echo esc_html($event->ville); ?></td>

                                    <!-- Switch Bloquer -->
                                    <td class="text-center">
                                        <div class="form-check form-switch">
                                            <input type="checkbox"
                                                   class="form-check-input " onchange="isblocked(this)"
                                                   id="block-<?php echo esc_attr($event->ide); ?>"
                                                   data-event-id="<?php echo esc_attr($event->ide); ?>"
                                                   data-field="moderateur_blocked"
                                                   <?php checked($event->moderateur_blocked, 1); ?>>
                                            <label class="form-check-label"
                                                   for="block-<?php echo esc_attr($event->ide); ?>"></label>
                                        </div>
                                    </td>

                                    <!-- Switch Badges -->
                                    <td class="text-center">
                                        <div class="form-check form-switch">
                                            <input type="checkbox"
                                                   class="form-check-input " onchange="isblocked(this)"
                                                   id="badge-<?php echo esc_attr($event->ide); ?>"
                                                   data-event-id="<?php echo esc_attr($event->ide); ?>"
                                                   data-field="moderateur_bloc_badge"
                                                   <?php checked($event->moderateur_bloc_badge, 1); ?>>
                                            <label class="form-check-label"
                                                   for="badge-<?php echo esc_attr($event->ide); ?>"></label>
                                        </div>
                                    </td>

                                    <!-- Switch Jetons -->
                                    <td class="text-center">
                                        <div class="form-check form-switch">
                                            <input type="checkbox"
                                                   class="form-check-input " onchange="isblocked(this)"
                                                   id="jeton-<?php echo esc_attr($event->ide); ?>"
                                                   data-event-id="<?php echo esc_attr($event->ide); ?>"
                                                   data-field="moderateur_bloc_jeton"
                                                   <?php checked($event->moderateur_bloc_jeton, 1); ?>>
                                            <label class="form-check-label"
                                                   for="jeton-<?php echo esc_attr($event->ide); ?>"></label>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Style pour le scroll fluide et l'en-tête fixe */
        .table-responsive {
            border: 1px solid #dee2e6;
            border-radius: 4px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .sticky-top {
            position: sticky;
            top: 0;
            z-index: 10;
            background-color: #343a40;
        }

        /* Amélioration du style des switches */
        .form-switch {
            padding-left: 2.25rem;
            cursor: pointer;
        }

        .form-check-label::before,
        .form-check-label::after {
            cursor: pointer;
        }

        /* Style pour les colonnes */
        table th, table td {
            vertical-align: middle;
        }
    </style>

    <?php
    return ob_get_clean();
}


// Affichage du shortcode
if (!empty($_SERVER['QUERY_STRING']) && strpos((string) $_SERVER['QUERY_STRING'], 'page=moderateur-event') !== false) {
    echo '<div class="container-fluid p-0">';
    echo mod17_events_table();
    echo '</div>';
}
?>

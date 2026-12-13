<?php
// Sécurité
if (!defined('ABSPATH')) exit;

global $wpdb;
global $current_user;


/**
 * Description: Affiche la liste des annonces avec options de gestion
 */

// Vérification des droits d'accès
if (!in_array('moderateur', $current_user->roles)) {
    wp_die(__('Vous n\'avez pas les droits nécessaires pour accéder à cette page.'));
}



// Vérifiez si l'utilisateur est connecté, sinon redirigez-le vers la page de connexion
if (!is_user_logged_in()) {
    wp_redirect(wp_login_url());
    exit;
}


// Traitement de la mise à jour du statut
//-----------------------------------------------------
if (isset($_POST['update_status']) && isset($_POST['status'])) {
    $announcement_id = intval($_POST['update_status']);
    $new_status = sanitize_text_field($_POST['status']);


    // Récupérer l'ancien statut si disponible
    $old_status = $wpdb->get_var($wpdb->prepare(
        "SELECT status FROM pe_annonces WHERE id = %d",
        $announcement_id
    ));

    // Mise à jour de la table
    $wpdb->update(
        "pe_annonces",
        ['status' => $new_status],
        ['id' => $announcement_id],
        ['%s'],
        ['%d']
    );

    notify_annonce_creator_status_change($announcement_id, $new_status, $old_status);

    // Rafraîchissez la page après mise à jour
    // wp_redirect(get_permalink());
    // exit;
}


// Récupérer les annonces depuis la base de données sans filtre
//----------------------------------------------------------------------
$query = "
    SELECT a.*, u.display_name as user_name
    FROM pe_annonces a
    LEFT JOIN {$wpdb->prefix}users u ON a.user_id = u.ID
    WHERE 1=1 -- sert pour le filtre
";


// Récupération des paramètres de filtre
//-----------------------------------------------------------
$user_depos = [];
$query_u = "SELECT DISTINCT a.user_id, u.display_name 
            FROM pe_annonces a
            LEFT JOIN {$wpdb->prefix}users u ON a.user_id = u.ID";
$user_depos = $wpdb->get_results($query_u);



$type_filter = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
$status_filter = isset($_POST['status_filtre']) ? sanitize_text_field($_POST['status_filtre']) : '';
$user_filter = isset($_POST['user']) ? intval( $_POST['user']) : 0;
$date_from = isset($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
$date_to = isset($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '';


$params = [];
// Ajout des filtres à la requête
if ( isset($_POST['filtrer']) ) {
    if (!empty($type_filter)) {
        $query .= " AND a.type = %s";
        $params[] = $type_filter;
    }

    if (!empty($status_filter)) {
        $query .= " AND a.status = %s";
        $params[] = $status_filter;
    }

    if (!empty($user_filter)) {
        $query .= " AND a.user_id = %d";
        $params[] = $user_filter;
    }

    if (!empty($date_from)) {
        $query .= " AND DATE(a.created_at) >= %s";
        $params[] = date('Y-m-d', strtotime($date_from));
    }

    if (!empty($date_to)) {
        $query .= " AND DATE(a.created_at) <= %s";
        $params[] = date('Y-m-d', strtotime($date_to));
    }
}
// Tri et exécution
$query .= " ORDER BY a.created_at DESC";

if (!empty($params) ) {
    $rqt = $wpdb->prepare($query, $params);
    $annonces = $wpdb->get_results($rqt);
} else {
    $annonces = $wpdb->get_results($query);
}








/**
 * Envoie un email au créateur de l'annonce lorsque son statut est modifié
 *
 * @param int $annonce_id ID de l'annonce
 * @param string $new_status Nouveau statut
 * @param string $old_status Ancien statut (optionnel)
 * @return bool True si l'envoi a réussi, False sinon
 */
function notify_annonce_creator_status_change($annonce_id, $new_status, $old_status = '') {
    // Vérifier que WordPress est bien chargé
    if (!function_exists('wp_mail') || !function_exists('get_userdata')) {
        return false;
    }

    global $wpdb;

    try {
        // Récupérer les détails de l'annonce avec vérification
        if (!isset($wpdb) || !$annonce_id) {
            return false;
        }

        $annonce = $wpdb->get_row($wpdb->prepare(
            "SELECT a.*, u.display_name as creator_name, u.user_email as creator_email, u.ID as creator_id
             FROM pe_annonces a
             LEFT JOIN {$wpdb->prefix}users u ON a.user_id = u.ID
             WHERE a.id = %d",
            intval($annonce_id)
        ));

        if (!$annonce || empty($annonce->creator_email)) {
            return false;
        }

        // Récupérer le modérateur qui a effectué la modification
        $current_user = wp_get_current_user();
        $moderator_name = $current_user->display_name;
        $moderator_email = $current_user->user_email;

        // Préparer les données spécifiques selon le type
        $type_labels = [
            'benevole' => 'Recherche de bénévoles',
            'evenement' => 'Événement',
            'promotion' => 'Promotion'
        ];

        $status_labels = [
            'pending' => 'En attente',
            'approved' => 'Approuvée',
            'rejected' => 'Rejetée',
            'expired' => 'Expirée'
        ];

        $annonce_type = isset($annonce->type) ? $annonce->type : 'benevole';
        $type_label = isset($type_labels[$annonce_type]) ? $type_labels[$annonce_type] : $annonce_type;
        $new_status_label = isset($status_labels[$new_status]) ? $status_labels[$new_status] : ucfirst($new_status);
        $old_status_label = $old_status ? (isset($status_labels[$old_status]) ? $status_labels[$old_status] : ucfirst($old_status)) : '';

        // Préparer le contenu de l'email
        $subject = "[PlanifEvent] Mise à jour du statut de votre annonce: " . esc_html($annonce->title);

        $logo_url = get_stylesheet_directory_uri() . '/assets/images/logo.png';
        if (!file_exists(get_stylesheet_directory() . '/assets/images/logo.png')) {
            $logo_url = 'https://planifevent.fr/wp-content/uploads/logo.png'; // URL de fallback
        }

        // Message différent selon le nouveau statut
        $status_message = '';
        $action_message = '';

        switch ($new_status) {
            case 'approved':
                $status_message = '<p style="color: #28a745;">Félicitations ! Votre annonce a été <strong>approuvée</strong> et est maintenant visible par tous les utilisateurs.</p>';
                $action_message = '<p>Vous n\'avez rien de plus à faire. Votre annonce est maintenant active.</p>';
                break;

            case 'rejected':
                $status_message = '<p style="color: #dc3545;">Nous regrettons de vous informer que votre annonce a été <strong>rejetée</strong>.</p>';
                $action_message = '<p>Vous pouvez la modifier et la soumettre à nouveau pour une nouvelle évaluation.</p>';
                break;

            case 'expired':
                $status_message = '<p style="color: #6c757d;">Votre annonce a été marquée comme <strong>expirée</strong>.</p>';
                $action_message = '<p>Si vous souhaitez la réactiver, vous pouvez la modifier et la soumettre à nouveau.</p>';
                break;

            case 'pending':
                $status_message = '<p style="color: #ffc107;">Votre annonce est de nouveau <strong>en attente de validation</strong>.</p>';
                $action_message = '<p>Un modérateur examinera votre annonce prochainement.</p>';
                break;
        }

        // Message commun
        $message = '
        <html>
        <body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
            <table width="80%" cellpadding="0" cellspacing="0" border="0" style="max-width: 100%; margin: 0 auto; background-color: #f9f9f9; padding: 20px;">
                <tr>
                    <td style="text-align: center; padding: 10px 0; border-bottom: 1px solid #eee;">
                        <img src="' . esc_url($logo_url) . '" alt="PlanifEvent Logo" style="max-width: 200px; height: auto;">
                    </td>
                    <td style="padding: 20px;">
                        <h2 style="color: #FFB412; margin-bottom: 20px;">Mise à jour du statut de votre annonce</h2>

                        <p style="margin-bottom: 20px;">Bonjour ' . esc_html($annonce->creator_name) . ',</p>

                        ' . $status_message . '
                    </td>
                </tr>
                <tr>
                    <td  colspan=2 style="padding: 20px;">
                        <table style="width: 100%; border-collapse: collapse; margin: 20px 0; border: 1px solid #ddd;">
                            <tr style="background-color: #f2f2f2;">
                                <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;" colspan="2">Détails de votre annonce</th>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd; width: 30%;"><strong>Titre:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($annonce->title) . '</td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Type:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($type_label) . '</td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Ancien statut:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($old_status_label) . '</td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Nouveau statut:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><span style="color: ' .
                                    ($new_status == 'approved' ? '#28a745' : ($new_status == 'rejected' ? '#dc3545' : ($new_status == 'expired' ? '#6c757d' : '#ffc107'))) . ';">' .
                                    esc_html($new_status_label) . '</span></td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Modifié par:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($moderator_name) . ' (' . esc_html($moderator_email) . ')</td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Date de modification:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . date_i18n('d/m/Y H:i', current_time('timestamp')) . '</td>
                            </tr>
                        </table>

                        ' . $action_message . '

                        <p style="margin: 20px 0; text-align: center;">
                            <a href="' . esc_url(admin_url('admin.php?page=create-annonce')) . '" style="display: inline-block; padding: 10px 20px; background-color: #FFB412; color: #fff; text-decoration: none; border-radius: 4px;">Voir mes annonces</a>
                        </p>

                        <p style="margin-bottom: 20px;">Si vous avez des questions, n\'hésitez pas à nous contacter.</p>

                        <p style="margin-bottom: 20px;">Cordialement,<br>L\'équipe PlanifEvent</p>
                    </td>
                </tr>
                <tr>
                    <td colspan=2 style="text-align: center; padding: 10px; background-color: #eee; font-size: 12px; color: #666;">
                        © ' . date('Y') . ' PlanifEvent. Tous droits réservés.
                    </td>
                </tr>
            </table>
        </body>
        </html>';

        // En-têtes de l'email
        $headers = [
            "MIME-Version: 1.0",
            "Content-type: text/html; charset=UTF-8",
            "From: PlanifEvent <noreply@planifevent.fr>",
            "Reply-To: " . esc_attr($moderator_email)
        ];

        // Envoyer l'email au créateur
        $sent = wp_mail(
            $annonce->creator_email,
            $subject,
            $message,
            $headers
        );

        if (!$sent) {
            error_log("Échec de l'envoi de l'email de notification de statut à " . $annonce->creator_email);
            return false;
        }

        return true;

    } catch (Exception $e) {
        error_log("Erreur dans notify_annonce_creator_status_change: " . $e->getMessage());
        return false;
    }
}









?>

<div class="container mt-5">
    <h2>Gestion des annonces</h2>

     <!-- Filtres -->
    <div class="row">
        <div class="col-md-12">
            <form method="POST" class="d-flex align-items-end">
                <div class="">
                    <select name="type" class="form-select">
                        <option value="">Tous les types</option>
                        <option value="benevole" <?php selected($type_filter, 'benevole'); ?>>Bénévoles</option>
                        <option value="evenement" <?php selected($type_filter, 'evenement'); ?>>Événements</option>
                        <option value="promotion" <?php selected($type_filter, 'promotion'); ?>>Promotions</option>
                    </select>
                </div>

                <div class="">
                    <select name="status_filtre" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="pending" <?php selected($status_filter, 'pending'); ?>>En attente</option>
                        <option value="approved" <?php selected($status_filter, 'approved'); ?>>Approuvé</option>
                        <option value="rejected" <?php selected($status_filter, 'rejected'); ?>>Rejeté</option>
                        <option value="expired" <?php selected($status_filter, 'expired'); ?>>Expiré</option>
                    </select>
                </div>

                <div class="">
                    <select name="user" class="form-select">
                        <option value="0">Tous les utilisateurs</option>
                        <?php foreach ($user_depos as $u): ?>
                            <option value="<?php echo esc_attr($u->user_id); ?>" <?php selected($user_filter, $u->user_id); ?>>
                                <?php echo esc_html($u->display_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="">
                    <input type="date" name="date_from" class="form-control" placeholder="Date de début"
                           value="<?php echo esc_attr($date_from); ?>">
                </div>

                <div class="">
                    <input type="date" name="date_to" class="form-control" placeholder="Date de fin"
                           value="<?php echo esc_attr($date_to); ?>">
                </div>

                <div class="">
                    <button type="submit" name="filtrer" class="btn btn-primary me-2">Filtrer</button>
                    <a href="<?php echo esc_url(get_permalink()); ?>" class="btn btn-secondary">Réinitialiser</a>
                </div>
            </form>
        </div>
    </div>


    <!-- TABLEAU -->
    <table class="table table-striped">
        <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">Titre</th>
                <th scope="col">Type</th>
                <th scope="col">Utilisateur</th>
                <th scope="col">Statut</th>
                <th scope="col">Créé le</th>
                <th scope="col">Mis à jour le</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($annonces): ?>
                <?php foreach ($annonces as $annonce): ?>
                    <tr>
                        <th scope="row"><?php echo esc_html($annonce->id); ?></th>
                        <td><?php echo esc_html($annonce->title); ?></td>
                        <td><?php echo ucfirst(esc_html($annonce->type)); ?></td>
                        <td><?php echo esc_html($annonce->user_name); ?></td>
                        <td>
                            <span class="badge 
                                <?php 
                                    switch ($annonce->status) {
                                        case 'pending': echo 'text-bg-warning'; break;
                                        case 'approved': echo 'text-bg-success'; break;
                                        case 'rejected': echo 'text-bg-danger'; break;
                                        case 'expired': echo 'text-bg-secondary'; break;
                                    }
                                ?>
                            ">
                                <?php echo ucfirst((string) $annonce->status); ?>
                            </span>
                        </td>
                        <td><?php echo date('d-m-Y H:i', strtotime($annonce->created_at)); ?></td>
                        <td><?php echo date('d-m-Y H:i', strtotime($annonce->updated_at)); ?></td>
                        <td>
                            <!-- Bouton pour afficher les détails de l'annonce -->
                            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#annonceModal<?php echo $annonce->id; ?>">Voir</button>

                            <!-- Bouton pour changer le statut de l'annonce -->
                            <form action="" method="POST" style="display:inline-block;">
                                <input type="hidden" name="update_status" value="<?php echo $annonce->id; ?>">
                                <select name="status" class="form-control form-control-sm">
                                    <option value="pending" <?php selected($annonce->status, 'pending'); ?>>En attente</option>
                                    <option value="approved" <?php selected($annonce->status, 'approved'); ?>>Approuvé</option>
                                    <option value="rejected" <?php selected($annonce->status, 'rejected'); ?>>Rejeté</option>
                                    <option value="expired" <?php selected($annonce->status, 'expired'); ?>>Expiré</option>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Mettre à jour</button>
                            </form>
                        </td>
                    </tr>

                    <!-- Modal pour afficher les détails de l'annonce -->
                    <div class="modal fade" id="annonceModal<?php echo $annonce->id; ?>" tabindex="-1" role="dialog" aria-labelledby="annonceModalLabel<?php echo $annonce->id; ?>" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="annonceModalLabel<?php echo $annonce->id; ?>"><?php echo esc_html($annonce->title); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <?php if ($annonce->image_url): ?>
                                        <img src="<?php echo esc_url($annonce->image_url); ?>" class="img-fluid mb-3" alt="Image de l'annonce">
                                    <?php endif; ?>
                                    <p><strong>Type:</strong> <?php echo ucfirst((string) $annonce->type); ?></p>
                                    <p><strong>Contenu:</strong><br><?php echo wp_kses_post($annonce->content); ?></p>
                                    <p><strong>Email de contact:</strong> <?php echo esc_html($annonce->contact_email); ?></p>
                                    <p><strong>Téléphone de contact:</strong> <?php echo esc_html($annonce->contact_phone); ?></p>
                                    <?php if ($annonce->type == 'benevole'): ?>
                                        <p><strong>Bénévoles recherchés:</strong> <?php echo esc_html($annonce->t_bene_needed_volunteers); ?></p>
                                        <p><strong>Compétences:</strong> <?php echo esc_html($annonce->t_bene_skills); ?></p>
                                    <?php elseif ($annonce->type == 'evenement'): ?>
                                        <p><strong>Date de l'événement:</strong> <?php echo date('d-m-Y H:i', strtotime($annonce->t_event_date)); ?></p>
                                        <p><strong>Lieu:</strong> <?php echo esc_html($annonce->t_event_localisation); ?></p>
                                    <?php elseif ($annonce->type == 'promotion'): ?>
                                        <p><strong>Prix:</strong> €<?php echo esc_html($annonce->t_promo_price); ?></p>
                                        <p><strong>Type de promotion:</strong> <?php echo esc_html($annonce->t_promo_type); ?></p>
                                        <p><strong>Durée de la promotion:</strong> <?php echo esc_html($annonce->t_promo_duration); ?> jours</p>
                                    <?php endif; ?>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">Aucune annonce trouvée.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php

get_footer();
?>

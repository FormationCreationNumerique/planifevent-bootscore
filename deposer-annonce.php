<?php
/**
 * Template Name: Déposer une annonce bénévole/événement/promotion
 */
if (!is_user_logged_in()) {
    // Chemin vers le fichier d'inscription (à adapter selon votre structure)
    $create_user_path = locate_template('create_user.php');
    if ($create_user_path) {
        include($create_user_path);
    } else {
        // Fallback si le fichier n'existe pas
        wp_redirect(wp_login_url(get_permalink()));
    }
    exit;
}

// Déterminer si nous sommes dans l'admin
$is_admin = is_admin();
if (!$is_admin) {
    get_header();
}

// Récupérer l'ID de l'utilisateur connecté
$user_id = get_current_user_id();




// Traitement du formulaire de création
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_annonce'])) {
    global $wpdb;
    $url = "";

    // Vérification du nonce
    if (!isset($_POST['security_nonce']) || !wp_verify_nonce($_POST['security_nonce'], 'planif_event_security')) {
        wp_die('Action non autorisée.');
    }

    // Nettoyage des données
    $title = sanitize_text_field($_POST['title']);
    $content = wp_kses_post($_POST['annonce_content']);
    $type = isset($_POST['annonce_type']) ? sanitize_text_field($_POST['annonce_type']) : 'benevole';

    // Upload de l'image
    if (!empty($_FILES['annonce_image'])) {
        $url = add_image_annonce('annonce_image');
    }

    // Données communes
    $data = [
        'user_id' => get_current_user_id(),
        'title' => $title,
        'content' => $content,
        'type' => $type,
        'image_url' => $url,
        'contact_email' => sanitize_email($_POST['contact_email']),
        'contact_phone' => sanitize_text_field($_POST['contact_phone']),
        'status' => 'pending',
        'created_at' => current_time('mysql')
    ];

    // Données spécifiques selon le type
    switch ($type) {
        case 'benevole':
            $data['t_bene_needed_volunteers'] = intval($_POST['needed_volunteers']);
            $data['t_bene_skills'] = isset($_POST['skills']) ? json_encode(array_map('sanitize_text_field', $_POST['skills'])) : '[]';
            break;
        case 'evenement':
            $data['t_event_date'] = date('Y-m-d H:i:s', strtotime($_POST['date_event']));
            $data['t_event_localisation'] = sanitize_text_field($_POST['location']);
            break;
        case 'promotion':
            $data['t_promo_price'] = number_format((float)$_POST['price'], 2, '.', '');
            $data['t_promo_type'] = sanitize_text_field($_POST['promotion_type']);
            $data['t_promo_duration'] = intval($_POST['promotion_duration']);
            break;
    }

    // Insertion en base
    $wpdb->insert('pe_annonces', $data);
    if ($wpdb->insert_id) {
        $success_message = '<div class="alert alert-success">Votre annonce a été soumise avec succès ! Elle sera publiée après validation.</div>';
        
        notify_moderators_new_annonce($wpdb->insert_id);
    } else {
        $error_message = '<div class="alert alert-danger">Erreur lors de la soumission. Veuillez réessayer.</div>';
    }
}








// Récupérer les annonces de l'utilisateur
global $wpdb;
$annonces = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM pe_annonces WHERE user_id = %d ORDER BY created_at DESC",
        $user_id
    )
);

// Traitement de la suppression d'annonce
if (isset($_POST['delete_annonce']) && isset($_POST['annonce_id'])) {
    check_admin_referer('delete_annonce_action');

    $annonce_id = intval($_POST['annonce_id']);

    // Vérifier que l'annonce appartient bien à l'utilisateur
    $annonce = $wpdb->get_row($wpdb->prepare(
        "SELECT id FROM pe_annonces WHERE id = %d AND user_id = %d",
        $annonce_id,
        $user_id
    ));

    if ($annonce) {
        // Supprimer l'annonce
        $wpdb->delete(
            'pe_annonces',
            ['id' => $annonce_id],
            ['%d']
        );

        // Supprimer l'image associée si elle existe
        if (!empty($annonce->image_url)) {
            $upload_dir = wp_upload_dir();
            $image_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $annonce->image_url);

            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }

        // Redirection avec message de succès
        // wp_redirect(add_query_arg('deleted', '1', get_permalink()));
        // exit;
    }
    // mise à jour de la lsite des annonces
    $annonces = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM pe_annonces WHERE user_id = %d ORDER BY created_at DESC",
            $user_id
        )
    );
    if (!$wpdb->last_error) {
        $success_message = '<div class="alert alert-success">Votre annonce a été supprimée avec succès.</div>';
    } else {
        $error_message = '<div class="alert alert-danger">Erreur lors de la soumission. Veuillez réessayer.</div>';
    }
}

// Configuration TinyMCE
wp_enqueue_script('tinymce-js', 'https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js', [], null, true);
wp_add_inline_script('tinymce-js', '
    document.addEventListener("DOMContentLoaded", function() {
        initDescEditor("annonce_content");
    });
');










/**
 * Envoie un email aux modérateurs et administrateurs pour notifier une nouvelle annonce
 *
 * @param int $annonce_id ID de l'annonce nouvellement créée
 * @return bool True si l'envoi a réussi, False sinon
 */
/**
 * Envoie un email aux modérateurs et administrateurs pour notifier une nouvelle annonce
 */
function notify_moderators_new_annonce($annonce_id) {
    // Vérifier que WordPress est bien chargé
    if (!function_exists('get_users') || !function_exists('wp_mail')) {
        return false;
    }

    global $wpdb;

    try {
        // Récupérer les détails de l'annonce avec vérification
        if (!isset($wpdb) || !$annonce_id) {
            return false;
        }

        $annonce = $wpdb->get_row($wpdb->prepare(
            "SELECT a.*, u.display_name as creator_name, u.user_email as creator_email
             FROM pe_annonces a
             LEFT JOIN {$wpdb->prefix}users u ON a.user_id = u.ID
             WHERE a.id = %d",
            intval($annonce_id)
        ));

        if (!$annonce) {
            return false;
        }

        // Récupérer les modérateurs avec vérification
        $moderators = get_users([
            'role__in' => ['administrator', 'moderateur'],
            'fields' => ['user_email']
        ]);

        if (empty($moderators) || !is_array($moderators)) {
            return false;
        }

        // Préparer les données spécifiques selon le type
        $type_labels = [
            'benevole' => 'Recherche de bénévoles',
            'evenement' => 'Événement',
            'promotion' => 'Promotion'
        ];

        $annonce_type = isset($annonce->type) ? $annonce->type : 'benevole';
        $type_label = isset($type_labels[$annonce_type]) ? $type_labels[$annonce_type] : $annonce_type;

        $specific_details = '';
        switch ($annonce_type) {
            case 'benevole':
                $skills = maybe_unserialize($annonce->t_bene_skills);
                $skills = is_array($skills) ? implode(', ', array_map('esc_html', $skills)) : '';
                $specific_details = '
                    <tr>
                        <td><strong>Nombre de bénévoles:</strong></td>
                        <td>' . esc_html($annonce->t_bene_needed_volunteers ?? '') . '</td>
                    </tr>
                    <tr>
                        <td><strong>Compétences:</strong></td>
                        <td>' . esc_html($skills) . '</td>
                    </tr>';
                break;

            case 'evenement':
                $specific_details = '
                    <tr>
                        <td><strong>Date:</strong></td>
                        <td>' . (isset($annonce->t_event_date) ? date_i18n('d/m/Y H:i', strtotime($annonce->t_event_date)) : '') . '</td>
                    </tr>
                    <tr>
                        <td><strong>Lieu:</strong></td>
                        <td>' . esc_html($annonce->t_event_localisation ?? '') . '</td>
                    </tr>';
                break;

            case 'promotion':
                $specific_details = '
                    <tr>
                        <td><strong>Prix:</strong></td>
                        <td>' . esc_html($annonce->t_promo_price ?? '') . ' €</td>
                    </tr>
                    <tr>
                        <td><strong>Type:</strong></td>
                        <td>' . esc_html($annonce->t_promo_type ?? '') . '</td>
                    </tr>
                    <tr>
                        <td><strong>Durée:</strong></td>
                        <td>' . esc_html($annonce->t_promo_duration ?? '') . ' jours</td>
                    </tr>';
                break;
        }

        // Préparer l'email
        $subject = "[PlanifEvent] Nouvelle annonce à modérer: " . esc_html($annonce->title ?? '');

        $logo_url = get_stylesheet_directory_uri() . '/assets/images/logo.png';
        if (!file_exists(get_stylesheet_directory() . '/assets/images/logo.png')) {
            $logo_url = 'https://planifevent.fr/wp-content/uploads/logo.png'; // URL de fallback
        }

        $message = '
        <html>
        <body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
            <table width="80%" cellpadding="0" cellspacing="0" border="0" style="max-width: 100%; margin: 0 auto; background-color: #f9f9f9; padding: 20px;">
                <tr>
                    <td style="text-align: center; padding: 10px 0; border-bottom: 1px solid #eee;">
                        <img src="' . esc_url($logo_url) . '" alt="PlanifEvent Logo" style="max-width: 200px; height: auto;">
                    </td>
                    <td style="padding: 20px;">
                        <h2 style="color: #FFB412; margin-bottom: 20px;">Nouvelle annonce à modérer</h2>

                        <p style="margin-bottom: 20px;">Bonjour,</p>

                        <p style="margin-bottom: 20px;">Une nouvelle annonce a été soumise et nécessite votre validation.</p>
                    </td>
                </tr>
                <tr>
                    <td colspan=2 style="padding: 20px;">
                        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #ddd;">
                            <tr style="background-color: #f2f2f2;">
                                <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Informations</th>
                                <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Détails</th>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Titre:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($annonce->title ?? '') . '</td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Type:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($type_label) . '</td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Créé par:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($annonce->creator_name ?? '') . ' (' . esc_html($annonce->creator_email ?? '') . ')</td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Date:</strong></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . date_i18n('d/m/Y H:i', strtotime($annonce->created_at)) . '</td>
                            </tr>
                            ' . $specific_details . '
                        </table>

                        <p style="margin-bottom: 20px;">Pour gérer cette annonce, connectez-vous à votre espace modérateur:</p>

                        <p style="text-align: center; margin-bottom: 20px;">
                            <a href="' . esc_url(admin_url('admin.php?page=moderateur-annonce')) . '" style="display: inline-block; padding: 10px 20px; background-color: #FFB412; color: #fff; text-decoration: none; border-radius: 4px;">Accéder à la gestion</a>
                        </p>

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
            "Reply-To: " . ($annonce->creator_email ?? 'noreply@planifevent.fr')
        ];

        // Envoyer l'email à chaque modérateur
        $success = true;
        foreach ($moderators as $moderator) {
            if (!empty($moderator->user_email)) {
                $sent = wp_mail(
                    $moderator->user_email,
                    $subject,
                    $message,
                    $headers
                );

                if (!$sent) {
                    $success = false;
                    error_log("Échec de l'envoi de l'email à " . $moderator->user_email);
                }
            }
        }

        return $success;

    } catch (Exception $e) {
        error_log("Erreur dans notify_moderators_new_annonce: " . $e->getMessage());
        return false;
    }
}


?>

<div class="<?= ($is_admin ? "container-fluid" : "container") ?>">
    <!-- Affichage des messages de succès/erreur -->
    <?php if (isset($success_message)) echo $success_message; ?>
    <?php if (isset($error_message)) echo $error_message; ?>



    <!-- cré ation des modal pour afficher les annonces de l'utilisateur -->
     <!-- Modal pour afficher les détails -->
    <?php foreach ($annonces as $annonce): ?>
        <div class="modal fade" id="viewModal<?php echo esc_attr($annonce->id); ?>" tabindex="-1" aria-labelledby="viewModalLabel<?php echo esc_attr($annonce->id); ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="viewModalLabel<?php echo esc_attr($annonce->id); ?>">
                            <?php echo esc_html($annonce->title); ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <?php if (!empty($annonce->image_url)): ?>
                                    <img src="<?php echo esc_url($annonce->image_url); ?>" class="img-fluid mb-3" alt="<?php echo esc_attr($annonce->title); ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <h6>Informations générales</h6>
                                    <p><strong>Type:</strong> <?php echo esc_html(ucfirst((string) $annonce->type)); ?></p>
                                    <p><strong>Statut:</strong>
                                        <span class="badge
                                            <?php
                                                switch ($annonce->status) {
                                                    case 'pending': echo 'bg-warning'; break;
                                                    case 'approved': echo 'bg-success'; break;
                                                    case 'rejected': echo 'bg-danger'; break;
                                                    case 'expired': echo 'bg-secondary'; break;
                                                }
                                            ?>">
                                            <?php echo esc_html(ucfirst((string) $annonce->status)); ?>
                                        </span>
                                    </p>
                                    <p><strong>Date de création:</strong> <?php echo esc_html(date('d/m/Y H:i', strtotime($annonce->created_at))); ?></p>
                                    <?php if ($annonce->updated_at && $annonce->updated_at != '0000-00-00 00:00:00'): ?>
                                        <p><strong>Dernière mise à jour:</strong> <?php echo esc_html(date('d/m/Y H:i', strtotime($annonce->updated_at))); ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <h6>Contact</h6>
                                    <p><strong>Email:</strong> <?php echo esc_html($annonce->contact_email); ?></p>
                                    <?php if (!empty($annonce->contact_phone)): ?>
                                        <p><strong>Téléphone:</strong> <?php echo esc_html($annonce->contact_phone); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="annonce-content">
                                    <h6>Description</h6>
                                    <?php echo wpautop(wp_kses_post($annonce->content)); ?>
                                </div>

                                <?php if ($annonce->type == 'benevole'): ?>
                                    <div class="mt-3">
                                        <h6>Détails pour les bénévoles</h6>
                                        <p><strong>Nombre de bénévoles recherchés:</strong> <?php echo esc_html($annonce->t_bene_needed_volunteers); ?></p>
                                        <?php if (!empty($annonce->t_bene_skills)): ?>
                                            <p><strong>Compétences requises:</strong>
                                                <?php
                                                $skills = json_decode($annonce->t_bene_skills);
                                                if (is_array($skills)) {
                                                    echo esc_html(implode(', ', $skills));
                                                } else {
                                                    echo esc_html($annonce->t_bene_skills);
                                                }
                                                ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($annonce->type == 'evenement'): ?>
                                    <div class="mt-3">
                                        <h6>Détails de l'événement</h6>
                                        <p><strong>Date:</strong> <?php echo esc_html(date('d/m/Y H:i', strtotime($annonce->t_event_date))); ?></p>
                                        <p><strong>Lieu:</strong> <?php echo esc_html($annonce->t_event_localisation); ?></p>
                                    </div>
                                <?php elseif ($annonce->type == 'promotion'): ?>
                                    <div class="mt-3">
                                        <h6>Détails de la promotion</h6>
                                        <p><strong>Prix:</strong> <?php echo esc_html($annonce->t_promo_price); ?> €</p>
                                        <p><strong>Type:</strong> <?php echo esc_html($annonce->t_promo_type); ?></p>
                                        <p><strong>Durée:</strong> <?php echo esc_html($annonce->t_promo_duration); ?> jours</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Affichage des annonces de l'utilisateur -->
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card col-md-12 shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h2 class="mb-0">Mes Annonces</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($annonces)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Titre</th>
                                        <th scope="col">Type</th>
                                        <th scope="col">Date de création</th>
                                        <th scope="col">Statut</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($annonces as $annonce): ?>
                                        <tr>
                                            <td><?php echo esc_html($annonce->id); ?></td>
                                            <td><?php echo esc_html($annonce->title); ?></td>
                                            <td><?php echo esc_html(ucfirst((string) $annonce->type)); ?></td>
                                            <td><?php echo esc_html(date('d/m/Y H:i', strtotime($annonce->created_at))); ?></td>
                                            <td>
                                                <?php
                                                switch ($annonce->status) {
                                                    case 'pending':
                                                        echo '<span class="badge bg-warning">En attente</span>';
                                                        break;
                                                    case 'approved':
                                                        echo '<span class="badge bg-success">Approuvée</span>';
                                                        break;
                                                    case 'rejected':
                                                        echo '<span class="badge bg-danger">Rejetée</span>';
                                                        break;
                                                    case 'expired':
                                                        echo '<span class="badge bg-secondary">Expirée</span>';
                                                        break;
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <!-- Bouton pour voir les détails -->
                                                <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo esc_attr($annonce->id); ?>">
                                                    <i class="fas fa-eye"></i> Voir
                                                </button>

                                                <!-- Bouton pour modifier -->
                                                <!-- <a href="<?php //echo add_query_arg(['action' => 'edit', 'annonce_id' => $annonce->id], get_permalink()); ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-edit"></i> Modifier
                                                </a> -->

                                                <!-- Formulaire de suppression -->
                                                <form method="post" style="display: inline-block;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette annonce ?');">
                                                    <?php wp_nonce_field('delete_annonce_action'); ?>
                                                    <input type="hidden" name="annonce_id" value="<?php echo esc_attr($annonce->id); ?>">
                                                    <button type="submit" name="delete_annonce" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Supprimer
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center">Aucune annonce n'a été déposée pour le moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulaire de soumission de nouvelle annonce -->
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card col-md-12 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h2 class="mb-0">Déposer une annonce</h2>
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <?php wp_nonce_field('planif_event_security', 'security_nonce'); ?>
                        <div class="row">
                            <div class="col-md-6">
                                <!-- Titre -->
                                <div class="mb-3 mb-3">
                                    <label for="title" class="form-label">Titre de l'annonce*</label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                    <div class="invalid-feedback">Le titre est obligatoire.</div>
                                </div>

                                <!-- Image (obligatoire) -->
                                <div class="mb-3 mb-3">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <label class="form-label">Image de l'annonce</label>
                                            <input type="file" name="annonce_image" id="annonce_image" accept=".jpg,.jpeg,.png" onchange="loadFile(event, 'output')">
                                            <div class="hidden alert alert-warning" id="alertImage" role="alert"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-center">
                                            (5 Mo max, JPEG, JPG, PNG)
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-center">
                                            <img id="output" width="200" src="" class="hidden" />
                                        </div>
                                    </div>
                                </div>

                                <!-- Contenu avec TinyMCE -->
                                <div class="mb-3 mb-3">
                                    <label for="annonce_content" class="form-label">Description détaillée*</label>
                                    <textarea class="form-control rich-editor" id="annonce_content" name="annonce_content" rows="6" required></textarea>
                                    <div class="invalid-feedback">La description est obligatoire.</div>
                                </div>
                            </div><!-- col 1e du form -->

                            <div class="col-md-6">
                                <!-- Type d'annonce (avec valeur par défaut) -->
                                <div class="mb-3 mb-4">
                                    <label class="form-label">Type d'annonce*</label>
                                    <br>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="annonce_type" id="type_benevole" value="benevole" required checked>
                                        <label class="form-check-label" for="type_benevole">Recherche de bénévoles</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="annonce_type" id="type_evenement" value="evenement" required>
                                        <label class="form-check-label" for="type_evenement">Événement</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="annonce_type" id="type_promotion" value="promotion" required>
                                        <label class="form-check-label" for="type_promotion">Promotion</label>
                                    </div>
                                    <div class="invalid-feedback">Veuillez sélectionner un type d'annonce.</div>
                                </div>

                                <!-- Champs spécifiques selon le type -->
                                <div id="benevole_fields" class="form-section">
                                    <h4>Détails pour la recherche de bénévoles</h4>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="needed_volunteers" class="form-label">Nombre de bénévoles recherchés*</label>
                                            <input type="number" class="form-control" id="needed_volunteers" name="needed_volunteers" min="1">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Compétences souhaitées</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="skills[]" id="skill_org" value="organisation">
                                                <label class="form-check-label" for="skill_org">Organisation</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="skills[]" id="skill_com" value="communication">
                                                <label class="form-check-label" for="skill_com">Communication</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="skills[]" id="skill_tech" value="technique">
                                                <label class="form-check-label" for="skill_tech">Compétences techniques</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="skills[]" id="skill_phys" value="physique">
                                                <label class="form-check-label" for="skill_phys">Aide physique</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="evenement_fields" class="form-section" style="display: none;">
                                    <h4>Détails pour l'événement</h4>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="date_event" class="form-label">Date de l'événement*</label>
                                            <input type="datetime-local" class="form-control" id="date_event" name="date_event">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="location" class="form-label">Lieu*</label>
                                            <input type="text" class="form-control" id="location" name="location">
                                        </div>
                                    </div>
                                </div>

                                <div id="promotion_fields" class="form-section" style="display: none;">
                                    <h4>Détails pour la promotion</h4>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="price" class="form-label">Prix (€)*</label>
                                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="promotion_type" class="form-label">Type de promotion*</label>
                                            <select class="form-select" id="promotion_type" name="promotion_type">
                                                <option value="">Sélectionnez un type</option>
                                                <option value="mise_en_avant">Mise en avant</option>
                                                <option value="banniere">Bannière</option>
                                                <option value="newsletter">Newsletter</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="promotion_duration" class="form-label">Durée (jours)*</label>
                                            <input type="number" class="form-control" id="promotion_duration" name="promotion_duration" min="1">
                                        </div>
                                    </div>
                                </div>

                                <!-- Coordonnées -->
                                <div class="form-section">
                                    <h4>Coordonnées</h4>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="contact_email" class="form-label">Email de contact*</label>
                                            <input type="email" class="form-control" id="contact_email" name="contact_email"
                                                   value="<?php echo esc_attr(wp_get_current_user()->user_email); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="contact_phone" class="form-label">Téléphone</label>
                                            <input type="tel" class="form-control" id="contact_phone" name="contact_phone">
                                        </div>
                                    </div>
                                </div>
                            </div><!-- col 2e du form -->
                        </div><!-- row 1er du form -->

                        <div class="row justify-content-center">
                            <div class="col-md-12">
                                <!-- Bouton de soumission -->
                                <div class="d-grid gap-2 mt-4">
                                    <button type="submit" name="submit_annonce" class="btn btn-primary btn-lg">
                                        Soumettre l'annonce
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>

document.addEventListener('DOMContentLoaded', function() {
    // Sélectionner les éléments du formulaire
    const typeBenevole = document.getElementById('type_benevole');
    const typeEvenement = document.getElementById('type_evenement');
    const typePromotion = document.getElementById('type_promotion');

    // Champs promotionnels
    const priceField = document.getElementById('price');
    const promoTypeField = document.getElementById('promotion_type');
    const promoDurationField = document.getElementById('promotion_duration');

    // Sections des champs
    const benevoleFields = document.getElementById('benevole_fields');
    const evenementFields = document.getElementById('evenement_fields');
    const promotionFields = document.getElementById('promotion_fields');

    // Fonction pour activer ou désactiver les champs en fonction du type sélectionné
    function toggleFields() {
        if (typeBenevole.checked) {
            benevoleFields.style.display = 'block';
            evenementFields.style.display = 'none';
            promotionFields.style.display = 'none';
            priceField.removeAttribute('required');
            promoTypeField.removeAttribute('required');
            promoDurationField.removeAttribute('required');
        } else if (typeEvenement.checked) {
            benevoleFields.style.display = 'none';
            evenementFields.style.display = 'block';
            promotionFields.style.display = 'none';
            priceField.removeAttribute('required');
            promoTypeField.removeAttribute('required');
            promoDurationField.removeAttribute('required');
        } else if (typePromotion.checked) {
            benevoleFields.style.display = 'none';
            evenementFields.style.display = 'none';
            promotionFields.style.display = 'block';
            priceField.setAttribute('required', 'required');
            promoTypeField.setAttribute('required', 'required');
            promoDurationField.setAttribute('required', 'required');
        }
    }

    // Ajouter des écouteurs d'événements
    typeBenevole.addEventListener('change', toggleFields);
    typeEvenement.addEventListener('change', toggleFields);
    typePromotion.addEventListener('change', toggleFields);

    // Initialiser la page avec les champs correctement affichés
    toggleFields();

    // Validation du formulaire
    /*(function() {
        'use strict';
        const forms = document.querySelectorAll('.needs-validation');
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();*/
});
</script>

<?php if (!$is_admin) get_footer(); ?>

<?php
/*
    Template Name: Create_user
*/
// Sécurité
if (!defined('ABSPATH')) exit;

// Initialisation des variables
global $wpdb;
global $current_user;
$firstname = $lastname = $login = $password = $email = $userid = null;
$formatAnswer = true;
$upload_dir = wp_upload_dir();
$avatar_default = $upload_dir["baseurl"] . "/avatar/user_icon.png";

// Messages
$messageModalIscriptionEmptyContact = '<h4>Il manque des informations ou elles sont mal renseignées.</h4>'
    . '<br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>.'
    . '<br>Veuillez vérifier que vous avez mis au moins un moyen de contact :'
    . '<br>- pour le(s) numéro(s) de téléphone, il faut 10 chiffres'
    . '<br>- pour votre email soit bien saisie, pas déjà renseigné et non à usage unique'
    . '<br>Veuillez saisir au moins, un créneau sur le calendrier.'
    . '<br> Merci.';
$messageModalIscriptionError = '<span class="badge text-bg-dark"><h4> Erreur </h4></span><br>Le site web a rencontré une erreur.<br>Veuillez réessayer.';
$messageModalEmailAlreadyExist = '<span class="badge text-bg-dark"><h4> Vous êtes déjà inscrit. </h4></span><br>'
                                    .'<br>Veuillez vous connecter pour modifier votre inscription.'
                                    .'<br>Un email vous a été envoyé.';
$messageModalIscription = null;

// =========================
//   TRAITEMENT FORMULAIRE
// =========================
if (!empty($_POST)) {
    // if (!session_id()) session_start();
    // les varaible session sont reset par OVH entre 2 requete HTTP
    $user_key = 'captcha_' . md5($_SERVER['REMOTE_ADDR']);
    $captcha_result = get_transient($user_key);

    try {
        // Vérif du captcha simple
        if (empty($_POST['captcha']) || $captcha_result === false) {
            $messageModalIscription = "<div class='alert alert-danger'>Erreur : le champ anti-robot est requis.</div>";
        } elseif (intval($_POST['captcha']) !== intval($captcha_result)) {
            $messageModalIscription = "<div class='alert alert-danger'>Erreur : mauvaise réponse au test anti-robot.</div>";
        } else {
            delete_transient($user_key);
            // captcha validé → suite du traitement

            $wpdb->query("START TRANSACTION;");

            // Récupération des valeurs
            $firstname = isset($_POST['firstname']) ? esc_sql($_POST['firstname']) : '';
            $firstname = strtolower(ft_str_suppr_car_spec($firstname, ''));
            $lastname = isset($_POST['lastname']) ? esc_sql($_POST['lastname']) : '';
            $lastname = strtolower(ft_str_suppr_car_spec($lastname, ''));
            $password = isset($_POST['password']) ? esc_sql($_POST['password']) : '';
            $email = isset($_POST['email']) ? strtolower(ft_str_suppr_acc_car_spec_email(esc_sql($_POST['email']), '')) : '';
            $login = ft_create_login_by_contact($email, null, null);
            $userid = null;

            if (!empty($firstname) && !empty($lastname) && !empty($login)
                && ft_check_moyen_contact(null, null, $email)
                && isset($_POST['password']) && !empty($_POST['password'])
            ) {

                if (email_exists($email) == false || username_exists($login) == false) {
                    $userdata = array(
                        'user_login' => $login,
                        'user_pass' => $password,
                        'first_name' => $firstname,
                        'last_name' => $lastname,
                        'display_name' => ucwords($firstname) . ' ' . strtoupper($lastname),
                        'user_email' => $email,
                        'role' => "benevole"
                    );
                    $userid = wp_insert_user($userdata);
                    
                    if (is_wp_error($userid)) {
                        $messageModalIscription = $userid->get_error_message();
                    } elseif (!is_wp_error($userid) && $userid > 0) {
                        wp_set_password($password, $userid);
                        if (!empty($_FILES['userpic'])) {
                            add_or_update_user_avatar($userid, 'userpic');
                        }
                    } else {
                        $messageModalIscription = $messageModalIscriptionError;
                    }
                }
                else {
                    $messageModalIscription = $messageModalEmailAlreadyExist;
                }
            } 
            else {
                $messageModalIscription = $messageModalIscriptionEmptyContact;
            }
        }
    } catch (Exception $ex) {
        $wpdb->query("ROLLBACK;");
    }

    // Gestion du résultat
    if ($messageModalIscription != null) {
        $wpdb->query("ROLLBACK;");
        echo "<script type='text/javascript'>
                jQuery(document).ready(function($) {
                    returnToUpdateDB(-1);
                    jQuery('#h1ModalIscription').append('$messageModalIscription');
                    jQuery('#modalInscription').modal('toggle');
                    jQuery('.warningData').show();
                });
            </script>";
    } else {
        $wpdb->query("COMMIT;");
        // Envoi mail de confirmation
        $_REQUEST['idb'] = $userid;
        $_REQUEST['a'] = $email;
        $_REQUEST['subject'] = "Création de votre compte validé.";
        $_REQUEST['message'] = "Merci d'avoir créé votre compte.\n\nVous pouvez désormais déposer des annonces, participer à des événements en tant que bénévole et créer des événements.";
        ajax_sendEmail(false);

        // Connexion automatique
        if (!empty($login) && !empty($password)) {
            $creds = array(
                'user_login' => $login,
                'user_password' => $password,
                'remember' => true
            );
            $user = wp_signon($creds, false);
        }

        if (is_wp_error($user)) {
            echo $user->get_error_message();
        } else {
            wp_clear_auth_cookie();
            do_action('wp_login', $user->user_login, $user->ID);
            wp_set_current_user($user->ID);
            wp_set_auth_cookie($user->ID, true);
            wp_safe_redirect(home_url('/wp-admin/'));
            exit;
        }
    }
}

// ============================
//     CORPS DE LA PAGE
// ============================
get_header();
?>

<div class="container bg-light text-dark">

<?php if (!empty($current_user->ID)) : ?>
    <div class="col-6 mt-5 position-absolute alert alert-info">
        Veuillez vous déconnecter
    </div>
<?php else : ?>

    <div class="offset-md-2 sticky-top">
        <div id="alertUpdateRunning" class="col-md-10 mt-5 hidden position-absolute alert alert-primary alert-dismissible">
            <strong><i class="fa fa-refresh fa-spin"></i> Création de votre espace d'inscription...</strong>
        </div>
        <div id="alertUpdateError" class="col-md-10 mt-5 hidden position-absolute alert alert-danger alert-dismissible">
            <strong> Traitement en erreur </strong> - Réessayez ou contactez votre gestionnaire
        </div>
    </div>

    <div class="row ">
        <div class="offset-md-12 container-fluid">
            <div class="hidden warningData alert alert-warning" role="alert">
                <?php echo $messageModalIscription; ?>
            </div>
        </div>
    </div>

    <?php
    // Captcha session
    // if (!session_id()) session_start();
    // $_SESSION['captcha_result'] = $nb1 + $nb2;
    // Génération d'une petite addition aléatoire
    $nb1 = rand(1, 9);
    $nb2 = rand(1, 9);
    $captcha_result = $nb1 + $nb2;
    // on stocke la valeur dans un transient lié à l'IP utilisateur
    $user_key = 'captcha_' . md5($_SERVER['REMOTE_ADDR']);
    set_transient($user_key, $captcha_result, 10 * MINUTE_IN_SECONDS);
    ?>

    <form id="formInscription" action="" method="post" enctype="multipart/form-data">
        <div class="row">
            <div class="col-md-12 wp-bp-content-width">
                <h2 class="subtitle">Identification</h2>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 wp-bp-content-width">
                <label for="userpic" class="col-md-3 col-form-label">Photo/Avatar:</label>
                <input type="file" name="userpic" id="userpic" accept=".jpg,.jpeg,.png" onchange="loadFile(event, 'output')">
                <div class="mb-3 text-center">
                    (50 Mo max, JPEG, JPG, PNG)
                </div>
                <div class="mb-3 text-center">
                    <img id="output" width="200" src="<?php echo $avatar_default; ?>" />
                </div>
            </div>

            <div class="col-md-6 wp-bp-content-width">
                <div class="mb-3 row">
                    <label for="firstname" class="col-sm-3 col-form-label">Prénom</label>
                    <div class="col-sm-9">
                        <input type="text" class="form-control" name="firstname" id="firstname" value="<?php echo esc_attr($firstname); ?>" required>
                        <span class='badge text-bg-warning'>Requis</span>
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="lastname" class="col-sm-3 col-form-label">Nom</label>
                    <div class="col-sm-9">
                        <input type="text" class="form-control" name="lastname" id="lastname" value="<?php echo esc_attr($lastname); ?>" required>
                        <span class='badge text-bg-warning'>Requis</span>
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="password" class="col-sm-3 col-form-label">Mot de passe</label>
                    <div class="col-sm-9">
                        <div class="input-group-prepend">
                            <input type="password" class="form-control" name="password" id="password" required>
                            <button id="btnEyePass" class="btn btn-sm btn-secondary" type="button" onclick="ft_showPass('password', 'eye')">
                                <i class="fas fa-eye-slash" id="eye"></i>
                            </button>
                        </div>
                        <span class='badge text-bg-warning'>Requis</span>
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="email" class="col-sm-3 col-form-label">Adresse Mail</label>
                    <div class="col-sm-9">
                        <input type="email" class="form-control" name="email" id="email" value="<?php echo esc_attr($email); ?>" required>
                        <span class='badge text-bg-warning'>Requis</span>
                    </div>
                </div>

                <!-- CAPTCHA -->
                <div class="mb-3 row">
                    <label for="captcha" class="col-sm-3 col-form-label">Anti-robot</label>
                    <div class="col-sm-9">
                        <div class="input-group">
                            <span class="input-group-text bg-light">Combien font <?php echo $nb1; ?> + <?php echo $nb2; ?> ?</span>
                            <input type="number" class="form-control" name="captcha" id="captcha" required>
                        </div>
                        <div class="form-text text-muted"><span class='badge text-bg-warning me-2'>Requis</span>Veuillez répondre correctement.</div>
                        
                    </div>
                </div>

                <div class="mb-3 row">
                    <div class="col-md-12 text-center">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="cgv" name="cgv" required>
                            <label class="form-check-label" for="cgv">
                                Accepter les 
                                <a href="<?php echo home_url('/conditions-generales-de-vente-et-dutilisation/'); ?>">CGVU</a>
                            </label>
                            <span class="badge text-bg-warning">Requis</span>
                        </div>
                    </div>
                </div>

                <div class="mb-3 text-center">
                    <input type="submit" class="btn btn-info" value="Valider son compte">
                    <div id="loader" class="invisible mt-2"><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
                </div>
            </div>
        </div>
    </form>

<?php endif; ?>
</div>

<script type='text/javascript'>
function waiting() {
    waitingToUpdateDB();
    jQuery('#loader').removeClass('invisible');
}
</script>

<?php get_footer(); ?>

<?php
/**
 * Boutons a droite du menu (vérifier un certificat, connexion / mon compte)
 *
 * [V2] surcharge du fichier de Bootscore (même chemin dans le thème parent)
 */

defined('ABSPATH') || exit;

$pe_certif_url = home_url('/index.php/verification-certificat');
?>

<a class="btn btn-outline-secondary btn-sm ms-1 ms-md-2" href="<?= esc_url($pe_certif_url) ?>"
   title="<?php esc_attr_e('Vérifier un certificat', 'planifevent'); ?>">
    <i class="fa-solid fa-user-check" aria-hidden="true"></i>
    <span class="d-none d-md-inline ms-1"><?php esc_html_e('Vérifier un certificat', 'planifevent'); ?></span>
</a>

<?php if (!is_user_logged_in()) : ?>
    <a class="btn btn-primary btn-sm ms-1 ms-md-2" href="<?= esc_url(wp_login_url(get_permalink() ?: home_url('/'))) ?>">
        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
        <span class="d-none d-md-inline ms-1"><?php esc_html_e('Se connecter', 'planifevent'); ?></span>
    </a>
<?php else : ?>
    <a class="btn btn-primary btn-sm ms-1 ms-md-2" href="<?= esc_url(admin_url()) ?>">
        <i class="fa-regular fa-address-card" aria-hidden="true"></i>
        <span class="d-none d-md-inline ms-1"><?php esc_html_e('Mon espace', 'planifevent'); ?></span>
    </a>
<?php endif; ?>

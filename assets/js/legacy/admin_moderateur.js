

// Gestion du changement de tous les switches
function isblocked(element){
    var $switch = jQuery(element);
    var eventId = $switch.data('event-id');
    var field = $switch.data('field');
    var value = $switch.is('\:checked') ? 1 : 0;

    // Désactivation pendant le traitement
    $switch.prop('disabled', true);

    // Envoi AJAX
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'update_event_field',
            event_id: eventId,
            field: field,
            value: value,
            security_nonce: ajax_object.security
        },
        success: function(response) {
            if (response.success) {
                // Succès - animation visuelle
                $switch.closest('tr').effect("highlight", {color: "#d4edda"}, 1000);
            } else {
                // Échec - retour à l'état précédent
                $switch.prop('checked', !value);
                alert('Erreur: ' + response.data);
            }
        },
        error: function() {
            $switch.prop('checked', !value);
            alert('Erreur de connexion');
        },
        complete: function() {
            $switch.prop('disabled', false);
        }
    });
}
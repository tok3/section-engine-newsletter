<?php

return [
    'offer' => 'Oferta', 'offers' => 'Ofertas', 'deliveries' => 'Entregas', 'overview' => 'Resumen',
    'basics' => 'Fundamentos', 'consent' => 'Lista y consentimiento', 'delivery' => '¿Qué se entrega?', 'post_confirmation' => 'Después de confirmar', 'publishing' => 'Publicar',
    'consent_mode' => 'Modo de consentimiento', 'consent_mode_help' => 'Define si el recurso requiere consentimiento de lista, lo ofrece por separado o se entrega sin lista.',
    'consent_modes' => ['list_required' => 'Boletín a cambio', 'list_optional' => 'Ofrecer boletín opcional', 'no_list' => 'Solo entregar, sin lista'],
    'delivery_type' => 'Tipo de destino', 'delivery_types' => ['private_file' => 'Archivo privado', 'internal_redirect' => 'Destino interno', 'external_redirect' => 'Enlace HTTPS externo'],
    'internal_unprotected' => 'El destino no está protegido por acceso.', 'automatic_page' => 'Página automática de oferta', 'active_help' => 'Desactivar detiene nuevas solicitudes. Los accesos existentes siguen válidos hasta caducar.', 'delete_warning' => 'La oferta se archiva y deja de aceptar solicitudes. Los accesos existentes siguen válidos hasta caducar.', 'exclude_search' => 'Excluir buscadores', 'exclude_search_help' => 'La página es indexable por defecto. Activar establece noindex,nofollow.',
    'page_link' => 'Enlace de oferta', 'leadmagnet_tag' => 'Etiqueta lead magnet', 'no_embeds' => 'Esta oferta no está insertada en ninguna página guardada.', 'new_episode' => 'Nuevo episodio desde esta oferta', 'send_test_mail' => 'Enviar correo de prueba',
    'test_mail_subject' => 'Prueba: :offer', 'test_mail_heading' => 'Entrega de prueba', 'test_mail_text' => 'Esta es la vista previa de «:offer».', 'test_mail_button' => 'Abrir enlace sintético', 'test_mail_synthetic' => 'Este correo no contiene datos reales de contacto.',
    'delivery_intro' => 'Tu oferta solicitada «:offer» está lista.', 'access_expired_title' => 'Acceso caducado', 'access_expired' => 'Este enlace de acceso ha caducado.', 'request_again' => 'Solicitar esta oferta de nuevo',
    'invalid_form' => 'Este formulario ya no es válido. Recarga la página.', 'request_success_title' => 'Revisa tu bandeja de entrada', 'request_success' => 'Si hace falta otro paso, lo hemos enviado por correo.',
    'confirmation_intro' => 'Confirma tu correo para recibir «:offer».', 'confirm_claim_title' => 'Confirma tu solicitud', 'confirm_claim_button' => 'Confirmar y abrir oferta',
    'claim_confirmed_title' => 'Tu oferta está lista', 'claim_confirmed' => 'Tu solicitud ha sido confirmada.', 'claim_already_confirmed_title' => 'Ya confirmada', 'claim_already_confirmed' => 'Esta solicitud ya ha sido confirmada.',
    'claim_expired_title' => 'Confirmación caducada', 'claim_expired' => 'Este enlace de confirmación ha caducado.', 'claim_invalid_title' => 'Confirmación no válida', 'claim_invalid' => 'Este enlace de confirmación no es válido.',
    'preview' => 'Vista previa de la oferta: :offer', 'required_consent_label' => 'Acepto y solicito esta oferta.', 'optional_consent_label' => 'Suscribirme también a esta lista.',
    'copy' => ['heading' => 'Título', 'intro' => 'Introducción', 'cta' => 'Botón del formulario', 'consent_text' => 'Texto de consentimiento', 'confirmation_subject' => 'Asunto de confirmación', 'confirmation_intro' => 'Texto de confirmación', 'result_text' => 'Texto de resultado', 'delivery_subject' => 'Asunto de entrega', 'delivery_intro' => 'Texto de entrega', 'button_text' => 'Botón del recurso'],
    'defaults' => ['heading' => 'Solicitar oferta', 'intro' => 'Introduce tu correo electrónico para recibir esta oferta.', 'cta' => 'Solicitar oferta', 'confirmation_subject' => 'Confirma tu solicitud', 'delivery_subject' => 'Tu oferta solicitada', 'button_text' => 'Abrir oferta'],
    'validation' => ['private_disk' => 'Los archivos privados deben usar el disco no público configurado.', 'private_path' => 'Indica una ruta relativa segura.', 'internal_url' => 'El destino interno debe ser relativo o usar el host APP_URL.', 'external_url' => 'Los destinos externos deben ser URL HTTPS válidas.'],
];

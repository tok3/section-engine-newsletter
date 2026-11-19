<?php

return [
    'list_export' => 'Exportar lista como CSV',
    'title' => 'Conciliar bajas',
    'mode' => 'Modo de conciliación',
    'modes' => [
        'unsubscribe_supplied' => 'Dar de baja estas direcciones',
        'keep_supplied' => 'Conservar solo estas y dar de baja las demás',
    ],
    'pasted_addresses' => 'Pegar direcciones de correo',
    'source_choice_help' => 'Pega direcciones o sube un único archivo CSV.',
    'csv_file' => 'Archivo CSV',
    'email_column' => 'Columna de correo',
    'cutoff' => 'Fecha límite',
    'cutoff_help' => 'Solo se pueden dar de baja suscripciones confirmadas hasta este momento inclusive.',
    'source_note' => 'Origen y nota',
    'confirmation' => 'He revisado la vista previa y confirmo estas bajas.',
    'confirmation_required' => 'Confirma la vista previa actual antes de ejecutar las bajas.',
    'high_impact_confirmation' => 'Entiendo que se dará de baja a más de la mitad de las suscripciones confirmadas.',
    'high_impact_warning' => 'Impacto alto: se dará de baja a :affected de :confirmed suscripciones confirmadas. Revisa cuidadosamente los datos y confirma este impacto por separado.',
    'impact_warning' => 'La conciliación cambia suscripciones confirmadas. Revisa siempre la vista previa. Los contactos nunca se eliminan.',
    'preview_action' => 'Calcular vista previa',
    'preview_heading' => 'Vista previa',
    'execute_action' => 'Ejecutar las bajas ahora',
    'result' => 'Se dieron de baja :count suscripciones; se ignoraron :unknown direcciones desconocidas.',
    'errors' => [
        'keep_requires_address' => 'El modo «Conservar solo estas» requiere al menos una dirección de correo válida.',
        'high_impact_confirmation' => 'Confirma la advertencia de alto impacto antes de ejecutar las bajas.',
    ],
    'counts' => [
        'inputRows' => 'Filas de entrada', 'validAddresses' => 'Direcciones válidas', 'duplicateRows' => 'Filas duplicadas',
        'invalidRows' => 'Filas no válidas', 'blankRows' => 'Filas vacías', 'knownAddresses' => 'Direcciones conocidas',
        'unknownAddresses' => 'Direcciones desconocidas', 'willUnsubscribe' => 'Se darán de baja',
        'alreadyUnsubscribed' => 'Ya dadas de baja', 'notConfirmed' => 'No confirmadas',
        'protectedAfterCutoff' => 'Protegidas tras la fecha límite',
    ],
];

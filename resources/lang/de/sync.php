<?php

return [
    'list_export' => 'Liste als CSV exportieren',
    'title' => 'Abmeldungen abgleichen',
    'mode' => 'Abgleichmodus',
    'modes' => [
        'unsubscribe_supplied' => 'Diese Adressen abmelden',
        'keep_supplied' => 'Nur diese behalten, alle anderen abmelden',
    ],
    'pasted_addresses' => 'E-Mail-Adressen einfügen',
    'source_choice_help' => 'Entweder Adressen einfügen oder eine CSV-Datei hochladen.',
    'csv_file' => 'CSV-Datei',
    'email_column' => 'E-Mail-Spalte',
    'cutoff' => 'Stichtag',
    'cutoff_help' => 'Nur bis einschließlich dieses Zeitpunkts bestätigte Abonnements können abgemeldet werden.',
    'source_note' => 'Quelle und Notiz',
    'confirmation' => 'Ich habe die Vorschau geprüft und bestätige diese Abmeldungen.',
    'confirmation_required' => 'Bestätige die aktuelle Vorschau, bevor du die Abmeldungen ausführst.',
    'impact_warning' => 'Der Abgleich ändert bestätigte Abonnements. Prüfe immer zuerst die Vorschau. Kontakte werden nie gelöscht.',
    'preview_action' => 'Vorschau berechnen',
    'preview_heading' => 'Vorschau',
    'execute_action' => 'Abmeldungen jetzt ausführen',
    'result' => ':count Abonnements wurden abgemeldet; :unknown unbekannte Adressen wurden ignoriert.',
    'counts' => [
        'inputRows' => 'Eingabezeilen', 'validAddresses' => 'Gültige Adressen', 'duplicateRows' => 'Doppelte Zeilen',
        'invalidRows' => 'Ungültige Zeilen', 'blankRows' => 'Leere Zeilen', 'knownAddresses' => 'Bekannte Adressen',
        'unknownAddresses' => 'Unbekannte Adressen', 'willUnsubscribe' => 'Werden abgemeldet',
        'alreadyUnsubscribed' => 'Bereits abgemeldet', 'notConfirmed' => 'Nicht bestätigt',
        'protectedAfterCutoff' => 'Nach dem Stichtag geschützt',
    ],
];

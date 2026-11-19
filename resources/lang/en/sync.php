<?php

return [
    'list_export' => 'Export list CSV',
    'title' => 'Reconcile unsubscribes',
    'mode' => 'Reconciliation mode',
    'modes' => [
        'unsubscribe_supplied' => 'Unsubscribe these addresses',
        'keep_supplied' => 'Keep only these and unsubscribe all others',
    ],
    'pasted_addresses' => 'Paste email addresses',
    'source_choice_help' => 'Either paste addresses or upload one CSV file.',
    'csv_file' => 'CSV file',
    'email_column' => 'Email column',
    'cutoff' => 'Cut-off',
    'cutoff_help' => 'Only subscriptions confirmed at or before this time can be unsubscribed.',
    'source_note' => 'Source and note',
    'confirmation' => 'I reviewed the preview and confirm these unsubscribes.',
    'confirmation_required' => 'Confirm the current preview before executing the unsubscribes.',
    'high_impact_confirmation' => 'I understand that more than half of the confirmed subscriptions will be unsubscribed.',
    'high_impact_warning' => 'High impact: this will unsubscribe :affected of :confirmed confirmed subscriptions. Review the input carefully and confirm this impact separately.',
    'impact_warning' => 'Reconciliation changes confirmed subscriptions. Always review the preview first. Contacts are never deleted.',
    'preview_action' => 'Calculate preview',
    'preview_heading' => 'Preview',
    'execute_action' => 'Execute unsubscribes now',
    'result' => ':count subscriptions were unsubscribed; :unknown unknown addresses were ignored.',
    'errors' => [
        'keep_requires_address' => 'Keep-supplied mode requires at least one valid email address.',
        'high_impact_confirmation' => 'Confirm the high-impact warning before executing the unsubscribes.',
    ],
    'counts' => [
        'inputRows' => 'Input rows', 'validAddresses' => 'Valid addresses', 'duplicateRows' => 'Duplicate rows',
        'invalidRows' => 'Invalid rows', 'blankRows' => 'Blank rows', 'knownAddresses' => 'Known addresses',
        'unknownAddresses' => 'Unknown addresses', 'willUnsubscribe' => 'Will unsubscribe',
        'alreadyUnsubscribed' => 'Already unsubscribed', 'notConfirmed' => 'Not confirmed',
        'protectedAfterCutoff' => 'Protected after cut-off',
    ],
];

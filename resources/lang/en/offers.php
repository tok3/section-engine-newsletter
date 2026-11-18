<?php

return [
    'offer' => 'Offer', 'offers' => 'Offers', 'deliveries' => 'Deliveries', 'overview' => 'Overview',
    'basics' => 'Basics', 'consent' => 'List & consent', 'delivery' => 'What is delivered?', 'post_confirmation' => 'After confirmation', 'publishing' => 'Publish',
    'consent_mode' => 'Consent mode', 'consent_mode_help' => 'Defines whether the resource requires list consent, offers it separately, or is delivered without a list.',
    'consent_modes' => ['list_required' => 'Newsletter in exchange', 'list_optional' => 'Offer newsletter optionally', 'no_list' => 'Deliver only, no list'],
    'delivery_type' => 'Destination type', 'delivery_types' => ['private_file' => 'Private file', 'internal_redirect' => 'Internal destination', 'external_redirect' => 'External HTTPS link'],
    'internal_unprotected' => 'The destination itself is not access protected.', 'automatic_page' => 'Automatic offer page', 'active_help' => 'Disabling stops new requests. Existing access remains valid until expiry.', 'delete_warning' => 'The offer is archived and stops accepting new requests. Existing access remains valid until expiry.', 'exclude_search' => 'Exclude search engines', 'exclude_search_help' => 'The offer page is indexable by default. Enabling this sets noindex,nofollow.',
    'page_link' => 'Offer link', 'leadmagnet_tag' => 'Lead magnet tag', 'no_embeds' => 'This offer is not embedded on a saved page.', 'new_episode' => 'New episode from this offer', 'send_test_mail' => 'Send test mail',
    'test_mail_subject' => 'Test: :offer', 'test_mail_heading' => 'Test delivery', 'test_mail_text' => 'This is the preview for “:offer”.', 'test_mail_button' => 'Open synthetic test link', 'test_mail_synthetic' => 'This test mail contains no real contact data.',
    'delivery_intro' => 'Your requested offer “:offer” is ready.', 'access_expired_title' => 'Access expired', 'access_expired' => 'This access link has expired.', 'request_again' => 'Request this offer again',
    'copy' => ['heading' => 'Heading', 'intro' => 'Introduction', 'cta' => 'Form button', 'consent_text' => 'Consent text', 'confirmation_subject' => 'Confirmation subject', 'confirmation_intro' => 'Confirmation text', 'result_text' => 'Result text', 'delivery_subject' => 'Delivery subject', 'delivery_intro' => 'Delivery text', 'button_text' => 'Resource button'],
    'defaults' => ['heading' => 'Request offer', 'intro' => 'Enter your email address to receive this offer.', 'cta' => 'Request offer', 'confirmation_subject' => 'Please confirm your request', 'delivery_subject' => 'Your requested offer', 'button_text' => 'Open offer'],
    'validation' => ['private_disk' => 'Private files must use the configured non-public disk.', 'private_path' => 'Provide a safe relative file path.', 'internal_url' => 'The internal destination must be relative or use the APP_URL host.', 'external_url' => 'External destinations must be valid HTTPS URLs.'],
];

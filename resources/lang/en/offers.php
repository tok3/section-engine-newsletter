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
    'delivery_intro' => 'Your requested offer “:offer” is ready.', 'access_expired_title' => 'Access expired', 'access_expired' => 'This access link has expired.', 'request_again' => 'Request this offer again', 'request_again_unavailable' => 'This offer is not currently available to request again.',
    'invalid_form' => 'This form is no longer valid. Please reload the page.', 'request_success_title' => 'Check your inbox', 'request_success' => 'If another step is needed, we have sent it by email.',
    'confirmation_intro' => 'Confirm your email address to receive “:offer”.', 'confirm_claim_title' => 'Confirm your request', 'confirm_claim_button' => 'Confirm and open offer',
    'claim_confirmed_title' => 'Your offer is ready', 'claim_confirmed' => 'Your request has been confirmed.', 'claim_already_confirmed_title' => 'Already confirmed', 'claim_already_confirmed' => 'This request has already been confirmed.',
    'claim_expired_title' => 'Confirmation expired', 'claim_expired' => 'This confirmation link has expired.', 'claim_invalid_title' => 'Invalid confirmation', 'claim_invalid' => 'This confirmation link is invalid.',
    'preview' => 'Offer preview: :offer', 'required_consent_label' => 'I agree and request this offer.', 'optional_consent_label' => 'Also subscribe me to this list.',
    'copy' => ['heading' => 'Heading', 'intro' => 'Introduction', 'cta' => 'Form button', 'consent_text' => 'Consent text', 'confirmation_subject' => 'Confirmation subject', 'confirmation_intro' => 'Confirmation text', 'result_text' => 'Result text', 'delivery_subject' => 'Delivery subject', 'delivery_intro' => 'Delivery text', 'button_text' => 'Resource button'],
    'defaults' => ['heading' => 'Request offer', 'intro' => 'Enter your email address to receive this offer.', 'cta' => 'Request offer', 'confirmation_subject' => 'Please confirm your request', 'delivery_subject' => 'Your requested offer', 'button_text' => 'Open offer'],
    'validation' => ['private_disk' => 'Private files must use the configured non-public disk.', 'private_path' => 'Provide a safe relative file path.', 'internal_url' => 'The internal destination must be relative or use the APP_URL host.', 'external_url' => 'External destinations must be valid HTTPS URLs.'],
];

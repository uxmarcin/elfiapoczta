<?php
// Wzór konfiguracji. Prawdziwy plik config.php tworzy GitHub Actions z sekretów
// podczas wdrożenia. Nie wrzucaj kluczy do repozytorium!
return [
    'site_url' => 'https://elfiapoczta.pl',
    'stripe_secret' => 'sk_live_...',
    'stripe_webhook_secret' => 'whsec_...',
    'app_secret' => 'losowy-dlugi-ciag-znakow',
    'cron_key' => 'inny-losowy-ciag-znakow',
    'resend_key' => '',            // opcjonalnie; bez niego maile idą przez mail() hostingu
    'mail_from' => 'Elfia Poczta <psotek@elfiapoczta.pl>',
    'owner_email' => '',           // tu przychodzą powiadomienia o zamówieniach
];

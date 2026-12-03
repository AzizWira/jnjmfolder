<?php

$ownerEmails = explode(',', env('OWNER_EMAILS', env('OWNER_EMAIL', 'wira123widodo@gmail.com,samocatjj2313@gmail.com')));
$ownerEmails = array_map(fn (string $email) => strtolower(trim($email)), $ownerEmails);

return [
    'storage_limit_bytes' => 1000000000,
    'owner_email' => env('OWNER_EMAIL', 'wira123widodo@gmail.com'),
    'owner_emails' => array_values(array_unique(array_filter($ownerEmails))),
    'statuses' => ['have' => 'Have', 'want' => 'Want', 'otw' => 'On the Way', 'wont_collect' => 'Won’t Collect'],
    'members' => ['Jeno', 'Jaemin', 'NCT JNJM'],
    'categories' => ['Photocard', 'Photo Item', 'Other Merchandise'],
    'benefits' => ['Album', 'Pre-order Benefit (POB)', 'Lucky Draw Benefit (LD)', 'Fansign Benefit (FS)', 'Fancall / Video Call Benefit (VC)', 'Event Benefit'],
];

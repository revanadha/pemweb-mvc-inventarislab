<?php

return [
    'secret' => getenv('JWT_SECRET') ?: 'inv_lab_umm_secret_key_change_in_prod_2026_hs256',
    'algo' => 'HS256',
    'ttl' => (int)(getenv('JWT_TTL') ?: 3600),
    'issuer' => 'inventaris-lab-api',
];

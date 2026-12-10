<?php

/*
|--------------------------------------------------------------------------
| API routes (/api)
|--------------------------------------------------------------------------
| One file per area so each developer owns their own files:
| Dev A: auth.php, me.php, admin.php, dashboard.php
| Dev B: listings.php, claims.php, partners.php
*/

require __DIR__.'/api/auth.php';
require __DIR__.'/api/me.php';
require __DIR__.'/api/admin.php';
require __DIR__.'/api/dashboard.php';
require __DIR__.'/api/listings.php';
require __DIR__.'/api/claims.php';
require __DIR__.'/api/partners.php';

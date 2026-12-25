<?php

require_once __DIR__ . '/vendor/autoload.php';

const MIDTRANS_SERVER_KEY = 'ISI_SERVERKEYMIDTRANS';
const MIDTRANS_CLIENT_KEY = 'ISI_CLIENTKEYMIDTRANS';
const MIDTRANS_PRODUCTION = false;   // true hanya saat sudah live

\Midtrans\Config::$serverKey    = MIDTRANS_SERVER_KEY;
\Midtrans\Config::$isProduction = MIDTRANS_PRODUCTION;
\Midtrans\Config::$isSanitized  = true;
\Midtrans\Config::$is3ds        = true;

// URL snap.js (sandbox / production)
define('MIDTRANS_SNAP_JS', MIDTRANS_PRODUCTION
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js');

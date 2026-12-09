<?php

$method = get_request_method();

if ($method === 'GET') {
    WalletModule_qr();
}
else {
    throw new Exception("404");
}

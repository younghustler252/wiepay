<?php

$method = get_request_method();

if ($method === 'POST') {
    WalletModule_topup();
}
else {
    throw new Exception("404");
}

<?php

$method = get_request_method();

if ($method === 'GET') {
    WalletModule_callback();
}
else {
    throw new Exception("404");
}

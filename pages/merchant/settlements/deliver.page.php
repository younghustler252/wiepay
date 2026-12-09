<?php

$method = get_request_method();

if ($method === 'POST') {
    SettlementModule_deliver();
}
else {
    throw new Exception("404");
}

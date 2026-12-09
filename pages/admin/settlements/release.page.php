<?php

$method = get_request_method();

if ($method === 'POST') {
    SettlementModule_releaseNow();
}
else {
    throw new Exception("404");
}

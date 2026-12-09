<?php

$method = get_request_method();

if ($method === 'POST') {
    StoreModule_charge();
}
else {
    throw new Exception("404");
}

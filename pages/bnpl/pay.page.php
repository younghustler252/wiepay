<?php

$method = get_request_method();

if ($method === 'POST') {
    BnplModule_pay();
}
else {
    throw new Exception("404");
}

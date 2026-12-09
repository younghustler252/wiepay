<?php

$method = get_request_method();

if ($method === 'POST') {
    BnplModule_collectNow();
}
else {
    throw new Exception("404");
}

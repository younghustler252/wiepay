<?php

$method = get_request_method();

if ($method === 'POST') {
    CartModule_update();
}
else {
    throw new Exception("404");
}

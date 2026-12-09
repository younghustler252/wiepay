<?php

$method = get_request_method();

if ($method === 'POST') {
    CartModule_clear();
}
else {
    throw new Exception("404");
}

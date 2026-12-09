<?php

$method = get_request_method();

if ($method === 'POST') {
    CartModule_add();
}
else {
    throw new Exception("404");
}

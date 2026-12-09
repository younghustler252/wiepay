<?php

$method = get_request_method();

if ($method === 'POST') {
    CartModule_remove();
}
else {
    throw new Exception("404");
}

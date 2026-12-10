<?php

$method = get_request_method();

if ($method === 'POST') {
    StoreModule_cancel();
}
else {
    throw new Exception("404");
}

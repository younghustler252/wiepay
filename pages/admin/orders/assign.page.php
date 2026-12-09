<?php

$method = get_request_method();

if ($method === 'POST') {
    OrderModule_assign();
}
else {
    throw new Exception("404");
}

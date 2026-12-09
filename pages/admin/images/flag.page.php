<?php

$method = get_request_method();

if ($method === 'POST') {
    ModerationModule_flag();
}
else {
    throw new Exception("404");
}

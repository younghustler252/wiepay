<?php

$method = get_request_method();

if ($method === 'POST') {
    ModerationModule_setStatus();
}
else {
    throw new Exception("404");
}

<?php

$method = get_request_method();

if ($method === 'POST') {
    BnplModule_dismissInvite();
}
else {
    throw new Exception("404");
}

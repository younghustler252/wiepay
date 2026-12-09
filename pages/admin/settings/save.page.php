<?php

$method = get_request_method();

if ($method === 'POST') {
    SettingsModule_save();
}
else {
    throw new Exception("404");
}

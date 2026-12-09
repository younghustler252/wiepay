<?php

$method = get_request_method();

if ($method === 'POST') {
    CatalogueModule_update();
}
else {
    throw new Exception("404");
}

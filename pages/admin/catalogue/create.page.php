<?php

$method = get_request_method();

if ($method === 'POST') {
    CatalogueModule_create();
}
else {
    throw new Exception("404");
}

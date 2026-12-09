<?php 

function db_connect(){
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = load_config('database');
    if (empty($config)) {
        throw new Exception("Database configuration not found");
    }

    $driver = isset($config['driver']) ? $config['driver'] : 'mysql';
    $username = isset($config['username']) ? $config['username'] : null;
    $password = isset($config['password']) ? $config['password'] : null;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ];

    if ($driver == 'sqlite') {
        $dsn = "sqlite:" . $config['dbname'];
    } else {
        $dsn = $driver . ":host=" . $config['host'];
        if (!empty($config['port'])) {
            $dsn .= ";port=" . $config['port'];
        }
        $dsn .= ";dbname=" . $config['dbname'];
        if (!empty($config['charset'])) {
            $dsn .= ";charset=" . $config['charset'];
        }
        $options[PDO::ATTR_EMULATE_PREPARES] = false;
    }

    try {
        $connection = new PDO($dsn, $username, $password, $options);
    } catch (PDOException $e) {
        throw new Exception("Database connection failed: " . $e->getMessage());
    }

    return $connection;
}

function db_query(string $sql, array $params = []){
    try {
        $statement = db_connect()->prepare($sql);
        $statement->execute($params);
    } catch (PDOException $e) {
        throw new Exception("Database query failed: " . $e->getMessage() . " - " . $sql);
    }

    return $statement;
}


function db_fetch_all(string $sql, array $params = []){
    return db_query($sql, $params)->fetchAll();
}

function db_fetch(string $sql, array $params = []){
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_paginate(string $sql, array $params = [], int $perPage = 10, int $page = 0){
    $perPage = $perPage < 1 ? 10 : (int) $perPage;

    // Zero means "read the page from the request", so callers that already know
    // the page (home, related products) pass it explicitly and stay on page one.
    if ($page < 1){
        $page = isset($_REQUEST['page']) ? (int) $_REQUEST['page'] : 1;
    }
    if ($page < 1){
        $page = 1;
    }

    $total = db_count($sql, $params);
    $pages = $total < 1 ? 1 : (int) ceil($total / $perPage);
    if ($page > $pages){
        $page = $pages;
    }
    $offset = ($page - 1) * $perPage;

    $rows = db_fetch_all($sql . " LIMIT {$perPage} OFFSET {$offset}", $params);

    return [
        'rows' => $rows,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
    ];
}

function db_insert_id(){
    return db_connect()->lastInsertId();
}

function db_count(string $sql, array $params = []){
    $row = db_fetch("SELECT COUNT(*) AS aggregate FROM ({$sql}) AS db_count_query", $params);
    return (int) $row['aggregate'];
}

function db_sum(string $sql,string $column, array $params = []){
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
        throw new Exception("Invalid column {$column}");
    }

    $row = db_fetch("SELECT SUM({$column}) AS aggregate FROM ({$sql}) AS db_sum_query", $params);
    return $row['aggregate'] === null ? 0 : $row['aggregate'] + 0;
}

function db_begin_transaction(){
    $connection = db_connect();
    if ($connection->inTransaction()) {
        return false;
    }

    return $connection->beginTransaction();
}

function db_commit(){
    $connection = db_connect();
    if (!$connection->inTransaction()) {
        return false;
    }

    return $connection->commit();
}

function db_rollback(){
    $connection = db_connect();
    if (!$connection->inTransaction()) {
        return false;
    }

    return $connection->rollBack();
}

function db_end_transaction(){
    // Discards work left open by a transaction that was never committed.
    $connection = db_connect();
    if (!$connection->inTransaction()) {
        return false;
    }

    return $connection->rollBack();
}

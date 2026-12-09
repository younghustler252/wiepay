<?php

// Brings an existing database up to the current schema without emptying it.
// Run from the project root:  php upgrade.php
//
// install.php drops every table and reseeds, which is the right thing for a
// fresh clone and the wrong thing for a database with real orders in it. This
// reads the same schema file and adds only what is missing: tables that were
// declared after the database was built, and columns that were added to tables
// that already exist. Nothing is dropped, renamed or retyped, and the only rows
// written are empty sign in numbers, so running it twice is the same as running it once.
//
// What it deliberately does not do: notice a column whose type or default
// changed, or one that was removed. Those need a decision about the data in
// them, which is a person's job rather than a script's.

// Schema paths and Core/Module loaders use relative paths, so the app has to be
// the working directory however the script was invoked.
chdir(__DIR__);

$config = require 'config.php';
include_once 'helpers.php';
include_once 'database.php';

$databaseConfig = load_config('database');
$driver = isset($databaseConfig['driver']) ? $databaseConfig['driver'] : 'mysql';
$schemaFile = $driver == 'sqlite' ? 'schema.sqlite.sql' : 'schema.sql';

function upgrade_statements(string $file)
{
    if (!file_exists($file)) {
        throw new Exception("Schema file {$file} not found");
    }

    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($file));
    $statements = [];

    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $statements[] = $statement;
        }
    }

    return $statements;
}

// The declared shape of the database, read out of the schema file: one CREATE
// TABLE per table, plus the standalone CREATE INDEX statements the SQLite file
// writes after each table.
function upgrade_declared(array $statements)
{
    $tables = [];
    $indexes = [];

    foreach ($statements as $statement) {
        if (preg_match('/^CREATE\s+TABLE\s+`?([A-Za-z0-9_]+)`?/i', $statement, $found)) {
            $tables[$found[1]] = $statement;
            continue;
        }

        if (preg_match('/^CREATE\s+(?:UNIQUE\s+)?INDEX\s+`?([A-Za-z0-9_]+)`?\s+ON\s+`?([A-Za-z0-9_]+)`?/i', $statement, $found)) {
            $indexes[] = ['name' => $found[1], 'table' => $found[2], 'sql' => $statement];
        }
    }

    return ['tables' => $tables, 'indexes' => $indexes];
}

// The column definitions inside a CREATE TABLE, in the order they are written.
// Splitting on commas has to respect brackets, or DECIMAL(12,2) becomes two
// columns, and the key lines at the bottom are constraints rather than columns.
function upgrade_columns(string $createStatement)
{
    $open = strpos($createStatement, '(');
    $close = strrpos($createStatement, ')');

    if ($open === false || $close === false || $close <= $open) {
        return [];
    }

    $body = substr($createStatement, $open + 1, $close - $open - 1);
    $parts = [];
    $current = '';
    $depth = 0;

    for ($index = 0; $index < strlen($body); $index++) {
        $character = $body[$index];

        if ($character == '(') {
            $depth++;
        }

        if ($character == ')') {
            $depth--;
        }

        if ($character == ',' && $depth == 0) {
            $parts[] = $current;
            $current = '';
            continue;
        }

        $current .= $character;
    }

    $parts[] = $current;

    $columns = [];

    foreach ($parts as $part) {
        $part = trim($part);

        if ($part === '' || preg_match('/^(PRIMARY|UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN|CHECK)\b/i', $part)) {
            continue;
        }

        if (preg_match('/^`?([A-Za-z0-9_]+)`?\s+(.+)$/s', $part, $found)) {
            $columns[$found[1]] = $found[0];
        }
    }

    return $columns;
}

function upgrade_existing_tables(string $driver)
{
    $names = [];

    if ($driver == 'sqlite') {
        foreach (db_fetch_all("SELECT name FROM sqlite_master WHERE type = 'table'") as $row) {
            $names[] = $row['name'];
        }

        return $names;
    }

    foreach (db_fetch_all("SHOW TABLES") as $row) {
        $values = array_values($row);
        $names[] = $values[0];
    }

    return $names;
}

function upgrade_existing_columns(string $driver, string $table)
{
    $names = [];

    if ($driver == 'sqlite') {
        foreach (db_fetch_all("PRAGMA table_info({$table})") as $row) {
            $names[] = $row['name'];
        }

        return $names;
    }

    foreach (db_fetch_all("SHOW COLUMNS FROM `{$table}`") as $row) {
        $names[] = $row['Field'];
    }

    return $names;
}

function upgrade_existing_indexes(string $driver, string $table)
{
    $names = [];

    if ($driver == 'sqlite') {
        foreach (db_fetch_all("SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = ?", [$table]) as $row) {
            $names[] = $row['name'];
        }

        return $names;
    }

    foreach (db_fetch_all("SHOW INDEX FROM `{$table}`") as $row) {
        $names[] = $row['Key_name'];
    }

    return $names;
}

// Permissions and settings are declared by modules rather than written in SQL,
// so a module that arrived with this upgrade owns rows the database has never
// heard of. Both of these are additive on purpose: a permission an admin took
// away by hand is not handed back, and a setting somebody changed in the back
// office is not reset to its default.
function upgrade_declarations()
{
    include_once 'kernel/plugin_loader.php';
    load_filters();
    load_hooks();
    load_value_objects();
    load_core();
    load_modules();

    $declared = apply_filter(new PermissionFilter([]));
    $added = 0;
    $granted = 0;

    foreach ($declared->permissions as $permission) {
        if (Access_findPermissionBySlug($permission['slug']) === null) {
            db_query(
                "INSERT INTO permissions (name, slug, area, created_at) VALUES (?, ?, ?, ?)",
                [$permission['name'], $permission['slug'], $permission['area'], date('Y-m-d H:i:s')]
            );
            $added++;
        }
    }

    foreach ($declared->permissions as $permission) {
        $roles = $permission['default_roles'];
        $roles[] = 'admin';

        foreach (array_unique($roles) as $slug) {
            $role = Access_findRoleBySlug($slug);
            if ($role === null) {
                continue;
            }

            if (Access_grant((int) $role['id'], $permission['slug'])) {
                $granted++;
            }
        }
    }

    Setting_forget();
    $settings = Setting_seedDefaults();

    echo "Permissions: {$added} added, {$granted} role grant(s) applied\n";
    echo "Settings: {$settings} new default(s) recorded\n";

    return $added + $granted + $settings;
}

// Accounts made before phone sign in have their number only as free text. Copy
// over each one that is a usable mobile and that no other account shares; the
// rest sign in with email until they save a number.
function upgrade_login_phones(string $driver)
{
    require_once 'ValueObjects/LoginPhone.php';

    // MySQL declares indexes inside CREATE TABLE, so an existing table lacks it.
    if ($driver != 'sqlite' && !in_array('users_login_phone_unique', upgrade_existing_indexes($driver, 'users'))) {
        db_query("CREATE UNIQUE INDEX users_login_phone_unique ON users (login_phone)");
    }

    $holders = [];
    foreach (db_fetch_all("SELECT id, phone, login_phone FROM users") as $row) {
        try {
            $phone = new LoginPhone((string) ($row['login_phone'] ?: $row['phone']));
        } catch (Exception $e) {
            continue;
        }

        $holders[$phone->value()][] = $row;
    }

    $filled = 0;
    foreach ($holders as $number => $rows) {
        if (count($rows) == 1 && empty($rows[0]['login_phone'])) {
            db_query("UPDATE users SET login_phone = ? WHERE id = ?", [(string) $number, (int) $rows[0]['id']]);
            $filled++;
        }
    }

    echo "Sign in numbers: {$filled} filled from existing phone numbers\n";

    return $filled;
}

try {
    echo "Driver: {$driver}\n";
    echo "Schema: {$schemaFile}\n";

    $declared = upgrade_declared(upgrade_statements($schemaFile));
    $existing = upgrade_existing_tables($driver);

    if (empty($existing)) {
        echo "\nThis database is empty. Run php install.php instead, which builds it and loads the demo catalogue.\n";
        exit(1);
    }

    $addedTables = [];
    $addedColumns = [];
    $addedIndexes = [];

    foreach ($declared['tables'] as $table => $createStatement) {
        if (!in_array($table, $existing)) {
            db_query($createStatement);
            $addedTables[] = $table;
            echo "Created table {$table}\n";
            continue;
        }

        $columns = upgrade_existing_columns($driver, $table);

        foreach (upgrade_columns($createStatement) as $column => $definition) {
            if (in_array($column, $columns)) {
                continue;
            }

            // Every column this schema declares is either nullable or carries a
            // default, so existing rows have an answer the moment it appears.
            db_query("ALTER TABLE " . ($driver == 'sqlite' ? $table : "`{$table}`") . " ADD COLUMN " . $definition);
            $addedColumns[] = "{$table}.{$column}";
            echo "Added column {$table}.{$column}\n";
        }
    }

    // SQLite writes its indexes as separate statements, so a table that was just
    // created still needs them, and an older database can be missing one. Read
    // the table list again first: a table created a moment ago is not in the
    // list this run started with, and its unique index is the whole reason the
    // table can be trusted.
    $existing = upgrade_existing_tables($driver);

    foreach ($declared['indexes'] as $index) {
        if (!in_array($index['table'], $existing)) {
            continue;
        }

        if (in_array($index['name'], upgrade_existing_indexes($driver, $index['table']))) {
            continue;
        }

        db_query($index['sql']);
        $addedIndexes[] = $index['name'];
        echo "Created index {$index['name']} on {$index['table']}\n";
    }

    echo "\n" . count($addedTables) . " table(s), " . count($addedColumns) . " column(s) and "
        . count($addedIndexes) . " index(es) added.\n";

    $filled = upgrade_login_phones($driver);

    // Done after the tables, because a module declaring a permission may be the
    // same module whose table was just created.
    $declarations = upgrade_declarations();

    if (empty($addedTables) && empty($addedColumns) && empty($addedIndexes) && $declarations == 0 && $filled == 0) {
        echo "\nNothing to do: the database already matches the schema and what the modules declare.\n";
    }
} catch (Exception $e) {
    echo "Upgrade failed: " . $e->getMessage() . "\n";
    exit(1);
}

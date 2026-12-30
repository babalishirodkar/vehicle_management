<?php
// Single shared connection (procedural PDO MySQL - works on both WAMP and EthioDeploy)
function db_connect()
{
    static $connection = null;
    if ($connection !== null) {
        return $connection;
    }
    $db_port = defined('DB_PORT') ? DB_PORT : 3306;
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . $db_port . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $connection = new PDO($dsn, DB_USER, DB_PASS, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ));
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        json_response(500, array('success' => false, 'message' => 'Database connection failed'));
    }
    return $connection;
}

// Prepare, bind and execute. Returns the PDOStatement.
function db_run($sql_query, $bind_types = '', $bind_values = array())
{
    $connection = db_connect();
    try {
        $statement = $connection->prepare($sql_query);
    } catch (PDOException $e) {
        error_log('DB prepare failed: ' . $e->getMessage());
        json_response(500, array('success' => false, 'message' => 'Database error'));
    }

    if ($bind_types !== '' && is_array($bind_values)) {
        $values = array_values($bind_values);
        $len = strlen($bind_types);
        for ($i = 0; $i < $len; $i++) {
            $val = array_key_exists($i, $values) ? $values[$i] : null;
            if ($val === null) {
                $statement->bindValue($i + 1, null, PDO::PARAM_NULL);
            } elseif ($bind_types[$i] === 'i') {
                $statement->bindValue($i + 1, (int)$val, PDO::PARAM_INT);
            } else {
                $statement->bindValue($i + 1, (string)$val, PDO::PARAM_STR);
            }
        }
    }

    try {
        $statement->execute();
    } catch (PDOException $e) {
        error_log('DB execute failed: ' . $e->getMessage());
        json_response(500, array('success' => false, 'message' => 'Database error'));
    }
    return $statement;
}

// SELECT many rows -> array of associative arrays
function db_fetch_all($sql_query, $bind_types = '', $bind_values = array())
{
    $statement = db_run($sql_query, $bind_types, $bind_values);
    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
    $statement->closeCursor();
    return $rows ? $rows : array();
}

// SELECT one row -> associative array or null
function db_fetch_one($sql_query, $bind_types = '', $bind_values = array())
{
    $rows = db_fetch_all($sql_query, $bind_types, $bind_values);
    return count($rows) > 0 ? $rows[0] : null;
}

// INSERT / UPDATE / DELETE -> affected rows
function db_execute($sql_query, $bind_types = '', $bind_values = array())
{
    $statement = db_run($sql_query, $bind_types, $bind_values);
    $affected = $statement->rowCount();
    $statement->closeCursor();
    return $affected;
}

function db_last_id()
{
    return (int)db_connect()->lastInsertId();
}

// Transactions (if the script exits on an error, MySQL rolls back automatically)
function db_begin()
{
    $conn = db_connect();
    if (!$conn->inTransaction()) {
        $conn->beginTransaction();
    }
}

function db_commit()
{
    $conn = db_connect();
    if ($conn->inTransaction()) {
        $conn->commit();
    }
}

function db_rollback()
{
    $conn = db_connect();
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
}

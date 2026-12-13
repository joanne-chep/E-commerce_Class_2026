<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 * I built this class myself, using PDO to connect to MySQL and run queries. I did not use any AI tools for this file.
 * I used the fundation from the labs done in the course.
 */
// Database login details
require_once "db_cred.php";

// Connects to MySQL and runs queries
class Database
{
    // The connection, only this class uses it directly
    private $conn;

    // Details from db_cred.php
    private $host = SERVER;
    private $dbname = DATABASE;
    private $username = USERNAME;
    private $password = PASSWD;

    // Connects as soon as a model is created
    public function __construct()
    {
        try {

            // PDO is PHP's database tool, the DSN says which host and database
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password
            );

            // Show database errors as exceptions
            $this->conn->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

        } catch (PDOException $e) {

            // Stop and say why if the connection fails
            die("Database connection failed: " . $e->getMessage());

        }
    }

    // SELECT that returns many rows, ? marks are filled from $params
    public function fetchAll($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // SELECT that returns one row
    public function fetchOne($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // INSERT, UPDATE and DELETE, returns true or false
    public function execute($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute($params);
    }

    // One page of a long list, with the total and number of pages
    public function fetchPage($sql, $params, $page, $perPage = 20)
    {
        $count = $this->fetchOne("SELECT COUNT(*) AS total FROM ($sql) AS counted", $params);
        $total = (int)($count['total'] ?? 0);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, (int)$page), $pages);
        $offset = ($page - 1) * $perPage;

        $rows = $this->fetchAll($sql . " LIMIT " . (int)$perPage . " OFFSET " . (int)$offset, $params);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    // The connection itself, used for transactions
    public function getConnection()
    {
        return $this->conn;
    }
}

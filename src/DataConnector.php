<?php
namespace DASL;

/**
 * DataConnector short summary.
 *
 * DataConnector description.
 *
 * @version 1.0
 * @author deser
 */
class DataConnector
{
    public string $hostname = "";
    public string $databaseName = "";
    public string $dbPassword = "";
    public string $dbusername = "";
    public int $port = 3306;
    public static ?mysqli $con = null;
    public static $currentDb = "";

    public function Connect(string $database="") :mysqli
    {
        if (empty($database))
        {
            $database = $this->databaseName;
        }

        if ($database == self::$currentDb)
        {
            if (self::$con != null)
            {
                return self::$con;
            }
        }


        try
        {
            $con = new mysqli($this->hostname, $this->dbusername, $this->dbPassword, $database, $this->port);
            self::$con = $con;
            self::$currentDb = $database;
            return $con;
        }
        catch (Exception $exception)
        {
            throw new ErrorException('Database connection failed: ' . $exception->getMessage());
        }
    }

    public static function DisConnect(mysqli $con)
    {
        //$con->kill($con->thread_id);
        $con->close();
    }

    public static function CurrentDatabase(mysqli $con) :string
    {
        $results = $con->query("SELECT DATABASE() AS db");
        $row = $results->fetch_assoc();
        return $row['db'];
    }
}
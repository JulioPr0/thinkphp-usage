<?php
declare(strict_types=1);

namespace app\database;

use PDO;

final class Sqlite extends \think\db\connector\Sqlite
{
    protected function createPdo($dsn, $username, $password, $params): PDO
    {
        $pdo = parent::createPdo($dsn, $username, $password, $params);
        $pdo->exec('PRAGMA foreign_keys = ON');
        
        return $pdo;
    }
}

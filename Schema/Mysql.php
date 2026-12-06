<?php

namespace Kanboard\Plugin\TimeLord\Schema;

use PDO;

const VERSION = 1;

function version_1(PDO $pdo)
{
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS timelord_log (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            task_id INT NOT NULL,
            project_id INT NOT NULL,
            spent_delta FLOAT NOT NULL DEFAULT 0,
            estimate_before FLOAT NULL,
            estimate_after FLOAT NULL,
            date_creation INT NOT NULL,
            undone_at INT NULL,
            KEY timelord_log_user (user_id, id)
        ) ENGINE=InnoDB CHARSET=utf8
    ');
}

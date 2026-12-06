<?php

namespace Kanboard\Plugin\TimeLord\Schema;

use PDO;

const VERSION = 1;

function version_1(PDO $pdo)
{
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS timelord_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            task_id INTEGER NOT NULL,
            project_id INTEGER NOT NULL,
            spent_delta REAL NOT NULL DEFAULT 0,
            estimate_before REAL,
            estimate_after REAL,
            date_creation INTEGER NOT NULL,
            undone_at INTEGER
        )
    ');
    $pdo->exec('CREATE INDEX IF NOT EXISTS timelord_log_user ON timelord_log(user_id, id)');
}

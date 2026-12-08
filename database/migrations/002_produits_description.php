<?php

return function (PDO $db): void {
    $columns = array_column($db->query('PRAGMA table_info(products)')->fetchAll(), 'name');
    if (!in_array('description', $columns, true)) {
        $db->exec('ALTER TABLE products ADD COLUMN description TEXT');
    }
};
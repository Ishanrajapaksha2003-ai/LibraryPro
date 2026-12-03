<?php
// The original schema (users, categories, books, loans, reservations, payments, notifications, e-mail outbox, audit log).
return [
    'description' => 'Baseline schema',
    'mysql'  => ['@file:schema_mysql.sql'],
    'sqlite' => ['@file:schema_sqlite.sql'],
];

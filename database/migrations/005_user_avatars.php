<?php
/** Optional profile photo per account (file name inside public/uploads/avatars). */
return [
    'description' => 'Add users.avatar',
    'mysql'  => ['ALTER TABLE users ADD COLUMN avatar VARCHAR(64) NULL'],
    'sqlite' => ['ALTER TABLE users ADD COLUMN avatar TEXT'],
];

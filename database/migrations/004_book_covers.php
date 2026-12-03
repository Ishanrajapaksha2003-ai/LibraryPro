<?php
/** Optional cover image per book (file name inside public/uploads/covers). */
return [
    'description' => 'Add books.cover_image',
    'mysql'  => ['ALTER TABLE books ADD COLUMN cover_image VARCHAR(64) NULL'],
    'sqlite' => ['ALTER TABLE books ADD COLUMN cover_image TEXT'],
];

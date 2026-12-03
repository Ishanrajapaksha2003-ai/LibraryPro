<?php
/** Speeds up the overdue / due-today / still-out queries that run on every dashboard load. */
return [
    'description' => 'Index loans by return state and due date',
    'mysql'  => ['CREATE INDEX idx_loans_open_due ON loans (returned_at, due_date)'],
    'sqlite' => ['CREATE INDEX IF NOT EXISTS idx_loans_open_due ON loans (returned_at, due_date)'],
];

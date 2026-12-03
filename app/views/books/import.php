<?php $title = 'Import books'; ?>
<div class="page-head"><div><div class="small"><a href="<?= e(url('books/index')) ?>">&larr; Books</a></div><h1>Import books from CSV</h1>
  <div class="muted">Add many titles at once. Existing ISBNs are skipped, new categories are created automatically. Max 2 MB / <?= e(Book::IMPORT_MAX_ROWS) ?> rows.</div></div></div>
<div class="card" style="max-width:640px">
  <p>Columns (first row = header): <code><?= e(implode(', ', Book::IMPORT_COLUMNS)) ?></code>. Only <code>isbn</code>, <code>title</code> and <code>author</code> are required.
     <a href="<?= e(url('books/template')) ?>">Download a template</a>.</p>
  <form method="post" action="<?= e(url('books/import')) ?>" enctype="multipart/form-data" class="stack"><?= csrf_field() ?>
    <label for="file">CSV file (UTF-8)</label><input id="file" type="file" name="file" accept=".csv,text/csv" required>
    <p style="margin-top:14px"><button class="btn" type="submit">Import</button> <a class="btn ghost" href="<?= e(url('books/index')) ?>">Cancel</a></p>
  </form>
</div>
<?php if ($result && $result['errors']): ?>
<div class="card"><h2>Rows that were not imported</h2>
  <ul class="small"><?php foreach (array_slice($result['errors'], 0, 100) as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
  <?php if (count($result['errors']) > 100): ?><p class="muted small">... and <?= e(count($result['errors']) - 100) ?> more.</p><?php endif; ?></div>
<?php endif; ?>

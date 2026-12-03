<?php $title = $editing ? 'Edit book' : 'Add book'; $f = fn($k, $d = '') => e($form[$k] ?? $d); ?>
<div class="page-head"><h1><?= $editing ? 'Edit book' : 'Add a new book' ?></h1></div>
<div class="card" style="max-width:760px">
  <form method="post" action="<?= e($editing ? url('books/edit', ['id' => $book['id']]) : url('books/create')) ?>" class="stack" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="row">
      <div><label for="title">Title *</label><input id="title" type="text" name="title" value="<?= $f('title') ?>" required></div>
      <div><label for="author">Author *</label><input id="author" type="text" name="author" value="<?= $f('author') ?>" required></div>
    </div>
    <div class="row">
      <div><label for="isbn">ISBN *</label>
        <div style="display:flex;gap:8px"><input id="isbn" type="text" name="isbn" value="<?= $f('isbn') ?>" required>
          <button type="button" class="btn ghost small" id="isbn-lookup" title="Fill title, author and publisher from Open Library / Google Books">Look up</button></div>
        <div id="isbn-msg" class="small muted" role="status"></div></div>
      <div><label for="category_id">Category</label>
        <select id="category_id" name="category_id"><option value="">- None -</option>
          <?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>" <?= ($form['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
    </div>
    <div class="row">
      <div><label for="publisher">Publisher</label><input id="publisher" type="text" name="publisher" value="<?= $f('publisher') ?>"></div>
      <div class="row" style="gap:10px">
        <div><label for="year">Year</label><input id="year" type="number" name="year" value="<?= $f('year') ?>"></div>
        <div><label for="total_copies">Total copies *</label><input id="total_copies" type="number" min="1" name="total_copies" value="<?= $f('total_copies', '1') ?>" required></div>
      </div>
    </div>
    <div class="cover-field">
      <?php $curCover = $book ? BookCover::url($book['cover_image'] ?? null) : null; ?>
      <div class="cover-preview" id="cover-preview"><?php if ($curCover): ?><img src="<?= e($curCover) ?>" alt="Current cover"><?php else: ?><span class="muted small">No cover</span><?php endif; ?></div>
      <div class="stack">
        <div><label for="cover">Cover image</label>
          <input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif">
          <div class="small muted">JPEG, PNG, WebP or GIF, up to 4 MB. Books without a cover show a coloured spine instead.</div></div>
        <?php if ($curCover): ?><label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove the current cover</label><?php endif; ?>
      </div>
    </div>
    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4"><?= $f('description') ?></textarea>
    <p style="margin-top:18px">
      <button class="btn" type="submit"><?= $editing ? 'Save changes' : 'Add book' ?></button>
      <a class="btn ghost" href="<?= e(url('books/index')) ?>">Cancel</a>
    </p>
  </form>
</div>

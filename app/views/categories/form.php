<?php $title = $editing ? 'Edit category' : 'New category'; ?>
<div class="page-head"><h1><?= $editing ? 'Edit category' : 'New category' ?></h1></div>
<div class="card" style="max-width:520px">
  <form method="post" action="<?= e($editing ? url('categories/edit', ['id' => $id]) : url('categories/create')) ?>" class="stack" novalidate>
    <?= csrf_field() ?>
    <label for="name">Name *</label><input id="name" type="text" name="name" value="<?= e($form['name']) ?>" required>
    <label for="description">Description</label><textarea id="description" name="description" rows="3"><?= e($form['description']) ?></textarea>
    <p style="margin-top:18px"><button class="btn" type="submit">Save</button>
      <a class="btn ghost" href="<?= e(url('categories/index')) ?>">Cancel</a></p>
  </form>
</div>

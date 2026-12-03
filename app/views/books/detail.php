<?php $title = $book['title']; ?>
<div class="page-head">
  <div><div class="small"><a href="<?= e(url('books/index')) ?>">Back to all books</a></div>
       <h1><?= e($book['title']) ?></h1><div class="muted">by <?= e($book['author']) ?></div></div>
  <?php if (is_staff()): ?>
  <div>
    <a class="btn ghost" href="<?= e(url('books/edit', ['id' => $book['id']])) ?>">Edit</a>
    <?php if (is_admin()): ?><?= post_button(url('books/delete', ['id' => $book['id']]), 'Delete', 'btn danger', 'Delete this book permanently?') ?><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<div class="book-layout">
  <?php $img = BookCover::url($book['cover_image'] ?? null); ?>
  <?php if ($img): ?>
    <img class="cover cover-img" src="<?= e($img) ?>" alt="Cover of <?= e($book['title']) ?>" width="300" height="400">
  <?php else: ?>
  <div class="cover <?= e(spine_class($book['category_name'])) ?>" aria-hidden="true">
    <div><div class="ct"><?= e($book['title']) ?></div><div class="ca"><?= e($book['author']) ?></div></div>
    <div class="cc"><?= e($book['category_name'] ?: 'Uncategorised') ?></div>
  </div>
  <?php endif; ?>
  <div class="stack">
  <section class="panel">
    <header><h2>Details</h2></header><div class="panel-body">
    <dl class="book-meta">
      <dt>ISBN</dt><dd><?= e($book['isbn']) ?></dd>
      <dt>Publisher</dt><dd><?= e($book['publisher'] ?: '-') ?></dd>
      <dt>Year</dt><dd><?= e($book['year'] ?: '-') ?></dd>
      <dt>Category</dt><dd><?= e($book['category_name'] ?: '-') ?></dd>
      <dt>Copies</dt><dd><?= e($book['available_copies']) ?> available of <?= e($book['total_copies']) ?></dd>
    </dl>
    <div class="barcode-box"><?= Barcode::code39Svg($book['isbn'], 46, 2) ?><div class="small muted"><?= e($book['isbn']) ?><?php if (is_staff()): ?> <a href="<?= e(url('books/labels', ['id' => $book['id']])) ?>" target="_blank" rel="noopener">Print label</a><?php endif; ?></div></div>
    <?php if ($book['description']): ?><p style="margin-top:14px"><?= e($book['description']) ?></p><?php endif; ?>
  </div></section>

  <section class="panel">
    <header><h2>Borrow this book</h2></header><div class="panel-body">
    <?php if ($freeCopies > 0): ?>
      <p class="availability yes"><?= icon('check') ?> Available now</p>
      <?php if (current_user()['role'] === 'member'): ?>
        <p class="muted small">Loan period: <?= e(config('loan_days')) ?> days. Overdue fine: Rs. <?= e(number_format(config('fine_per_day'), 0)) ?> per day.</p>
        <form method="post" action="<?= e(url('loans/borrow')) ?>"><?= csrf_field() ?>
          <input type="hidden" name="book_id" value="<?= e($book['id']) ?>">
          <button class="btn" type="submit">Borrow</button></form>
      <?php else: ?>
        <a class="btn" href="<?= e(url('loans/issueForm', ['book_id' => $book['id']])) ?>">Issue to a member</a>
      <?php endif; ?>
    <?php else: ?>
      <p class="availability no"><?= icon('x') ?> All copies are on loan or held for reservations</p>
      <?php if (current_user()['role'] === 'member'): ?>
        <?php if ($reserved): ?>
          <p><span class="badge <?= $reserved['status'] === 'ready' ? 'ok' : 'warn' ?>">
            <?= $reserved['status'] === 'ready' ? 'Your copy is ready - borrow it now' : 'You are in the reservation queue' ?></span></p>
        <?php else: ?>
          <form method="post" action="<?= e(url('reservations/reserve')) ?>"><?= csrf_field() ?>
            <input type="hidden" name="book_id" value="<?= e($book['id']) ?>">
            <button class="btn accent" type="submit">Reserve this book</button></form>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($reserved && $reserved['status'] === 'ready' && current_user()['role'] === 'member'): ?>
      <form method="post" action="<?= e(url('loans/borrow')) ?>" style="margin-top:10px"><?= csrf_field() ?>
        <input type="hidden" name="book_id" value="<?= e($book['id']) ?>">
        <button class="btn" type="submit">Borrow reserved copy</button></form>
    <?php endif; ?>
  </div></section>
  </div>
</div>

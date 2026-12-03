<?php $title = 'Book labels'; ?>
<div class="page-head noprint"><div><h1>Book labels</h1><div class="muted">Code 39 barcodes of the ISBN - stick one on each copy. Use your browser's Print.</div></div>
  <button class="btn" type="button" data-print>Print</button></div>
<div class="labels">
<?php foreach ($books as $b): ?>
  <div class="label-card">
    <div class="lt"><?= e(mb_strimwidth($b['title'], 0, 34, '…')) ?></div>
    <?= Barcode::code39Svg($b['isbn'], 44, 2) ?>
    <div class="ln"><?= e($b['isbn']) ?></div>
  </div>
<?php endforeach; ?>
</div>

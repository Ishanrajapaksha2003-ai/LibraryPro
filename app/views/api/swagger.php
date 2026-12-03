<?php $title = 'API explorer'; ?>
<link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui.css">
<div class="page-head"><div><h1>API explorer</h1>
  <div class="muted">Interactive OpenAPI documentation. Raw spec: <a href="<?= e(url('api/openapi')) ?>">openapi.json</a> &middot; <a href="<?= e(url('api/docs')) ?>">&larr; Guide</a></div></div></div>
<div class="card"><div id="swagger"></div></div>
<script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-bundle.js" nonce="<?= e(csp_nonce()) ?>"></script>
<script nonce="<?= e(csp_nonce()) ?>">
window.addEventListener('load', function () {
  if (!window.SwaggerUIBundle) { document.getElementById('swagger').textContent = 'Swagger UI could not be loaded (offline?). Use the raw openapi.json instead.'; return; }
  SwaggerUIBundle({ url: <?= json_encode(url('api/openapi')) ?>, dom_id: '#swagger', deepLinking: false,
    requestInterceptor: function (req) { req.headers['X-CSRF-Token'] = document.body.dataset.csrf || ''; req.credentials = 'same-origin'; return req; } });
});
</script>

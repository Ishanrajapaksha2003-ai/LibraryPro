<?php
/* Shared <head> pieces: theme bootstrap (no flash of the wrong theme) and the two typefaces.
   Fonts come from Google Fonts when online; every stack has a system fallback, so the app still looks right offline (XAMPP). */
$fonts = 'family=Atkinson+Hyperlegible+Next:wght@400;500;700&family=Literata:opsz,wght@7..72,500;7..72,600';
if (I18n::current() === 'si') { $fonts .= '&family=Noto+Sans+Sinhala:wght@400;700&family=Noto+Serif+Sinhala:wght@500;600'; }
if (I18n::current() === 'ta') { $fonts .= '&family=Noto+Sans+Tamil:wght@400;700&family=Noto+Serif+Tamil:wght@500;600'; }
?>
  <meta name="color-scheme" content="light dark">
  <script nonce="<?= e(csp_nonce()) ?>">try{var t=localStorage.getItem('theme');if(t)document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?<?= e($fonts) ?>&display=swap">
  <link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">

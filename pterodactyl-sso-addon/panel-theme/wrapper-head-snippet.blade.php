{{--
  Paste snippet ini tepat sebelum </head> di:
  /var/www/pterodactyl/resources/views/templates/wrapper.blade.php
--}}
<link rel="icon" type="image/png" href="/eterhost/eterhost-favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/eterhost/eterhost-panel.css?v=1">

{{--
  Opsional: Paste baris di bawah tepat sebelum </body> di wrapper.blade.php
  untuk tombol cepat kembali ke Billing / Upgrade RAM:

  <a href="{{ config('eterhost_sso.billing_url', 'https://billing.eterverse.my.id') }}/dashboard" class="eh-panel-billing-link">
      <img src="/eterhost/eterhost-logo.png" alt="EterHost" style="width:18px;height:18px;object-fit:contain;">
      <span>Kembali ke Billing EterHost</span>
  </a>
--}}

<?php
// Meta Pixel, Google Analytics 4 and Google Ads tags, added only when their IDs
// are set in Admin > Settings. IDs are checked against their formats first.
$pixel = preg_match('/^\d{6,20}$/', setting('meta_pixel_id')) ? setting('meta_pixel_id') : '';
$ga4 = preg_match('/^G-[A-Z0-9]{4,15}$/i', setting('ga4_id')) ? setting('ga4_id') : '';
$ads = preg_match('/^AW-\d{5,15}$/i', setting('google_ads_id')) ? setting('google_ads_id') : '';
$adsLabel = preg_match('/^[A-Za-z0-9_-]{3,40}$/', setting('google_ads_label')) ? setting('google_ads_label') : '';
$gtagId = $ga4 ?: $ads;
?>
<script>
window.MEG_BASE = <?= json_encode(BASE) ?>;
window.MEG_TRACK = <?= json_encode(['pixel' => (bool) $pixel, 'gtag' => (bool) $gtagId, 'adsConversion' => $ads && $adsLabel ? "$ads/$adsLabel" : '']) ?>;
</script>
<?php if ($pixel): ?>
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '<?= h($pixel) ?>');
fbq('track', 'PageView');
</script>
<?php endif ?>
<?php if ($gtagId): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= h($gtagId) ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
<?php if ($ga4): ?>gtag('config', '<?= h($ga4) ?>');<?php endif ?>
<?php if ($ads): ?>gtag('config', '<?= h($ads) ?>');<?php endif ?>
</script>
<?php endif ?>

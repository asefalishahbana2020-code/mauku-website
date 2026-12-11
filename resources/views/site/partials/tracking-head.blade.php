{{-- Google tag (GA4 + Google Ads), Google Tag Manager, Meta Pixel. Hanya dipasang jika ID diisi di admin. --}}
@php
    $ga4 = $site->get('ga4_id'); $gads = $site->get('gads_id'); $gtm = $site->get('gtm_id'); $pixel = $site->get('meta_pixel_id');
    $gtagId = $ga4 ?: $gads;
    $track = ['ga4' => $ga4, 'gads' => $gads, 'gadsLabel' => $site->get('gads_label'), 'gtm' => $gtm, 'pixel' => $pixel, 'endpoint' => route('track.wa'), 'visit' => route('track.visit')];
@endphp
<script>
window.dataLayer = window.dataLayer || [];
window.MAUKU_TRACK = @json($track);
</script>
@if ($gtm)
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@json($gtm));</script>
@endif
@if ($gtagId)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $gtagId }}"></script>
<script>
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
@if ($ga4) gtag('config', @json($ga4)); @endif
@if ($gads) gtag('config', @json($gads)); @endif
</script>
@endif
@if ($pixel)
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', @json($pixel));
fbq('track', 'PageView');
</script>
@endif
@if ($site->get('custom_head'))
{!! $site->get('custom_head') !!}
@endif

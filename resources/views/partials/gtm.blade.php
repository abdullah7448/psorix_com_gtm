{{-- Google Tag Manager (Admin → Settings). Independent of Meta. $gtmPurchase is set only on the first view of a new order. --}}
@if($gtmId = \App\Support\Gtm::id(request()))
@php($gtmOrderPage = request()->routeIs('order.success'))
<script>
window.dataLayer = window.dataLayer || [];
{{-- The order page address contains a private link to the invoice: analytics gets a clean address instead.
     Elsewhere only campaign parameters stay (GA4 and Google Ads need them); fbclid, gtm_debug etc. are removed. --}}
dataLayer.push({ page_type: {!! json_encode($gtmOrderPage ? 'order_complete' : (request()->routeIs('home') ? 'landing' : 'policy')) !!}, page_location: {!! $gtmOrderPage ? json_encode(url('/order/complete'), JSON_UNESCAPED_SLASHES) : "location.origin + location.pathname + location.search.slice(1).split('&').filter(function (p) { return /^(utm_[a-z_]+|gclid|gbraid|wbraid|dclid)=/i.test(p); }).join('&').replace(/^(?=.)/, '?')" !!} });
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',{!! json_encode($gtmId) !!});
@isset($gtmPurchase)
dataLayer.push({ ecommerce: null });
dataLayer.push({!! json_encode($gtmPurchase, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!});
@endisset
</script>
@endif

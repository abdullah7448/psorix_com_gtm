/* Google Tag Manager events for the landing page: fills window.dataLayer, nothing else.
 * Loaded only when GTM is on (Admin → Settings), after landing.js; on the order page only contact_click applies. Independent of the Meta Pixel:
 * works with Meta on or off and never calls fbq.
 * view_item, add_to_cart, begin_checkout: GA4 e-commerce format, once per page view.
 * section_view, video_progress, cta_click, contact_click, returning_visitor: behaviour.
 * "purchase" is written by the order page (partials/gtm.blade.php). */
(function () {
  'use strict';
  var cfgEl = document.getElementById('hh-config'), P = cfgEl ? JSON.parse(cfgEl.textContent).product : null, done = {};
  var dl = window.dataLayer = window.dataLayer || [];

  function eventId(name) { return name + '.' + Date.now().toString(36) + '.' + Math.random().toString(36).slice(2, 12); }
  function visitor() {
    var H = window.HHT;
    return H ? { visitor_id: H.visitorId(), visitor_type: H.returning() ? 'returning' : 'new' } : {};
  }
  function push(name, data) {
    var o = visitor(), k;
    o.event = name; o.event_id = eventId(name);
    for (k in (data || {})) o[k] = data[k];
    dl.push(o);
  }
  function commerce(name) {
    if (done[name]) return;
    done[name] = true;
    var item = { item_id: P.contentId, item_name: P.name, price: P.price, quantity: 1 };
    if (P.category) item.item_category = P.category;
    dl.push({ ecommerce: null }); // clear the previous event's data
    // Same data in two shapes: "ecommerce" for GA4 / Google Ads, the plain keys for TikTok, Meta and others.
    push(name, {
      ecommerce: { currency: P.currency, value: P.price, items: [item] },
      value: P.price, currency: P.currency, content_type: 'product', content_ids: [P.contentId], content_name: P.name, num_items: 1,
      contents: [{ id: P.contentId, content_id: P.contentId, content_name: P.name, content_type: 'product', price: P.price, quantity: 1 }]
    });
  }

  /* contact_click: every Messenger, WhatsApp and phone link, recognised by its address */
  function contactMethod(a) {
    var href = a.getAttribute('href') || '', tag = a.getAttribute('data-clarity-event') || '';
    if (/^tel:/i.test(href)) return 'call';
    if (/^whatsapp:|\/\/(wa\.me|([a-z]+\.)?whatsapp\.com)\//i.test(href)) return 'whatsapp';
    if (/\/\/(m\.me|([a-z]+\.)?messenger\.com)\//i.test(href) || tag.indexOf('messenger') === 0) return 'messenger';
    return null;
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]'), method = a && contactMethod(a);
    if (method) push('contact_click', { method: method });
  });
  if (!P) return; // not the landing page

  /* view_item: the product section has been on screen for 1 second (same moment as Meta ViewContent).
     Visitors who go to the form without stopping there get it just before add_to_cart, so the funnel has no gap. */
  var details = document.getElementById('product-details');
  if (details && 'IntersectionObserver' in window) {
    var timer = null, io = new IntersectionObserver(function (en) {
      if (en[en.length - 1].isIntersecting) timer = timer || setTimeout(function () { commerce('view_item'); io.disconnect(); }, 1000);
      else { clearTimeout(timer); timer = null; }
    }, { threshold: 0.2 });
    io.observe(details);
  }

  function addToCart() { commerce('view_item'); commerce('add_to_cart'); }

  /* add_to_cart: first order button click */
  document.addEventListener('click', function (e) { if (e.target.closest('[data-order-cta]')) addToCart(); });

  /* begin_checkout: the visitor touches or types in the form (not our auto-focus from the sticky button) */
  var form = document.getElementById('checkoutForm');
  if (form) {
    var start = function (e) { if (e.target.closest('.fld')) { addToCart(); commerce('begin_checkout'); } };
    form.addEventListener('pointerdown', start);
    form.addEventListener('input', start);
  }

  /* Behaviour events: tracker.js reports them through window.HHBehaviour. Listen in, then pass every call on unchanged. */
  function behaviour(name, params) {
    if (name === 'video_progress') { // 25 / 50 / 75 / 100, once per video (the site's own 95 % mark is not sent)
      var key = name + '.' + params.video_id + '.' + params.percent;
      if (params.percent % 25 || done[key]) return;
      done[key] = true;
    }
    push(name, params);
  }
  var NAMES = { SectionView: 'section_view', VideoProgress: 'video_progress', CTAClick: 'cta_click' }, next = window.HHBehaviour;
  if (typeof next === 'function') {
    window.HHBehaviour = function (name, params) {
      try { if (NAMES[name]) behaviour(NAMES[name], params || {}); } catch (e) {}
      return next.apply(this, arguments);
    };
  }

  /* returning_visitor: once per visit (session), never for a first-time visitor */
  if (window.HHT && window.HHT.returning()) {
    var KEY = 'hh_gtm_returning', session = window.HHT.session(), sent = null;
    try { sent = localStorage.getItem(KEY); localStorage.setItem(KEY, session); } catch (e) {}
    if (sent !== session) push('returning_visitor');
  }
})();

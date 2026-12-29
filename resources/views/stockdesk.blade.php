<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="StockDesk — a locally running Laravel and SQLite inventory demo.">
  <title>StockDesk | Portfolio Backend</title>
  <link rel="stylesheet" href="{{ asset('assets/stockdesk.css') }}">
  <script defer src="{{ asset('assets/stockdesk.js') }}"></script>
</head>
<body>
  <a class="skip" href="#main">Skip to dashboard</a>
  <div class="shell">
    <aside class="rail">
      <div class="brand"><span class="brand-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3 6h18v13H3zM3 10h18M9 6v4m6-4v4m-3 0v9" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span><span>StockDesk<small>ATLAS SUPPLY / DEMO</small></span></div>
      <p class="rail-label">OPERATIONS</p>
      <nav aria-label="Dashboard navigation">
        <a href="#overview" class="selected"><span>01</span> Overview</a>
        <a href="#inventory"><span>02</span> Inventory</a>
        <a href="#new-order"><span>03</span> Draft order</a>
        <a href="#orders"><span>04</span> Order history</a>
      </nav>
      <div class="rail-note"><span class="dot"></span> LOCAL DEMO<br><p>Real Laravel logic. Fictional business data. No payments or emails.</p></div>
      <div class="stack">PHP / LARAVEL<br>SQLITE / REST API</div>
    </aside>
    <main id="main">
      <header class="mast"><div><p class="eyebrow">PORTFOLIO PROJECT <span>/</span> BACKEND SYSTEM</p><h1>Stock control, simplified.</h1><p class="sub">A practical inventory workflow, powered by a real SQL database.</p></div><div class="status" id="connection"><span class="dot"></span> Connecting…</div></header>
      <section id="overview" aria-labelledby="overview-title">
        <div class="section-label"><h2 id="overview-title">Overview</h2><span class="muted">Live database snapshot</span></div>
        <div class="metrics">
          <article><span>Product lines</span><strong id="product-count">—</strong><small>Tracked SKUs</small></article>
          <article><span>Units available</span><strong id="unit-count">—</strong><small>Across inventory</small></article>
          <article><span>Low stock</span><strong id="low-count" class="amber">—</strong><small>5 units or less</small></article>
          <article class="dark-metric"><span>Draft order value</span><strong id="order-value">—</strong><small>Not revenue or payments</small></article>
        </div>
      </section>
      <div class="work-grid">
        <section class="panel" id="inventory" aria-labelledby="inventory-title">
          <div class="panel-head"><div><p class="eyebrow">PRODUCTS</p><h2 id="inventory-title">Inventory</h2></div><label class="search"><span class="sr-only">Filter products</span><input id="search" type="search" placeholder="Search products"></label></div>
          <div class="scroll-wrap"><table><thead><tr><th>Product / SKU</th><th>Unit price</th><th>Stock</th></tr></thead><tbody id="products"><tr><td colspan="3">Loading records…</td></tr></tbody></table></div>
          <footer class="panel-foot"><span class="legend"><span class="dot"></span> In stock <span class="dot amber-dot"></span> Low / sold out</span><span>Currency: MAD</span></footer>
        </section>
        <section class="panel order-panel" id="new-order" aria-labelledby="order-title">
          <div class="panel-head"><div><p class="eyebrow">SIMULATION</p><h2 id="order-title">New draft order</h2></div><span class="tag">NO PAYMENT</span></div>
          <form id="order-form">
            <label for="customer">Demo customer label</label>
            <input id="customer" maxlength="80" minlength="2" value="Demo customer" required autocomplete="off">
            <p class="hint">Use a fictitious label, not personal information.</p>
            <div id="lines"></div>
            <button class="outline add" id="add-line" type="button">+ Add product</button>
            <div class="total-row"><span>Estimated total</span><strong id="estimated-total">0.00 MAD</strong></div>
            <button id="submit" type="submit" class="primary" disabled>Create demo draft</button>
            <p id="feedback" role="status" aria-live="polite">Creates a local draft and adjusts stock. No checkout.</p>
          </form>
        </section>
      </div>
      <section id="orders" class="panel orders-panel" aria-labelledby="orders-title">
        <div class="panel-head"><div><p class="eyebrow">AUDIT HISTORY</p><h2 id="orders-title">Draft orders</h2></div><span class="tag" id="order-count">— records</span></div>
        <div class="scroll-wrap"><table><thead><tr><th>Reference</th><th>Demo customer</th><th>Units</th><th>Total</th><th>Status</th></tr></thead><tbody id="order-history"><tr><td colspan="5">Loading records…</td></tr></tbody></table></div>
      </section>
      <footer class="main-footer"><span>Independent portfolio demo by Ilyas Hadoiti • Laravel + SQL</span><span>Illustrative data · Local use only</span></footer>
    </main>
  </div>
</body>
</html>

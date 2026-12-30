<?php
declare(strict_types=1);
/**
 * Purpose: Order lookup page allowing buyers to locate orders by order number, email, or phone.
 */
$slug = (string) ($business['slug'] ?? '');
$csrf = $_SESSION['csrf_token'] ?? '';
ob_start();
?>
<section class="sf-section">
  <div class="sf-container" style="max-width:700px;">
    <span class="sf-eyebrow">Order tracking</span>
    <h1 class="sf-h2" style="margin-bottom:14px;">Find your order</h1>
    <form method="post" action="/<?= escape_html($slug) ?>/orders" class="sf-box" style="display:grid;gap:12px;margin-bottom:24px;">
      <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
      <label>Order number (e.g. MP-1A2B3C4D)<input type="text" name="order_number" class="sf-input" required></label>
      <label>Email or phone used at checkout<input type="text" name="contact" class="sf-input" required></label>
      <button type="submit" class="sf-btn sf-btn-primary">Look up order</button>
    </form>
    <?php if (!empty($error)): ?><div class="sf-box" style="color:#9f1239;"><?= escape_html((string) $error) ?></div><?php endif; ?>
    <?php if (!empty($orders)): ?>
      <div style="display:grid;gap:12px;">
        <?php foreach ($orders as $ord): ?>
          <a href="/<?= escape_html($slug) ?>/order/<?= escape_html((string) $ord['status_token']) ?>" class="sf-box" style="display:flex;justify-content:space-between;align-items:center;">
            <div><strong><?= escape_html((string) $ord['order_number']) ?></strong><div class="sf-muted" style="font-size:13px;"><?= escape_html(ucfirst((string) $ord['status'])) ?></div></div>
            <span class="sf-num" style="font-weight:700;"><?= escape_html(format_naira((int) $ord['total_kobo'])) ?> →</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';

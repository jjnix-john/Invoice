<?php
$itemsList = [
  ["sku"=>"SKU-001","name"=>"Ballpoint Pen Set (12pc)",         "price"=>  8.99],
  ["sku"=>"SKU-002","name"=>"A4 Notebook – Hardcover",          "price"=> 14.50],
  ["sku"=>"SKU-003","name"=>"Wireless Mouse",                   "price"=> 29.99],
  ["sku"=>"SKU-004","name"=>"USB-C Hub (7-in-1)",               "price"=> 45.00],
  ["sku"=>"SKU-005","name"=>"Mechanical Keyboard – TKL",        "price"=>119.00],
  ["sku"=>"SKU-006","name"=>"Monitor Stand – Bamboo",           "price"=> 38.50],
  ["sku"=>"SKU-007","name"=>"Cable Organizer Kit",              "price"=> 12.75],
  ["sku"=>"SKU-008","name"=>"Desk Lamp – LED Dimmable",         "price"=> 54.00],
  ["sku"=>"SKU-009","name"=>"Webcam 1080p HD",                  "price"=> 79.99],
  ["sku"=>"SKU-010","name"=>"Noise-Cancelling Headphones",      "price"=>199.00],
  ["sku"=>"SKU-011","name"=>"Laptop Sleeve 15\"",               "price"=> 22.00],
  ["sku"=>"SKU-012","name"=>"Ergonomic Wrist Rest",             "price"=> 17.50],
  ["sku"=>"SKU-013","name"=>"Sticky Notes – Assorted (8pk)",    "price"=>  6.25],
  ["sku"=>"SKU-014","name"=>"Whiteboard Markers (4pc)",         "price"=>  9.00],
  ["sku"=>"SKU-015","name"=>"File Folder – Hanging Set",        "price"=> 13.00],
  ["sku"=>"SKU-016","name"=>"Stapler – Heavy Duty",             "price"=> 24.99],
  ["sku"=>"SKU-017","name"=>"Paper Shredder – Micro Cut",       "price"=> 88.00],
  ["sku"=>"SKU-018","name"=>"Thermal Label Printer",            "price"=>145.00],
  ["sku"=>"SKU-019","name"=>"Portable Power Bank 20000mAh",     "price"=> 49.99],
  ["sku"=>"SKU-020","name"=>"Standing Desk Mat – Anti-Fatigue","price"=> 67.00],
];

$invoice = null;
$errors  = [];
$post    = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $post["name"]    = trim($_POST["name"]    ?? "");
  $post["address"] = trim($_POST["address"] ?? "");
  $post["phone"]   = trim($_POST["phone"]   ?? "");
  $post["email"]   = trim($_POST["email"]   ?? "");

  if (!$post["name"])    $errors[] = "Full name is required.";
  if (!$post["address"]) $errors[] = "Address is required.";
  if (!$post["phone"])   $errors[] = "Phone is required.";

  $items = [];
  $net   = 0;
  $skuMap = array_column($itemsList, null, "sku");

  foreach (($_POST["sku"] ?? []) as $i => $sku) {
    $qty = intval($_POST["qty"][$i] ?? 1);
    if ($qty < 1) $qty = 1;
    if (isset($skuMap[$sku])) {
      $p     = $skuMap[$sku];
      $total = $p["price"] * $qty;
      $net  += $total;
      $items[] = [
        "sku"  => $sku,
        "desc" => $p["name"],
        "qty"  => $qty,
        "unit" => $p["price"],
        "total"=> $total,
      ];
    }
  }
  if (empty($items)) $errors[] = "Add at least one item.";

  if (empty($errors)) {
    // Tax removed: Grand total equals net total
    $grand = $net; 
    $invoice = array_merge($post, [
      "number" => "INV-" . str_pad(rand(1,9999), 4, "0", STR_PAD_LEFT),
      "date"   => date("F j, Y"),
      "due"    => date("F j, Y", strtotime("+30 days")),
      "items"  => $items,
      "net"    => $net,
      "grand"  => $grand,
    ]);
  }
}

function e($v) { return htmlspecialchars($v ?? "", ENT_QUOTES); }
function fmt($n) { return number_format($n, 2); }

$jsItems = json_encode(array_map(fn($x) => [
  "sku"   => $x["sku"],
  "name"  => $x["name"],
  "price" => $x["price"],
], $itemsList));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Invoice Entry (No Tax)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="toast" id="toast">✓ Invoice generated successfully!</div>

<div class="overlay" id="overlay">
  <div class="inv-box">
    <?php if ($invoice): ?>
    <div class="inv-paper">
      <div class="inv-top">
        <div>
          <div class="inv-co-name">L2nnn Supply Co.</div>
          <div class="inv-co-sub">
            Mandaue City, Cebu<br>
            Hermag Village, Tabok<br>
            +1 (800) 639-8700 · billing@L2nnnsupply.com
          </div>
        </div>
        <div class="inv-heading">INVOICE</div>
      </div>

      <div class="inv-meta-grid">
        <div><div class="iml">Invoice No.</div><div class="imv"><?= e($invoice["number"]) ?></div></div>
        <div><div class="iml">Date Issued</div><div class="imv"><?= e($invoice["date"]) ?></div></div>
      </div>

      <div class="bill-lbl">Bill To</div>
      <div class="bill-name"><?= e($invoice["name"]) ?></div>
      <div class="bill-sub">
        <?= e($invoice["address"]) ?><br>
        <?= e($invoice["phone"]) ?>
        <?php if ($invoice["email"]): ?> · <?= e($invoice["email"]) ?><?php endif; ?>
      </div>

      <table class="inv-tbl">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Description</th>
            <th class="c">Qty</th>
            <th class="r">Unit Price</th>
            <th class="r">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($invoice["items"] as $it): ?>
          <tr>
            <td class="td-sku"><?= e($it["sku"]) ?></td>
            <td><?= e($it["desc"]) ?></td>
            <td class="c" style="font-weight:600"><?= intval($it["qty"]) ?></td>
            <td class="r">$<?= fmt($it["unit"]) ?></td>
            <td class="r" style="font-weight:600">$<?= fmt($it["total"]) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="grand-row">
            <td colspan="3"></td>
            <td class="tf-l">Total Amount</td>
            <td class="tf-v">$<?= fmt($invoice["grand"]) ?></td>
          </tr>
        </tfoot>
      </table>

      <div class="inv-footer">
        <div>Payment due within 30 days of issue date.<br>Late payments subject to a 10% surcharge.</div>
        <div style="text-align:right;flex-shrink:0">
          <div class="due-lbl">Payment Due</div>
          <div class="due-val"><?= e($invoice["due"]) ?></div>
        </div>
      </div>
    </div>
    <div class="inv-actions">
      <button class="btn-close-inv" onclick="closeInv()">← Back to Edit</button>
      <button class="btn-print" onclick="window.print()">🖨 Print / PDF</button>
    </div>
    <?php endif; ?>
  </div>
</div>

<header class="topbar">
  <div class="brand">
    <div class="brand-logo">L2N</div>
    <div class="brand-name">L2nnn <span>Invoice</span></div>
  </div>
  <div class="topbar-right">Sales Invoice Entry · No Tax Version</div>
</header>

<form method="POST" action="" id="mainForm" novalidate>
<div class="page">
  <div>
    <?php if (!empty($errors)): ?>
    <div class="err-box">
      <strong>⚠ Please fix the following:</strong>
      <?php foreach ($errors as $err): ?><span>• <?= htmlspecialchars($err, ENT_QUOTES) ?></span><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="section">
      <div class="section-head">
        <div class="sh-icon">👤</div>
        <div>
          <div class="sh-title">Bill To</div>
          <div class="sh-sub">Customer details for this invoice</div>
        </div>
      </div>
      <div class="section-body">
        <div class="field">
          <label>Full Name <span class="req">*</span></label>
          <input name="name" type="text" value="<?= e($post["name"] ?? "") ?>" placeholder="e.g. Maria Santos" class="<?= in_array("Full name is required.", $errors) ? 'has-err' : '' ?>">
        </div>
        <div class="row2">
          <div class="field">
            <label>Phone <span class="req">*</span></label>
            <input name="phone" type="tel" value="<?= e($post["phone"] ?? "") ?>" placeholder="(000) 000-0000" class="<?= in_array("Phone is required.", $errors) ? 'has-err' : '' ?>">
          </div>
          <div class="field">
            <label>Email</label>
            <input name="email" type="email" value="<?= e($post["email"] ?? "") ?>" placeholder="customer@email.com">
          </div>
        </div>
        <div class="field">
          <label>Address <span class="req">*</span></label>
          <input name="address" type="text" value="<?= e($post["address"] ?? "") ?>" placeholder="Street, City, State ZIP" class="<?= in_array("Address is required.", $errors) ? 'has-err' : '' ?>">
        </div>
      </div>
    </div>

    <div class="section">
      <div class="section-head">
        <div class="sh-icon">📦</div>
        <div>
          <div class="sh-title">Line Items</div>
          <div class="sh-sub">Select products and set quantities</div>
        </div>
      </div>
      <div class="section-body">
        <div class="items-wrap">
          <table id="itemsTable">
            <thead>
              <tr>
                <th style="min-width:220px">Product</th>
                <th style="width:80px;text-align:center">Qty</th>
                <th style="width:110px;text-align:right">Unit Price</th>
                <th style="width:110px;text-align:right">Amount</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="itemsBody">
              <?php
              $renderRows = (!empty($post) && !$invoice)
                ? array_map(null, $_POST["sku"] ?? [], $_POST["qty"] ?? [])
                : [["SKU-001", 1]];
              foreach ($renderRows as $row): 
                $rSku = $row[0]; $rQty = $row[1];
                $rItem = array_values(array_filter($itemsList, fn($x) => $x["sku"]===$rSku))[0] ?? $itemsList[0];
              ?>
              <tr>
                <td>
                  <select class="row-select" name="sku[]" onchange="rowChanged(this)">
                    <?php foreach ($itemsList as $item): ?>
                    <option value="<?= e($item["sku"]) ?>" data-price="<?= $item["price"] ?>" <?= $item["sku"]===$rSku ? "selected" : "" ?>>
                      <?= e($item["sku"]) ?> – <?= e($item["name"]) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td style="text-align:center">
                  <input class="row-qty" type="number" name="qty[]" value="<?= intval($rQty) ?>" min="1" oninput="rowChanged(this)">
                </td>
                <td class="r row-unit">$<?= fmt($rItem["price"]) ?></td>
                <td class="r row-total">$<?= fmt($rItem["price"] * $rQty) ?></td>
                <td style="text-align:center">
                  <button type="button" class="btn-del-row" onclick="delRow(this)" title="Remove">×</button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <button type="button" class="btn-add-row" onclick="addRow()">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add Line Item
        </button>
      </div>
    </div>
  </div>

  <div class="sidebar">
    <div class="sum-card">
      <div class="sum-head">
        <div class="sum-head-label">Order Summary</div>
        <div class="sum-inv-num"><?= $invoice ? e($invoice["number"]) : "—" ?></div>
      </div>
      <div class="sum-body">
        <ul class="sum-list" id="sumList"></ul>
        <hr class="sum-divider">
        <div class="sum-row grand"><span class="sl">Total</span><span class="sv" id="dGrand">$0.00</span></div>
      </div>
    </div>
    <button type="submit" class="btn-generate">Generate Invoice →</button>
    <button type="button" class="btn-reset" onclick="resetForm()">Reset Form</button>
  </div>
</div>
</form>

<script>
    const ITEMS = <?= $jsItems ?>;
    const SHOW_INVOICE = <?= $invoice ? 'true' : 'false' ?>;
</script>
<script src="script.js"></script>
</body>
</html>
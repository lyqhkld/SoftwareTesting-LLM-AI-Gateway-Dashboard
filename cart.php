<?php
require __DIR__ . '/includes/data.php';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'confirm'
) {
    unset($_SESSION['cart'], $_SESSION['batch']);
    setcookie('had_cart', '', time() - 3600, '/');   // order done, remove marker

    header('Location: model.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$batch = !empty($_SESSION['batch']);
$t = cart_totals($MODELS, $cart, $batch);

$netSubtotal = $t['subtotal'] - $t['discount'];

$cartItems = [];
$sessionLost = empty($cartItems) && ($_COOKIE['had_cart'] ?? '') === '1';

foreach ($cart as $id => $qty) {
    if (!isset($MODELS[$id]) || $qty < 1) {
        continue;
    }

    $model = $MODELS[$id];
    $priceSen = (int) round($model['price'] * 100);
    $originalAmount = $priceSen * $qty;

    $promotedPrice = $batch
        ? (int) round($priceSen * (1 - BATCH_DISCOUNT))
        : $priceSen;

    $displayAmount = $batch
        ? $originalAmount - (int) round(
            $originalAmount * BATCH_DISCOUNT
        )
        : $originalAmount;

    $cartItems[] = [
        'id' => $id,
        'name' => $model['name'],
        'provider' => $model['provider'],
        'image' => $model['image'] ?? '',
        'qty' => $qty,
        'price' => $priceSen,
        'promoted_price' => $promotedPrice,
        'amount' => $displayAmount,
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cart - LLM AI Gateway</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <h1>LLM AI Gateway</h1>
            <p>Monthly plans for 8 AI models</p>
        </div>
    </header>

    <main class="container cart-container">
        <section class="panel cart-panel" aria-labelledby="cart-heading">
            <div class="cart-page-heading">
                <h2 id="cart-heading">Shopping cart</h2>

                <?php if ($batch && !empty($cartItems)): ?>
                    <span class="batch-applied" id="batch-applied">
                        <span class="batch-check" aria-hidden="true">&#10003;</span>50% batch discount applied
                    </span>
                <?php endif; ?>
            </div>

            <?php if (empty($cartItems)): ?>
                <p class="empty-cart" id="empty-msg">
                    <?php if ($sessionLost): ?>
                        Your session has expired and your cart was lost. Please add your items again.
                    <?php else: ?>
                        Your cart is empty. Add some models to get started.
                    <?php endif; ?>
                </p>
                
                <div class="actions">
                    <a class="btn" id="continue-btn" href="model.php">Add items</a>
                </div>

            <?php else: ?>
                <div class="table-wrap">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th scope="col" class="cart-image-column">Image</th>
                                <th scope="col">Model</th>
                                <th scope="col" class="num">Price per month</th>
                                <th scope="col" class="num">Quantity (months)</th>
                                <th scope="col" class="num">Amount</th>
                            </tr>
                        </thead>

                        <tbody id="cart-body">
                            <?php foreach ($cartItems as $item): ?>
                                <tr>
                                    <td class="cart-image-cell">
                                        <div class="cart-image-frame">
                                            <?php if ($item['image'] !== ''): ?>
                                                <img src="<?= h($item['image']) ?>" alt="<?= h($item['name']) ?>" class="cart-model-image" decoding="async">
                                            <?php else: ?>
                                                <span class="cart-image-placeholder"> <?= h(substr($item['name'], 0, 1)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="cart-model-name"><?= h($item['name']) ?></span>
                                        <span class="cart-model-provider"><?= h($item['provider']) ?></span>
                                    </td>

                                    <td class="num">
                                        <?php if ($batch): ?>
                                            <div class="cart-price-stack">
                                                <del class="cart-original-price">RM<?= num($item['price']) ?></del>
                                                <span class="cart-promoted-price">RM<?= num($item['promoted_price']) ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span class="cart-standard-price">RM<?= num($item['price']) ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="num cart-quantity"><?= h($item['qty']) ?></td>
                                    <td class="num"><span class="cart-line-amount">RM<?= num($item['amount']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="cart-summary">
                    <table class="cart-summary-table" aria-label="Cart totals">
                        <tbody>
                            <tr class="summary-subtotal-row">
                                <th scope="row">Subtotal</th>
                                <td class="num" id="subtotal">RM<?= num($netSubtotal) ?></td>
                            </tr>

                            <tr class="summary-sst">
                                <th scope="row">SST (6%)</th>
                                <td class="num" id="sst">RM<?= num($t['sst']) ?></td>
                            </tr>

                            <tr class="summary-grand-row">
                                <th scope="row">Total Amount</th>
                                <td class="num">RM<span id="cart-total"><?= num($t['total']) ?></span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="actions split cart-actions">
                    <a class="btn secondary" id="continue-btn" href="model.php">Continue shopping</a>

                    <form method="post" action="cart.php" onsubmit="alert('Thank you for ordering!');">
                        <input type="hidden" name="action" value="confirm">

                        <button type="submit" id="confirm-btn">Confirm order</button>
                    </form>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="footer">
        <p>&copy; 2026 Esther Ling Ee Qian (104381903) | SWE30009 Software Testing and Reliability</p>
    </footer>
</body>
</html>
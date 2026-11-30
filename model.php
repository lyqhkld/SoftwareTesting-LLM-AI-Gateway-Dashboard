<?php
require __DIR__ . '/includes/data.php';

$error = '';
$batch = !empty($_SESSION['batch']);
$input = $_SESSION['cart'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $batch = isset($_POST['batch']);
    $newCart = [];
    $input = [];

    $safeSubtotal = intdiv(PHP_INT_MAX, 106);
    $runningSubtotal = 0;

    foreach ($MODELS as $id => $m) {
        $raw = $_POST["qty_$id"] ?? '';

        if (!is_string($raw)) {
            $raw = 'invalid';
        }

        $raw = trim($raw);
        $input[$id] = $raw;

        if ($raw === '' || $error !== '') {
            continue;
        }

        if (!ctype_digit($raw)) {
            $error = "Quantity for {$m['name']} must be a whole number.";
            continue;
        }

        $normalized = ltrim($raw, '0');

        if ($normalized === '') {
            $normalized = '0';
        }

        $qty = filter_var(
            $normalized,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]]
        );

        if ($qty === false || $qty > MAX_QTY) {
            $error = "Quantity for {$m['name']} must be between 0 and " . MAX_QTY . " months.";
            continue;
        }

        $priceSen = (int) round($m['price'] * 100);

        if (
            $priceSen <= 0
            || $qty > intdiv(
                $safeSubtotal - $runningSubtotal,
                $priceSen
            )
        ) {
            $error = "The selected quantities are too large.";

            continue;
        }

        $runningSubtotal += $priceSen * $qty;

        if ($qty > 0) {
            $newCart[$id] = $qty;
        }
    }

    if ($error === '') {
        $_SESSION['cart']  = $newCart;
        $_SESSION['batch'] = $batch;

        // marker cookie: lets cart.php tell "session lost" from "new visitor"
        if (!empty($newCart)) {
            setcookie('had_cart', '1', time() + 86400, '/');
        } else {
            setcookie('had_cart', '', time() - 3600, '/');
        }

        header('Location: cart.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Models - LLM AI Gateway</title>
    <link rel="stylesheet" href="assets/styles.css">
    <script src="assets/script.js" defer></script>
</head>

<body>
    <header class="topbar">
        <div class="topbar-inner">
            <h1>LLM AI Gateway</h1>
            <p>Monthly plans for 8 AI models</p>
        </div>
    </header>

    <main class="container models-container">
        <section class="panel models-panel" aria-labelledby="models-heading">
            <div class="models-page-heading">
            <div>
                <h2 id="models-heading">LLM Model Menu</h2>

                <p class="hint">
                    Select your models and choose your subscription duration.
                </p>
            </div>
        </div>

            <form method="post" action="model.php" novalidate>
                <div class="catalog-toolbar">
                <label class="switch" for="batch-toggle">
                    <input type="checkbox" id="batch-toggle" name="batch" <?= $batch ? 'checked' : '' ?>>

                    <span class="track" aria-hidden="true"></span>

                    <span class="switch-text">Use Batch API <span class="switch-divider">-</span><span class="switch-saving">Save 50% on all models</span></span>
                </label>
                </div>

                <div class="models-grid">
                    <?php foreach ($MODELS as $id => $m): ?>
                        <article class="model-card" aria-labelledby="model-name-<?= $id ?>">
                            <div class="model-card-image">
                                <img src="<?= h($m['image']) ?>" alt="<?= h($m['name']) ?>" loading="lazy" decoding="async">
                            </div>

                            <div class="model-card-content">
                                <div class="model-card-provider">
                                    <span class="provider p<?= $id % 4 ?>">
                                        <?= h($m['provider']) ?>
                                    </span>
                                </div>

                                <h3 class="model-card-title" id="model-name-<?= $id ?>">
                                    <?= h($m['name']) ?>
                                </h3>

                                <p class="model-card-description">
                                    <?= h($m['desc']) ?>
                                </p>

                                <div class="model-card-price<?= $batch ? ' is-discounted' : '' ?>" data-price="<?= h(number_format($m['price'], 2, '.', '')) ?>">
                                    <span class="standard-price">
                                        <span class="price-currency">RM</span>

                                        <span class="price-value">
                                            <?= number_format(
                                                $m['price'],
                                                2,
                                                '.',
                                                ''
                                            ) ?>
                                        </span>
                                    </span>

                                    <span class="discount-price" <?= $batch ? '' : 'hidden' ?>>
                                        <span class="discount-currency">RM</span>

                                        <span class="discount-value">
                                            <?= number_format(
                                                $m['price'] * 0.5,
                                                2,
                                                '.',
                                                ''
                                            ) ?>
                                        </span>
                                    </span>

                                    <span class="price-period">/ month</span>

                                    <span class="price-discount-badge" <?= $batch ? '' : 'hidden' ?>>50% OFF</span>
                                </div>

                                <div class="model-card-quantity">
                                    <label for="qty-<?= $id ?>">Quantity <span>(months)</span></label>

                                    <input type="number" id="qty-<?= $id ?>" name="qty_<?= $id ?>" value="<?= h($input[$id] ?? '') ?>" min="0" max="<?= MAX_QTY ?>" step="1" placeholder="0" aria-label="Quantity in months for <?= h($m['name']) ?>">                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <p id="error-msg" role="alert"><?= h($error) ?></p>

                <div class="actions catalog-actions">
                    <button type="submit" id="calc-btn">
                        <span>Calculate Usage</span>
                        <span class="button-arrow" aria-hidden="true">→</span>
                    </button>
                </div>
            </form>
        </section>
    </main>

    <footer class="footer">
        <p>&copy; 2026 Esther Ling Ee Qian (104381903) | SWE30009 Software Testing and Reliability</p>
    </footer>
</body>
</html>
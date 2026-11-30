"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const batchToggle = document.getElementById("batch-toggle");

    const priceBlocks = document.querySelectorAll(
        ".model-card-price[data-price]"
    );

    // The cart page does not contain the model price controls.
    if (!batchToggle || priceBlocks.length === 0) {
        return;
    }

    function updateDisplayedPrices() {
        const batchEnabled = batchToggle.checked;

        priceBlocks.forEach((block) => {
            const originalPrice = Number(block.dataset.price);

            const discountPrice = block.querySelector(".discount-price");
            const discountValue = block.querySelector(".discount-value");
            const discountBadge = block.querySelector(
                ".price-discount-badge"
            );

            if (
                !Number.isFinite(originalPrice) ||
                !discountPrice ||
                !discountValue ||
                !discountBadge
            ) {
                return;
            }

            discountValue.textContent = (originalPrice * 0.5).toFixed(2);

            block.classList.toggle("is-discounted", batchEnabled);

            discountPrice.hidden = !batchEnabled;
            discountBadge.hidden = !batchEnabled;
        });
    }

    batchToggle.addEventListener("change", updateDisplayedPrices);

    // Match the initial prices to the PHP-restored checkbox state.
    updateDisplayedPrices();

    // Also synchronize when returning using browser back/forward.
    window.addEventListener("pageshow", updateDisplayedPrices);
});
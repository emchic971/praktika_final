(() => {
    "use strict";

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? "";
    const moneyFormatter = new Intl.NumberFormat("ru-RU", {
        style: "currency",
        currency: "RUB",
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    });

    const formatMoney = (value) => moneyFormatter.format(Number(value) || 0);

    const plural = (count, one, few, many) => {
        const abs = Math.abs(Number(count)) % 100;
        const last = abs % 10;
        if (abs > 10 && abs < 20) return many;
        if (last > 1 && last < 5) return few;
        if (last === 1) return one;
        return many;
    };

    const updateCartBadge = (count) => {
        document.querySelectorAll("[data-cart-count]").forEach((badge) => {
            badge.textContent = String(count);
            badge.dataset.empty = count === 0 ? "true" : "false";
        });
    };

    const showToast = (message, type = "error") => {
        let stack = document.querySelector("[data-toasts]");
        if (!stack) {
            stack = document.createElement("div");
            stack.className = "toast-stack";
            stack.dataset.toasts = "";
            stack.setAttribute("aria-live", "polite");
            document.body.appendChild(stack);
        }
        const toast = document.createElement("div");
        toast.className = `toast toast--${type}`;
        toast.setAttribute("role", type === "error" ? "alert" : "status");
        const text = document.createElement("span");
        text.textContent = message;
        const close = document.createElement("button");
        close.type = "button";
        close.className = "toast__close";
        close.setAttribute("aria-label", "Закрыть уведомление");
        close.textContent = "×";
        close.addEventListener("click", () => toast.remove());
        toast.append(text, close);
        stack.appendChild(toast);
        window.setTimeout(() => toast.remove(), 8000);
    };

    /* ---------- Мобильное меню ---------- */

    const navToggle = document.querySelector("[data-nav-toggle]");
    const mainNav = document.getElementById("main-nav");

    if (navToggle && mainNav) {
        navToggle.addEventListener("click", () => {
            const isOpen = mainNav.classList.toggle("is-open");
            navToggle.setAttribute("aria-expanded", String(isOpen));
        });
    }

    /* ---------- Уведомления ---------- */

    document.querySelectorAll("[data-toast-close]").forEach((button) => {
        button.addEventListener("click", () => button.closest(".toast")?.remove());
    });

    window.setTimeout(() => {
        document.querySelectorAll(".toast").forEach((toast) => toast.remove());
    }, 8000);

    /* ---------- Подтверждение опасных действий ---------- */

    document.querySelectorAll("form[data-confirm]").forEach((form) => {
        form.addEventListener("submit", (event) => {
            const message = form.dataset.confirm || "Подтвердить действие?";
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    /* ---------- Автоотправка фильтров ---------- */

    document.querySelectorAll("[data-auto-submit]").forEach((select) => {
        select.addEventListener("change", () => {
            select.form?.requestSubmit();
        });
    });

    /* ---------- Зависимость подкатегорий от категории ---------- */

    const categorySelect = document.querySelector("[data-filter-category]");
    const subcategorySelect = document.querySelector("[data-filter-subcategory]");

    if (categorySelect && subcategorySelect) {
        const filterSubcategories = () => {
            const selectedCategory = categorySelect.value;
            let selectedStillVisible = false;

            Array.from(subcategorySelect.options).forEach((option) => {
                if (!option.value) return;
                const visible = !selectedCategory || option.dataset.category === selectedCategory;
                option.hidden = !visible;
                option.disabled = !visible;
                if (visible && option.selected) selectedStillVisible = true;
            });

            if (!selectedStillVisible) {
                subcategorySelect.value = "";
            }
        };

        filterSubcategories();
        categorySelect.addEventListener("change", filterSubcategories);
    }

    /* ---------- Карточка товара: размер, количество, сумма ---------- */

    const buyForm = document.querySelector("[data-buy-form]");

    if (buyForm) {
        const qtyInput = buyForm.querySelector("[data-qty-input]");
        const totalNode = buyForm.querySelector("[data-buy-total]");
        const sizeRadios = buyForm.querySelectorAll('input[name="stock_item_id"]');

        const getPrice = () => {
            const priceNode = document.querySelector(".product-price");
            if (!priceNode) return 0;
            const digits = priceNode.textContent.replace(/[^\d,]/g, "").replace(",", ".");
            return Number.parseFloat(digits) || 0;
        };

        const selectedQuantity = () => {
            const checked = buyForm.querySelector('input[name="stock_item_id"]:checked');
            return Number.parseInt(checked?.dataset.quantity ?? "1", 10) || 1;
        };

        const refreshTotal = () => {
            const quantity = Math.max(Number.parseInt(qtyInput?.value ?? "1", 10) || 1, 1);
            if (totalNode) totalNode.textContent = formatMoney(getPrice() * quantity);
        };

        const refreshLimit = () => {
            if (!qtyInput) return;
            const limit = selectedQuantity();
            qtyInput.max = String(limit);
            if (Number.parseInt(qtyInput.value, 10) > limit) qtyInput.value = String(limit);
            refreshTotal();
        };

        sizeRadios.forEach((radio) => radio.addEventListener("change", refreshLimit));

        buyForm.querySelectorAll("[data-qty-step]").forEach((button) => {
            button.addEventListener("click", () => {
                if (!qtyInput) return;
                const step = Number.parseInt(button.dataset.qtyStep ?? "1", 10);
                const limit = selectedQuantity();
                const next = Math.min(Math.max((Number.parseInt(qtyInput.value, 10) || 1) + step, 1), limit);
                qtyInput.value = String(next);
                refreshTotal();
            });
        });

        qtyInput?.addEventListener("input", () => {
            const limit = selectedQuantity();
            const value = Number.parseInt(qtyInput.value, 10) || 1;
            if (value > limit) qtyInput.value = String(limit);
            refreshTotal();
        });

        refreshLimit();
    }

    /* ---------- Корзина ---------- */

    const cartList = document.querySelector(".cart-list");

    if (cartList) {
        const updateCartTotals = (total, count) => {
            document.querySelectorAll("[data-cart-total]").forEach((node) => {
                node.textContent = formatMoney(total);
            });
            updateCartBadge(count);
            document.querySelectorAll("[data-cart-pairs]").forEach((node) => {
                node.textContent = `${count} ${plural(count, "пара", "пары", "пар")}`;
            });
            document.querySelectorAll("[data-cart-pairs-head]").forEach((node) => {
                node.textContent = `${count} ${plural(count, "пара", "пары", "пар")}`;
            });
        };

        const sendCartRequest = async (url, stockItemId, quantity) => {
            const response = await fetch(url, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({ stock_item_id: Number(stockItemId), quantity: Number(quantity) }),
            });

            if (!response.ok) {
                throw new Error("Не удалось обновить корзину. Обновите страницу и попробуйте снова.");
            }

            return response.json();
        };

        const setRowLoading = (row, loading) => {
            row.querySelectorAll("button, input").forEach((control) => {
                control.disabled = loading;
            });
        };

        const updateQuantity = async (row, quantity) => {
            const stockItemId = row.dataset.stockItem;
            const input = row.querySelector("[data-cart-qty]");
            const max = Number.parseInt(input?.max ?? "99", 10) || 99;
            const next = Math.min(Math.max(Number.parseInt(quantity, 10) || 1, 1), max);

            if (input) input.value = String(next);
            setRowLoading(row, true);

            try {
                const payload = await sendCartRequest("/cart/update", stockItemId, next);
                if (payload.removed) {
                    row.remove();
                } else {
                    const lineTotal = row.querySelector("[data-line-total]");
                    if (lineTotal) lineTotal.textContent = formatMoney(payload.line_total);
                }
                updateCartTotals(payload.total, payload.cart_count);

                if (!cartList.querySelector("[data-cart-row]")) {
                    window.location.reload();
                }
            } catch (error) {
                showToast(error.message);
                window.location.reload();
            } finally {
                setRowLoading(row, false);
            }
        };

        cartList.querySelectorAll("[data-cart-step]").forEach((button) => {
            button.addEventListener("click", () => {
                const row = button.closest("[data-cart-row]");
                const input = row?.querySelector("[data-cart-qty]");
                if (!row || !input) return;
                const step = Number.parseInt(button.dataset.cartStep ?? "1", 10);
                updateQuantity(row, (Number.parseInt(input.value, 10) || 1) + step);
            });
        });

        cartList.querySelectorAll("[data-cart-qty]").forEach((input) => {
            input.addEventListener("change", () => {
                const row = input.closest("[data-cart-row]");
                if (row) updateQuantity(row, input.value);
            });
        });

        cartList.querySelectorAll("[data-cart-remove]").forEach((button) => {
            button.addEventListener("click", async () => {
                const row = button.closest("[data-cart-row]");
                if (!row) return;

                setRowLoading(row, true);
                try {
                    const payload = await sendCartRequest("/cart/remove", row.dataset.stockItem, 0);
                    row.remove();
                    updateCartTotals(payload.total, payload.cart_count);
                    if (!cartList.querySelector("[data-cart-row]")) {
                        window.location.reload();
                    }
                } catch (error) {
                    showToast(error.message);
                    window.location.reload();
                }
            });
        });
    }

    /* ---------- Форма заказа для сотрудника ---------- */

    const orderForm = document.querySelector("[data-order-form]");

    if (orderForm) {
        const editor = orderForm.querySelector("[data-order-items]");
        const totalNode = orderForm.querySelector("[data-order-total]");
        const addButton = orderForm.querySelector("[data-add-order-item]");
        const productsUrl = orderForm.dataset.productsUrl;
        let products = [];
        let rowCounter = 0;

        const parseInitialItems = () => {
            try {
                const parsed = JSON.parse(orderForm.dataset.initial || "[]");
                return Array.isArray(parsed) ? parsed : Object.values(parsed);
            } catch {
                return [];
            }
        };

        const findStockItem = (stockItemId) => {
            for (const product of products) {
                const size = product.sizes.find(
                    (item) => Number(item.stock_item_id) === Number(stockItemId)
                );
                if (size) return { product, size };
            }
            return null;
        };

        const createRow = (initial = {}) => {
            rowCounter += 1;
            const row = document.createElement("div");
            row.className = "order-item-row";
            row.dataset.rowId = String(rowCounter);

            row.innerHTML = `
                <label class="field">
                    <span class="field__label">Товар</span>
                    <select data-product></select>
                </label>
                <label class="field">
                    <span class="field__label">Размер</span>
                    <select data-size></select>
                </label>
                <label class="field">
                    <span class="field__label">Кол-во</span>
                    <input type="number" min="1" max="999" value="1" data-qty inputmode="numeric">
                </label>
                <div class="order-item-row__sum" data-row-sum></div>
                <button type="button" class="order-item-row__remove" data-remove-row aria-label="Удалить позицию">×</button>
                <div class="order-item-row__stock" data-stock-info></div>
            `;

            const productSelect = row.querySelector("[data-product]");
            const sizeSelect = row.querySelector("[data-size]");
            const qtyInput = row.querySelector("[data-qty]");
            const hiddenItem = document.createElement("input");
            hiddenItem.type = "hidden";
            hiddenItem.dataset.itemId = "";
            row.appendChild(hiddenItem);

            productSelect.innerHTML =
                '<option value="">Выберите модель</option>' +
                products
                    .map(
                        (product) =>
                            `<option value="${product.id}">${product.name} — ${formatMoney(product.price)}</option>`
                    )
                    .join("");

            const refreshRow = () => {
                const product = products.find(
                    (item) => Number(item.id) === Number(productSelect.value)
                );
                const quantity = Math.max(Number.parseInt(qtyInput.value, 10) || 1, 1);
                const price = product ? Number(product.price) : 0;
                row.querySelector("[data-row-sum]").textContent = formatMoney(price * quantity);

                const selectedSize = product?.sizes.find(
                    (size) => Number(size.stock_item_id) === Number(sizeSelect.value)
                );

                const stockInfo = row.querySelector("[data-stock-info]");
                if (selectedSize) {
                    stockInfo.textContent = `Доступно на складе: ${selectedSize.quantity} шт.`;
                } else if (product) {
                    stockInfo.textContent = "Выберите размер";
                } else {
                    stockInfo.textContent = "";
                }

                refreshTotal();
            };

            const fillSizes = () => {
                const product = products.find(
                    (item) => Number(item.id) === Number(productSelect.value)
                );
                const previousSize = sizeSelect.value;
                sizeSelect.innerHTML = '<option value="">Размер</option>';

                if (product) {
                    product.sizes.forEach((size) => {
                        const option = document.createElement("option");
                        option.value = String(size.stock_item_id);
                        option.textContent = `${size.label} (${size.quantity} шт.)`;
                        option.disabled = Number(size.quantity) < 1;
                        sizeSelect.appendChild(option);
                    });

                    const firstAvailable = product.sizes.find((size) => Number(size.quantity) > 0);
                    if (firstAvailable) {
                        sizeSelect.value = String(
                            product.sizes.some(
                                (size) => String(size.stock_item_id) === String(previousSize)
                            )
                                ? previousSize
                                : firstAvailable.stock_item_id
                        );
                    }
                }

                refreshRow();
            };

            productSelect.addEventListener("change", fillSizes);
            sizeSelect.addEventListener("change", refreshRow);
            qtyInput.addEventListener("input", refreshRow);
            row.querySelector("[data-remove-row]").addEventListener("click", () => {
                row.remove();
                reindexRows();
                refreshTotal();
            });

            editor.appendChild(row);

            if (initial.stock_item_id) {
                const found = findStockItem(initial.stock_item_id);
                if (found) {
                    productSelect.value = String(found.product.id);
                    fillSizes();
                    sizeSelect.value = String(initial.stock_item_id);
                }
                if (initial.item_id) hiddenItem.value = String(initial.item_id);
                qtyInput.value = String(initial.quantity || 1);
            } else if (products.length > 0) {
                productSelect.value = String(products[0].id);
                fillSizes();
            }

            refreshRow();
            return row;
        };

        const reindexRows = () => {
            editor.querySelectorAll(".order-item-row").forEach((row, index) => {
                const product = row.querySelector("[data-product]");
                const size = row.querySelector("[data-size]");
                const qty = row.querySelector("[data-qty]");
                const itemId = row.querySelector("[data-item-id]");

                product.removeAttribute("name");
                size.name = `items[${index}][stock_item_id]`;
                qty.name = `items[${index}][quantity]`;
                if (itemId) itemId.name = `items[${index}][item_id]`;            });
        };

        // Размер и товар отправляются одним значением stock_item_id,
        // поэтому select товара не должен иметь name.
        const refreshTotal = () => {
            let total = 0;
            editor.querySelectorAll(".order-item-row").forEach((row) => {
                const productSelect = row.querySelector("[data-product]");
                const qty = Number.parseInt(row.querySelector("[data-qty]").value, 10) || 1;
                const product = products.find(
                    (item) => Number(item.id) === Number(productSelect.value)
                );
                if (product) total += Number(product.price) * qty;
            });
            if (totalNode) totalNode.textContent = formatMoney(total);
        };

        const addRow = (initial = {}) => {
            createRow(initial);
            reindexRows();
            refreshTotal();
        };

        addButton?.addEventListener("click", () => addRow());

        orderForm.querySelector("[data-customer-select]")?.addEventListener("change", (event) => {
            const option = event.target.selectedOptions[0];
            if (!option || !option.value) return;
            const setValue = (selector, value) => {
                const input = orderForm.querySelector(selector);
                if (input) input.value = value ?? "";
            };
            setValue("[data-customer-last]", option.dataset.last);
            setValue("[data-customer-first]", option.dataset.first);
            setValue("[data-customer-middle]", option.dataset.middle);
        });

        orderForm.addEventListener("submit", (event) => {
            const rows = editor.querySelectorAll(".order-item-row");
            let hasItems = false;

            rows.forEach((row) => {
                const size = row.querySelector("[data-size]");
                if (size && size.value) hasItems = true;
            });

            if (!hasItems) {
                event.preventDefault();
                showToast("Добавьте хотя бы одну товарную позицию с размером.");
            }
        });

        fetch(productsUrl, { headers: { Accept: "application/json" } })
            .then((response) => {
                if (!response.ok) throw new Error("Не удалось загрузить товары.");
                return response.json();
            })
            .then((data) => {
                products = Array.isArray(data) ? data : [];
                const initialItems = parseInitialItems();
                editor.innerHTML = "";

                if (initialItems.length > 0) {
                    initialItems.forEach((item) => addRow(item));
                } else {
                    addRow();
                }
            })
            .catch((error) => {
                editor.innerHTML = `<div class="alert alert--error">${error.message} Обновите страницу.</div>`;
            });
    }
})();

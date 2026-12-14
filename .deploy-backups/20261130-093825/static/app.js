// Номер счётчика Метрики приходит с сервера (window.SHOP, см. views/footer.html).
function metricaId() {
    return window.SHOP && window.SHOP.metricaId;
}

// «21800» -> «21 800»; формат совпадает с серверным (Util::formatPrice).
function formatPrice(value) {
    return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, " ");
}

// Данные строки таблицы конфигураций из её data-атрибутов (экранирует сервер, здесь строки только читаются).
function readConfigRow(row) {
    return {
        price: row.getAttribute("data-price") || "",
        mode: (row.getAttribute("data-mode") || "").trim(),
        diameter: (row.getAttribute("data-diameter") || "").trim(),
        sku: row.getAttribute("data-sku") || "",
        rotation: (row.getAttribute("data-rotation") || "").trim(),
        name: row.getAttribute("data-name") || ""
    };
}

// «130 мм, правое вращение»: подпись выбранной конфигурации.
function configLabel(config) {
    var parts = [];
    if (config.diameter !== "") {
        parts.push(config.diameter + " мм");
    }
    if (config.mode !== "") {
        parts.push(config.mode);
    }
    return parts.join(", ");
}

function reachGoal(goal, params) {
    try {
        ym(metricaId(), "reachGoal", goal, params);
    } catch (error) {
        console.error(error);
    }
}

function updateImgSrc() {
    var ATTRIBUTE = "img-defer";
    var imgDefer = document.getElementsByClassName(ATTRIBUTE);
    for (var i = 0; i < imgDefer.length; i++) {
        if (window.getComputedStyle(imgDefer[i], null).display !== "none") {
            if (imgDefer[i].getAttribute(ATTRIBUTE)) {
                var deferDest = imgDefer[i].getAttribute("defer-dest");
                switch (deferDest) {
                    case "backgroundImage":
                        imgDefer[i].setAttribute("style", 'background-image:url(' + imgDefer[i].getAttribute(ATTRIBUTE) + ');');
                        break;
                    case "poster":
                        imgDefer[i].setAttribute("poster", imgDefer[i].getAttribute(ATTRIBUTE));
                        break;
                }
            }
        }
    }
}

// preloadImages выключен: Swiper иначе сам скачивает src каждой картинки (PNG), минуя <picture> с WebP
// и loading="lazy", и на телефоне карусели тянут лишние ~1 МБ.
function initProductPageCarousel() {
    new Swiper(".product-container", {
        preloadImages: false,
        updateOnImagesReady: false,
        navigation: {
            nextEl: ".product-button-next",
            prevEl: ".product-button-prev",
        },
        loop: true
    });
}

function initReviewCarousel() {
    new Swiper(".review-container", {
        preloadImages: false,
        updateOnImagesReady: false,
        slidesPerView: 2,
        spaceBetween: 30,
        slidesPerGroup: 2,
        loop: true,
        loopFillGroupWithBlank: true,
        navigation: {
            nextEl: ".review-button-next",
            prevEl: ".review-button-prev",
        },
    });
}

function initPlayer() {
    if (!document.getElementById("video")) return;
    var player = new Plyr("#video", {
        controls: ["play-large", "play", "progress", "current-time", "mute", "volume", "fullscreen"],
        captions: {
            active: true
        }
    });
    window.player = player;
}

function initTopButton() {
    var buttons = document.getElementsByClassName("button-scroll-top");
    for (var i = 0; i < buttons.length; i++) {
        buttons[i].addEventListener("click", function () {
            document.body.scrollTop = 0;
            document.documentElement.scrollTop = 0;
        });
    }
    if (!buttons.length) return;
    window.addEventListener("scroll", function () {
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].style.opacity = document.body.scrollTop > 250 || document.documentElement.scrollTop > 250 ? 1 : 0
        }
    }, { passive: true });
}

// Адрес страницы отражает выбранную конфигурацию: ?name=...&d=...&mod=...
function updateConfigUrl(row) {
    var name = new URLSearchParams(window.location.search).get("name");
    var diameter = row.getAttribute("data-d");
    var mod = row.getAttribute("data-mod");
    if (!name || !diameter || !window.history || !history.replaceState) {
        return;
    }
    var query = "?name=" + encodeURIComponent(name) + "&d=" + encodeURIComponent(diameter);
    if (mod && mod !== "base") {
        query += "&mod=" + encodeURIComponent(mod);
    }
    history.replaceState(null, "", query);
}

// Позиция для e-commerce Метрики по выбранной строке таблицы конфигураций.
function getSelectedProductItem(button) {
    var row = document.querySelector("#productConfigTable tbody tr.table-active");
    if (!row) {
        return null;
    }
    var config = readConfigRow(row);
    return {
        id: config.sku,
        name: config.name,
        price: Number(config.price),
        brand: button.getAttribute("data-brand"),
        category: button.getAttribute("data-category"),
        variant: configLabel(config),
        quantity: 1
    };
}

function initEcommerce() {
    var orderOpenButton = document.getElementById("orderOpenButton");
    if (!orderOpenButton) return;
    orderOpenButton.addEventListener("click", function () {
        var item = getSelectedProductItem(orderOpenButton);
        if (!item) return;
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ ecommerce: { currencyCode: "RUB", add: { products: [item] } } });
        if (typeof gtag === "function") {
            gtag("event", "begin_checkout", {
                currency: "RUB",
                value: item.price,
                items: [{ item_id: item.id, item_name: item.name, price: item.price, item_brand: item.brand, item_category: item.category, item_variant: item.variant, quantity: 1 }]
            });
        }
    });
}

function initContactGoals() {
    document.addEventListener("click", function (event) {
        var link = event.target.closest ? event.target.closest("a[href]") : null;
        if (!link) return;
        var href = link.getAttribute("href");
        if (href.indexOf("tel:") === 0) {
            reachGoal("PhoneClick");
        } else if (href.indexOf("mailto:") === 0) {
            reachGoal("EmailClick");
        }
    });
}

function initProductConfig() {
    var productConfigRows = document.querySelectorAll("#productConfigTable tbody tr");
    var productPriceLabel = document.getElementById("productPriceLabel");
    var productConfigDropdown = document.getElementById("productConfigDropdown");
    var modalOrderProduct = document.getElementById("modalOrderProduct");
    var modalOrderPrice = document.getElementById("modalOrderPrice");
    var modalOrderConfigCode = document.getElementById("modalOrderConfigCode");
    var modalOrderConfigMode = document.getElementById("modalOrderConfigMode");
    var modalOrderConfigPrice = document.getElementById("modalOrderConfigPrice");
    var modalOrderTitle = document.getElementById("modalOrderTitle");
    var productTitleDiameter = document.getElementById("productTitleDiameter");

    for (var i = 0; i < productConfigRows.length; i++) {
        productConfigRows[i].addEventListener("click", function () {
            var config = readConfigRow(this);
            var priceLabel = formatPrice(config.price) + " ₽";
            productPriceLabel.textContent = priceLabel;
            modalOrderPrice.value = config.price;
            var modalOrderSku = document.getElementById("modalOrderSku");
            if (modalOrderSku) {
                modalOrderSku.value = config.sku;
            }
            for (var r = 0; r < productConfigRows.length; r++) {
                productConfigRows[r].classList.remove("table-active");
            }
            this.classList.add("table-active");
            updateConfigUrl(this);
            productConfigDropdown.textContent = configLabel(config);
            var shortDescription = "на " + config.diameter + " мм";
            if (productTitleDiameter) {
                productTitleDiameter.textContent = shortDescription;
            }
            var orderKind = modalOrderProduct.getAttribute("data-order-kind");
            if (orderKind) {
                // Шнеки: в заказе только выбранная головка/модификация, без общего названия товара.
                modalOrderProduct.value = orderProductForAuger(orderKind, modalOrderProduct.getAttribute("data-order-head"), config);
                // В окне заказа шнек показываем одной строкой, как в заказе.
                if (modalOrderTitle) {
                    modalOrderTitle.textContent = modalOrderProduct.value;
                }
            } else {
                modalOrderProduct.value = "Ледобур титановый " + shortDescription + " - " + modalOrderProduct.getAttribute("data-displayname") + (config.rotation ? ", " + config.rotation : "");
            }
            if (modalOrderConfigCode) {
                modalOrderConfigCode.textContent = shortDescription;
            }
            if (modalOrderConfigMode) {
                // Запятая принадлежит подписи режима: без режима её нет.
                modalOrderConfigMode.textContent = config.mode === "" ? "" : ", " + config.mode;
            }
            if (modalOrderConfigPrice) {
                modalOrderConfigPrice.textContent = priceLabel;
            }
            productConfigDropdown.click();
        });

    }
}

// Строка заказа на шнек; должна совпадать с views/buttonOrder.php.
function orderProductForAuger(orderKind, orderHead, config) {
    var tail = "";
    if (orderKind === "auger-head") {
        tail = " под головку " + config.mode;
    } else {
        if (orderHead) {
            tail = " под головку " + orderHead;
        }
        if (config.mode) {
            tail += ", " + config.mode.charAt(0).toLowerCase() + config.mode.slice(1);
        }
    }
    return "Шнек титановый на " + config.diameter + " мм" + tail;
}

function initOrderSubmit() {
    var modalOrderCancel = document.getElementById("modalOrderCancel");
    var modalOrderSubmit = document.getElementById("modalOrderSubmit");
    var modalOrderEmail = document.getElementById("modalOrderEmail");
    var modalOrderComment = document.getElementById("modalOrderComment");
    var modalOrderForm = document.getElementById("modalOrderForm");
    var modalOrderName = document.getElementById("modalOrderName");
    var modalOrderPrice = document.getElementById("modalOrderPrice");
    var modalOrderAmount = document.getElementById("modalOrderAmount");
    var modalOrderPhone = document.getElementById("modalOrderPhone");
    if (modalOrderCancel) {
        modalOrderCancel.addEventListener("click", function () {
            modalOrderEmail.value = "";
            modalOrderName.value = "";
            modalOrderPhone.value = "";
            $(modalOrderAmount).val(1);
            modalOrderComment.value = "";
        });
    }
    if (modalOrderSubmit) {
        modalOrderSubmit.addEventListener("click", function () {
            // Пометки с прошлой попытки снимаем: исправленное поле не должно оставаться красным.
            modalOrderName.classList.remove("is-invalid");
            modalOrderComment.classList.remove("is-invalid");
            modalOrderPhone.classList.remove("is-invalid");
            if (modalOrderForm.checkValidity() === true) {
                if (hasUrl(modalOrderComment.value)) {
                    modalOrderComment.classList.add("is-invalid");
                } else if (hasUrl(modalOrderName.value)) {
                    modalOrderName.classList.add("is-invalid");
                } else if (hasUrl(modalOrderPhone.value)) {
                    modalOrderPhone.classList.add("is-invalid");
                } else {
                    reachGoal("OrderSubmit", {
                        order_price: modalOrderPrice.value,
                        currency: "RUB"
                    });
                    modalOrderForm.classList.add("was-validated");
                    modalOrderForm.submit();
                }
            } else {
                // Без этого кнопка молча не срабатывала: показываем «Пожалуйста, укажите корректный E-mail»
                // и ставим курсор в первое ошибочное поле (на телефоне оно может быть за краем окна).
                modalOrderForm.classList.add("was-validated");
                var firstInvalid = modalOrderForm.querySelector ? modalOrderForm.querySelector(":invalid") : null;
                if (firstInvalid && firstInvalid.focus) {
                    firstInvalid.focus();
                }
            }
        });
    }
}

function initReviewSubmit() {
    var modalReviewCancel = document.getElementById("modalReviewCancel");
    var modalReviewSubmit = document.getElementById("modalReviewSubmit");
    var modalReviewComment = document.getElementById("modalReviewComment");
    var modalReviewForm = document.getElementById("modalReviewForm");
    var modalReviewName = document.getElementById("modalReviewName");
    var modalReviewProduct = document.getElementById("modalReviewProduct");
    var modalReviewValue = document.getElementById("modalReviewValue");
    modalReviewCancel && modalReviewCancel.addEventListener("click", function (event) {
        modalReviewName.value = "";
        modalReviewComment.value = "";
        modalReviewProduct.value = "standard";
        modalReviewValue.value = "5";
    });
    modalReviewSubmit && modalReviewSubmit.addEventListener("click", function (event) {
        if (hasUrl(modalReviewComment.value)) {
            modalReviewComment.classList.add("is-invalid");
        } else if (hasUrl(modalReviewName.value)) {
            modalReviewName.classList.add("is-invalid");
        } else if (modalReviewForm.checkValidity() === true) {
            modalReviewForm.classList.add("was-validated");
            modalReviewForm.submit();
        }
    });
}

// Ссылка в тексте: протокол, «www.» или адрес сайта в известной зоне. E-mail и десятичные дроби не считаются.
// Правило совпадает с Util::containsLink() в model/util.php (общие примеры: tests/fixtures/links.json).
var LINK_PATTERN = /https?:\/\/|(?:^|[^\p{L}\p{N}_@.-])(?:www\.|[\p{L}\p{N}-]+\.(?:ru|com|net|org|рф|su|info|biz|xyz)(?![\p{L}\p{N}_@-]))/iu;

function hasUrl(text) {
    return LINK_PATTERN.test(text);
}

// Карусели создаём сразу после разбора страницы (скрипты с defer уже выполнены), а не после загрузки
// всех картинок: на медленном мобильном интернете иначе слайды долго стоят неразмеченными.
document.addEventListener("DOMContentLoaded", function () {
    initProductPageCarousel();
    initReviewCarousel();
    initAutoplayVideos();
});

window.addEventListener("load", function (event) {
    updateImgSrc();
    initPlayer();
    initTopButton();
    initProductConfig();
    initEcommerce();
    initContactGoals();
    initOrderSubmit();
    initReviewSubmit();
});

// Фоновые ролики карточек (data-autoplay, preload="none") играют, только пока видны на экране (с запасом 300px
// по вертикали, чтобы загрузка началась чуть раньше, чем карточка доедет до экрана). Скрытые копии (десктопная сетка
// на телефоне, мобильная карусель на компьютере) и слайды карусели за краем экрана ничего не скачивают, кроме
// следующего слайда: его ролик подгружается заранее, и после свайпа играет сразу.
// Вызывается после создания каруселей, чтобы клоны слайдов (loop) тоже играли.
var autoplayObserver = null;

function playMuted(video) {
    video.muted = true;
    var playing = video.play();
    if (playing && playing.catch) {
        playing.catch(function () {});
    }
}

// Ролик следующего слайда карусели начинает загружаться, пока смотрят текущий.
function preloadNextSlideVideo(video) {
    var slide = video.closest ? video.closest(".swiper-slide") : null;
    var next = slide ? slide.nextElementSibling : null;
    var nextVideo = next ? next.querySelector("video[data-autoplay]") : null;
    if (nextVideo && nextVideo.getAttribute("preload") === "none") {
        nextVideo.setAttribute("preload", "auto");
        if (nextVideo.readyState === 0) {
            nextVideo.load();
        }
    }
}

function initAutoplayVideos() {
    var videos = document.querySelectorAll("video[data-autoplay]");
    var connection = navigator.connection;
    if (connection && connection.saveData) return;
    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    if (!("IntersectionObserver" in window)) {
        for (var k = 0; k < videos.length; k++) {
            if (videos[k].offsetParent) playMuted(videos[k]);
        }
        return;
    }
    if (!autoplayObserver) {
        autoplayObserver = new IntersectionObserver(function (entries) {
            for (var e = 0; e < entries.length; e++) {
                var video = entries[e].target;
                if (entries[e].isIntersecting) {
                    playMuted(video);
                    preloadNextSlideVideo(video);
                } else if (!video.paused) {
                    video.pause();
                }
            }
        }, { rootMargin: "300px 0px" });
    }
    for (var i = 0; i < videos.length; i++) {
        // Метка — свойство, а не атрибут: клоны слайдов (cloneNode) должны наблюдаться заново.
        if (!videos[i].autoplayObserved) {
            videos[i].autoplayObserved = true;
            autoplayObserver.observe(videos[i]);
        }
    }
}

// Для тестов под Node (tests/js); в браузере module не определён.
if (typeof module !== "undefined" && module.exports) {
    module.exports = {
        formatPrice: formatPrice, hasUrl: hasUrl, readConfigRow: readConfigRow, configLabel: configLabel, orderProductForAuger: orderProductForAuger,
        getSelectedProductItem: getSelectedProductItem, metricaId: metricaId, reachGoal: reachGoal, updateConfigUrl: updateConfigUrl,
        initProductConfig: initProductConfig, initOrderSubmit: initOrderSubmit, initReviewSubmit: initReviewSubmit,
        initEcommerce: initEcommerce, initContactGoals: initContactGoals
    };
}

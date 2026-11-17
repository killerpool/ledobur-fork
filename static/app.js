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

function initProductPageCarousel() {
    new Swiper(".product-container", {
        navigation: {
            nextEl: ".product-button-next",
            prevEl: ".product-button-prev",
        },
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        loop: true
    });
}

function initReviewCarousel() {
    new Swiper(".review-container", {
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
    window.addEventListener("scroll", function () {
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].style.opacity = document.body.scrollTop > 250 || document.documentElement.scrollTop > 250 ? 1 : 0
        }
    });
}

function initProductConfig() {
    var productConfigRows = document.querySelectorAll("#productConfigTable tr");
    var productPriceLabel = document.getElementById("productPriceLabel");
    var productConfigDropdown = document.getElementById("productConfigDropdown");
    var modalOrderComment = document.getElementById("modalOrderComment");
    var modalOrderProduct = document.getElementById("modalOrderProduct");
    var modalOrderPrice = document.getElementById("modalOrderPrice");
    var modalOrderConfigCode = document.getElementById("modalOrderConfigCode");
    var modalOrderConfigMode = document.getElementById("modalOrderConfigMode");
    var modalOrderConfigPrice = document.getElementById("modalOrderConfigPrice");
    var productTitleDiameter = document.getElementById("productTitleDiameter");

    for (var i = 0; i < productConfigRows.length; i++) {
        productConfigRows[i].addEventListener("click", function () {
            var dataValue = this.getAttribute("data-value");
            var parts = dataValue.split("&");
            productPriceLabel.innerHTML = parts[0] + " руб.";
            modalOrderPrice.value = parts[0];
            var displayValue = [];
            if (parts[2].trim() != "") {
                displayValue.push(parts[2].trim() + " мм");
            }
            if (parts[1].trim() != "") {
                displayValue.push(parts[1].trim());
            }
            var displayValueString = displayValue.join(", ");
            productConfigDropdown.innerHTML = displayValue.join(", ");
            // if (modalOrderComment) {
            //     modalOrderComment.setAttribute("data-value", displayValueString);
            //     modalOrderComment.value = displayValueString;
            // }
            var shortDescription = "на " + parts[2].trim() + " мм";
            if (productTitleDiameter) {
                productTitleDiameter.innerHTML = shortDescription;
            }
            var orderKind = modalOrderProduct.getAttribute("data-order-kind");
            var configMode = parts[1].trim();
            if (orderKind) {
                // Шнеки: в заказе только выбранная головка/модификация, без общего названия товара.
                var orderHead = modalOrderProduct.getAttribute("data-order-head");
                var orderTail = "";
                if (orderKind === "auger-head") {
                    orderTail = " под головку " + configMode;
                } else {
                    if (orderHead) {
                        orderTail = " под головку " + orderHead;
                    }
                    if (configMode) {
                        orderTail += ", " + configMode.charAt(0).toLowerCase() + configMode.slice(1);
                    }
                }
                configMode = orderTail.replace(/^,?\s*/, "");
                modalOrderProduct.value = "Шнек титановый " + shortDescription + orderTail;
            } else {
                modalOrderProduct.value = "Ледобур титановый " + shortDescription + " - " + modalOrderProduct.getAttribute("data-displayname");
            }
            if (modalOrderConfigCode) {
                modalOrderConfigCode.innerHTML = shortDescription;
            }
            if (modalOrderConfigMode) {
                modalOrderConfigMode.innerHTML = configMode;
            }
            if (modalOrderConfigPrice) {
                modalOrderConfigPrice.innerHTML = parts[0] + " руб.";
            }
            productConfigDropdown.click();
        });

    }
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
            modalOrderComment.value = modalOrderComment.getAttribute("data-value");
        });
    }
    if (modalOrderSubmit) {
        modalOrderSubmit.addEventListener("click", function () {
            if (modalOrderForm.checkValidity() === true) {
                if (hasUrl(modalOrderComment.value)) {
                    modalOrderComment.classList.add("is-invalid");
                } else if (hasUrl(modalOrderName.value)) {
                    modalOrderName.classList.add("is-invalid");
                } else if (hasUrl(modalOrderPhone.value)) {
                    modalOrderPhone.classList.add("is-invalid");
                } else {
                    modalOrderName.classList.remove("is-invalid");
                    modalOrderComment.classList.remove("is-invalid");
                    try {
                        ym(61852231, "reachGoal", "OrderSubmit", {
                            order_price: modalOrderPrice.value,
                            currency: "RUB"
                        });
                    } catch (error) {
                        console.error(error);
                    }
                    modalOrderForm.classList.add("was-validated");
                    modalOrderForm.submit();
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

function hasUrl(text) {
    var regexpProtocol = /https?:\/\/(www\.)?[-a-zA-Z0-9@:%._\+~#=]{1,256}\.[a-zA-Z0-9()]{1,6}\b([-a-zA-Z0-9()@:%_\+.~#?&//=]*)/gi;
    var regexpNoProtocol = /[-a-zA-Z0-9@:%._\+~#=]{1,256}\.[a-zA-Z0-9()]{1,6}\b([-a-zA-Z0-9()@:%_\+.~#?&//=]*)/gi;
    return text.match(regexpProtocol) || text.match(regexpNoProtocol);
}

window.addEventListener("load", function (event) {
    initProductPageCarousel();
    updateImgSrc();
    initPlayer();
    initReviewCarousel();
    initTopButton();
    initProductConfig();
    initOrderSubmit();
    initReviewSubmit();
});

document.addEventListener('DOMContentLoaded', () => {
  const vids = document.querySelectorAll('video[data-poster-full]');
  vids.forEach(v => {
    const full = v.dataset.posterFull;
    if (!full) return;

    const img = new Image();
    img.src = full;
    img.decode?.().then(() => {
      if (v.paused || v.readyState < 2) v.poster = full;
      v.classList.remove('video-blur');
    }).catch(() => {
      img.onload = () => {
        if (v.paused || v.readyState < 2) v.poster = full;
        v.classList.remove('video-blur');
      };
    });

    v.addEventListener('loadeddata', () => v.classList.remove('video-blur'), { once: true });
  });
});
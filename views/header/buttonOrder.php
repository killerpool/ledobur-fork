<?php
$preferredConfig = $product->getPreferredConfig();
?>

<div class="mb-5 mt-3">
    <div class="row">
        <div class="col-sm-6">
            <a href="#" id="orderOpenButton" class="btn btn-primary btn-order-fill btn-lg mt-2 w-100" data-toggle="modal" data-target="#modalOrder">Оформить заказ</a>
        </div>
        <div class="col-sm-auto mb-3">
            <meta itemprop="priceCurrency" content="RUB" />
            <h3 class="mr-5 mt-2"><span itemprop="price" id="productPriceLabel"></span></h3>
        </div>
    </div>
</div>


<!-- Modal -->
<div class="modal fade" id="modalOrder" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Оформить заказ на изготовление</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="modalOrderForm" method="POST" novalidate>
                    <div class="form-group">
                        <?php if (strpos($product->displayName, 'Шнек') !== false || strpos($product->displayName, 'вилы') !== false) { ?>
                            <h4 class="mt-4 mb-2 font-weight-bold" itemprop="name"><?php echo $product->displayName; ?></h2>
                        <?php } else { ?>
                            <h4 class="mt-4 mb-2 font-weight-bold" itemprop="name">Ледобур титановый <?php echo $product->displayName; ?></h2>
                        <?php } ?>
                        <label><?php echo $preferredConfig->toDisplay(); ?><br/><h5><?php echo $preferredConfig->price; ?> руб.</h5></label>
                    </div>
                    <div class="form-group">
                        <label for="modalOrderName">Фaмилия Имя Отчество</label>
                        <input type="text" class="form-control" name="modalOrderName" id="modalOrderName">
                        <div class="invalid-feedback">
                            Фaмилия Имя Отчество не должно содержать ссылок
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="modalOrderEmail">Адрес электронной почты (E-mail)</label>
                        <input type="email" class="form-control" name="modalOrderEmail" id="modalOrderEmail" aria-describedby="emailHelp" pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,4}$" required>
                        <small id="emailHelp" class="form-text text-muted">С вами свяжутся для уточнения заказа и оплаты</small>
                        <div class="invalid-feedback">
                            Пожалуйста, укажите корректный E-mail
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="modalOrderPhone">Телефон</label>
                        <input type="tel" class="form-control" name="modalOrderPhone" id="modalOrderPhone">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="modalOrderAmount">Количество</label>
                            <input type="number" value="1" min="1" max="50" step="1" class="form-control" name="modalOrderAmount" id="modalOrderAmount" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="modalOrderComment">Примечание</label>
                        <textarea class="form-control" name="modalOrderComment" id="modalOrderComment" rows="3"><?php echo $preferredConfig->toDisplay(); ?></textarea>
                        <div class="invalid-feedback">
                            Примечание не должно содержать ссылок
                        </div>
                    </div>
                    <input type="hidden" name="modalOrderProduct" id="modalOrderProduct" data-displayname="<?php echo $product->displayName ?>" value="Ледобур титановый на <?php echo $preferredConfig->diameter; ?> мм - <?php echo $product->displayName; ?>">
                    <input type="hidden" name="modalOrderPrice" id="modalOrderPrice" value="<?php echo $preferredConfig->price; ?>">
                    <input type="hidden" name="cf-turnstile-response" id="turnstileToken" value="">
                </form>
            </div>
            <div class="modal-footer">
                <div class="w-100 mb-2">
                    <div class="cf-turnstile" data-sitekey="0x4AAAAAACngWDOjo2dOT302" data-theme="light" data-language="ru" data-callback="onOrderTurnstileSuccess" data-expired-callback="onOrderTurnstileExpired" data-error-callback="onOrderTurnstileError"></div>
                    <small id="turnstileError" class="text-danger" style="display:none;">Подтвердите, что вы не робот, чтобы оформить заказ.</small>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal" id="modalOrderCancel">Отменить</button>
                <button type="button" class="btn btn-primary" id="modalOrderSubmit">Отправить</button>
            </div>
        </div>
    </div>
</div>

<script>
    function updateOrderCaptchaState() {
        var modalOrderSubmit = document.getElementById("modalOrderSubmit");
        var turnstileToken = document.getElementById("turnstileToken");
        var turnstileError = document.getElementById("turnstileError");
        var hasToken = !!(turnstileToken && turnstileToken.value && turnstileToken.value.trim());

        if (modalOrderSubmit) {
            modalOrderSubmit.disabled = !hasToken;
        }

        if (hasToken && turnstileError) {
            turnstileError.style.display = "none";
        }
    }

    function onOrderTurnstileSuccess(token) {
        var turnstileToken = document.getElementById("turnstileToken");
        if (turnstileToken) {
            turnstileToken.value = token;
        }
        updateOrderCaptchaState();
    }

    function onOrderTurnstileExpired() {
        var turnstileToken = document.getElementById("turnstileToken");
        if (turnstileToken) {
            turnstileToken.value = "";
        }
        updateOrderCaptchaState();
    }

    function onOrderTurnstileError() {
        onOrderTurnstileExpired();
        var turnstileError = document.getElementById("turnstileError");
        if (turnstileError) {
            turnstileError.style.display = "block";
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        var modalOrderSubmit = document.getElementById("modalOrderSubmit");
        var turnstileToken = document.getElementById("turnstileToken");
        var turnstileError = document.getElementById("turnstileError");

        updateOrderCaptchaState();

        if (modalOrderSubmit) {
            modalOrderSubmit.addEventListener("click", function(event) {
                if (!(turnstileToken && turnstileToken.value && turnstileToken.value.trim())) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    if (turnstileError) {
                        turnstileError.style.display = "block";
                    }
                }
            }, true);
        }
    });
</script>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
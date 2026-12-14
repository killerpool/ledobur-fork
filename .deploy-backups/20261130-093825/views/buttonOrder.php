<?php
// Переменные приходят из pageProduct.php (include).
/** @var model\Product $product */
/** @var model\ProductConfig|null $selectedConfig */
// Выбранная конфигурация (?d=...&mod=...) или предпочтительная; задаётся в pageProduct.php.
$orderConfig = $selectedConfig ?? $product->getPreferredConfig();
// После ошибки заказа возвращаем введённые значения; иначе поля пустые.
$orderValues = array();
foreach (array("modalOrderName" => "", "modalOrderEmail" => "", "modalOrderPhone" => "", "modalOrderAmount" => "1", "modalOrderComment" => "") as $orderField => $orderDefault) {
    $orderPosted = $_POST[$orderField] ?? NULL;
    $orderValues[$orderField] = !is_null($orderError ?? NULL) && is_string($orderPosted) ? $orderPosted : $orderDefault;
}
// Шнеки: в заказе пишем «Шнек титановый на N мм ...» и только то, что выбрал клиент (головку или модификацию),
// без общего названия товара (иначе в заказ попадает, например, «Айсберг» при выборе Mora).
// Логика должна совпадать с initProductConfig() в static/app.js.
$augerKinds = array(
    "schnecke-mora" => "auger-head",   // головка берётся из выбранной конфигурации
    "schnecke" => "auger",             // модификация (вращение, длины, ножи) из выбранной конфигурации
    "schnecke-heinola" => "auger"      // головка фиксирована
);
$augerHeads = array("schnecke-heinola" => "Хейнола/Рапала");
$orderKind = $augerKinds[$product->name] ?? "";
$orderHead = $augerHeads[$product->name] ?? "";
if ($orderKind !== "") {
    $orderProductValue = "Шнек титановый на " . $orderConfig->diameter . " мм";
    if ($orderKind === "auger-head") {
        $orderProductValue .= " под головку " . $orderConfig->mode;
    } else {
        if ($orderHead !== "") {
            $orderProductValue .= " под головку " . $orderHead;
        }
        if (!empty($orderConfig->mode)) {
            $orderProductValue .= ", " . mb_strtolower(mb_substr($orderConfig->mode, 0, 1)) . mb_substr($orderConfig->mode, 1);
        }
    }
    $orderTitle = "Шнек титановый";
} else {
    $orderProductValue = "Ледобур титановый на " . $orderConfig->diameter . " мм - " . $product->displayName;
    $orderRotation = $orderConfig->orderRotation($product);
    if ($orderRotation !== "") {
        $orderProductValue .= ", " . $orderRotation;
    }
    $orderTitle = $product->displayName;
}
?>

<div class="mb-5 mt-3">
    <div class="row">
        <div class="col-sm-6">
            <a href="#" id="orderOpenButton" class="btn btn-primary btn-order-fill btn-lg mt-2 w-100" data-brand="<?php echo htmlspecialchars(model\ShopConfig::get()->brand(), ENT_QUOTES, 'UTF-8'); ?>" data-category="<?php echo htmlspecialchars($product->getCategoryLabel(), ENT_QUOTES, 'UTF-8'); ?>" data-toggle="modal" data-target="#modalOrder">Оформить заказ</a>
        </div>
        <div class="col-sm-auto mb-3">
            <h3 class="mr-5 mt-2"><span id="productPriceLabel"><?php echo $orderConfig->getPriceLabel(); ?></span></h3>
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
                        <?php if ($orderKind !== "") { ?>
                        <strong class="mt-4 mb-2 font-weight-bold" id="modalOrderTitle"><?php echo htmlspecialchars($orderProductValue, ENT_QUOTES, 'UTF-8'); ?></strong>
                        <?php } else { ?>
                        <strong class="mt-4 mb-2 font-weight-bold" id="modalOrderTitle"><?php echo htmlspecialchars($orderTitle, ENT_QUOTES, 'UTF-8'); ?></strong> 
                        <label id="modalOrderConfigCode">на <?php echo htmlspecialchars($orderConfig->diameter, ENT_QUOTES, 'UTF-8'); ?> мм</label><label id="modalOrderConfigMode"><?php echo trim((string) $orderConfig->mode) === "" ? "" : ", " . htmlspecialchars(trim((string) $orderConfig->mode), ENT_QUOTES, 'UTF-8'); ?></label>
                        <?php } ?>
                        <br/>
                        <h3><label class="font-weight-bold badge pl-0" style="background:transparent;color:inherit" id="modalOrderConfigPrice"><?php echo $orderConfig->getPriceLabel(); ?></label></h3>
                    </div>
                    <div class="form-group">
                        <label for="modalOrderName">Фамилия Имя Отчество</label>
                        <input type="text" class="form-control" name="modalOrderName" id="modalOrderName" autocomplete="name" value="<?php echo htmlspecialchars($orderValues["modalOrderName"], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="invalid-feedback">
                            Фамилия Имя Отчество не должно содержать ссылок
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="modalOrderEmail">Адрес электронной почты (E-mail)</label>
                        <input type="email" class="form-control" name="modalOrderEmail" id="modalOrderEmail" aria-describedby="emailHelp" pattern="[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" value="<?php echo htmlspecialchars($orderValues["modalOrderEmail"], ENT_QUOTES, 'UTF-8'); ?>" required>
                        <small id="emailHelp" class="form-text text-muted">С вами свяжутся для уточнения заказа и оплаты</small>
                        <div class="invalid-feedback">
                            Пожалуйста, укажите корректный E-mail
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-8">
                            <label for="modalOrderPhone">Телефон</label>
                            <input type="tel" class="form-control" name="modalOrderPhone" id="modalOrderPhone" autocomplete="tel" inputmode="tel" value="<?php echo htmlspecialchars($orderValues["modalOrderPhone"], ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="invalid-feedback">
                                Телефон не должен содержать ссылок
                            </div>
                        </div>
                        <div class="form-group col-4">
                            <label for="modalOrderAmount">Количество</label>
                            <input type="number" value="<?php echo htmlspecialchars($orderValues["modalOrderAmount"], ENT_QUOTES, 'UTF-8'); ?>" min="1" max="50" step="1" class="form-control" name="modalOrderAmount" id="modalOrderAmount" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="modalOrderComment">Примечание</label>
                        <textarea class="form-control" name="modalOrderComment" id="modalOrderComment" rows="3"><?php echo htmlspecialchars($orderValues["modalOrderComment"], ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <div class="invalid-feedback">
                            Примечание не должно содержать ссылок
                        </div>
                    </div>
                    <input type="hidden" name="modalOrderProduct" id="modalOrderProduct" data-displayname="<?php echo htmlspecialchars($product->displayName, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $orderKind !== "" ? ' data-order-kind="' . $orderKind . '" data-order-head="' . htmlspecialchars($orderHead, ENT_QUOTES, 'UTF-8') . '"' : ''; ?> value="<?php echo htmlspecialchars($orderProductValue, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="modalOrderPrice" id="modalOrderPrice" value="<?php echo htmlspecialchars($orderConfig->price, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="modalOrderSku" id="modalOrderSku" value="<?php echo htmlspecialchars((string) $orderConfig->sku, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="cf-turnstile-response" id="turnstileToken" value="">
                </form>
            </div>
            <div class="modal-footer">
                <div class="w-100 mb-2">
                    <div class="cf-turnstile" data-sitekey="<?php echo htmlspecialchars((string) model\ShopConfig::get()->turnstileSiteKey(), ENT_QUOTES, 'UTF-8'); ?>" data-theme="light" data-language="ru" data-callback="onOrderTurnstileSuccess" data-expired-callback="onOrderTurnstileExpired" data-error-callback="onOrderTurnstileError"></div>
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

<?php if (!is_null($orderError ?? NULL)) { ?>
        // После ошибки открываем форму снова с введёнными данными.
        window.addEventListener("load", function() { $("#modalOrder").modal("show"); });
<?php } ?>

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
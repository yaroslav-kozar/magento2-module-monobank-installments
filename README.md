# Monobank Installments — Magento 2 Payment Module

Модуль додає спосіб оплати **«Monobank Частинами»** для Magento 2.
Клієнт оформлює замовлення, отримує push-сповіщення в додатку Monobank і підтверджує розстрочку — без перенаправлення на сторонній сайт.

> ⚠️ **Увага:** Модуль тестувався виключно в **тестовому середовищі (Sandbox)** Monobank.
> Перед запуском у production — обов'язково перевірте весь flow самостійно з реальними кредами від Monobank.

---

![Checkout payment method](docs/images/checkout.png)

---

## Зміст

- [Вимоги](#вимоги)
- [Встановлення](#встановлення)
- [Налаштування](#налаштування)
- [Як це працює](#як-це-працює)
- [Статуси замовлень](#статуси-замовлень)
- [Webhook](#webhook)
- [Cron-завдання](#cron-завдання)
- [Логування](#логування)
- [API документація](#api-документація)

---

## Вимоги

| Компонент     | Версія          |
|---------------|-----------------|
| PHP           | 8.1 / 8.2 / 8.3 |
| Magento       | 2.4.x           |
| Валюта        | UAH (₴) тільки  |

---

## Встановлення

```bash
# 1. Завантажити архів і розпакувати у app/code/Kozar/MonobankInstallments
# Структура має виглядати так:
# app/code/Kozar/MonobankInstallments/registration.php
# app/code/Kozar/MonobankInstallments/etc/module.xml
# ...

# 2. Увімкнути модуль
bin/magento module:enable Kozar_MonobankInstallments

# 3. Застосувати патчі модуля (статуси, атрибути продуктів, CMS-сторінка)
bin/magento setup:upgrade

# 4. Перекомпілювати DI
bin/magento setup:di:compile

# 5. Очистити кеш
bin/magento cache:clean
```

---

## Налаштування

**Admin → Stores → Configuration → Sales → Payment Methods → Monobank → Monobank Installments Payment**


![Admin configuration](docs/images/admin-config.png)

| Поле                  | Опис                                                                                                         |
|-----------------------|--------------------------------------------------------------------------------------------------------------|
| **Enabled**           | Увімкнути/вимкнути спосіб оплати                                                                             |
| **Title**             | Назва, яку бачить покупець на checkout                                                                        |
| **API URL**           | URL API Monobank. Sandbox: `https://u2-demo-ext.mono.st4g3.com`                                              |
| **Store ID**          | Ідентифікатор магазину, отримується від Monobank                                                             |
| **Secret Key**        | Секретний ключ для підпису запитів (зберігається в зашифрованому вигляді)                                    |
| **Minimum Amount**    | Мінімальна сума замовлення для показу способу оплати (грн)                                                   |
| **Maximum Amount**    | Максимальна сума замовлення для показу способу оплати (грн)                                                  |
| **Mode**              | `Production` або `Sandbox`. В режимі Sandbox до номерів замовлень додається суфікс                          |
| **Test Order Suffix** | Суфікс для замовлень у Sandbox-режимі (наприклад `_TEST`)                                                   |
| **Sort Order**        | Порядок відображення серед інших способів оплати                                                             |
| **Enable debug log**  | Логувати всі запити/відповіді API у `var/log/monobank_installments.log`                                     |

---

## Як це працює

### Flow оплати

```
Покупець вибирає "Monobank Частинами"
        │
        ▼
Вводить кількість частин та номер телефону
        │
        ▼
Magento створює замовлення → статус: Pending
Викликається POST /api/order/create
        │
        ▼
Monobank надсилає push клієнту в додаток
        │
        ├── Клієнт підтверджує ──────────────────────────────┐
        │   Webhook: IN_PROCESS / WAITING_FOR_STORE_CONFIRM  │
        │   Гроші зарезервовано банком                       │
        │   Інвойс створено → статус: Paid                   │
        │                                                    │
        │                    Менеджер підтверджує видачу товару
        │                    Admin → Order → "Confirm Monobank"
        │                                    │
        │                                    ▼
        │                    POST /api/order/confirm
        │                    Webhook: SUCCESS / ACTIVE або DONE
        │                    Capture-транзакція → статус: Confirmed
        │
        ├── Клієнт відхиляє ──► Webhook: FAIL / REJECTED_BY_CLIENT
        │                        Замовлення скасовується → статус: Canceled
        │
        └── Таймаут 15 хв ───► Webhook: FAIL / CLIENT_PUSH_TIMEOUT
                                або Cron скасовує через 30 хв → статус: Canceled
```

### Підтвердження видачі товару (адмінка)

Після того як клієнт підтвердив розстрочку і замовлення перейшло в статус **Paid**, менеджер повинен підтвердити факт передачі товару — натиснути кнопку **«Confirm Monobank Order»** на сторінці замовлення в адмінці.

![Admin order confirm button](docs/images/admin-order-confirm.png)

Це надсилає запит `POST /api/order/confirm` до Monobank. Після підтвердження гроші перераховуються магазину.

---

## Статуси замовлень

Модуль додає 6 власних статусів замовлень:

### Основні переходи

```
Нове замовлення
       │
       ▼
  [ PENDING ]  ←── Monobank отримав заявку, очікує відповіді клієнта
monobank_installment_pending
       │
       ├──────────────────────────────────────────┐
       │                                          │
       ▼                                          ▼
  [ PAID ]                                  [ CANCELED ]
monobank_installment_paid           monobank_installment_canceled
Клієнт підтвердив у додатку,        Клієнт відхилив / таймаут /
гроші зарезервовано                 скасовано автоматично
       │
       ▼
  [ CONFIRMED ]
monobank_installment_confirmed
Товар передано клієнту,
гроші надійшли на рахунок
```

### Повна таблиця статусів

| Статус (код)                        | Мітка в адмінці                         | Magento State  | Коли встановлюється                                                |
|-------------------------------------|-----------------------------------------|----------------|--------------------------------------------------------------------|
| `monobank_installment_pending`      | Mono Partial Payment – Pending          | `processing`   | Замовлення створено, запит надіслано до Monobank                   |
| `monobank_installment_paid`         | Mono Partial Payment – Paid             | `processing`   | Клієнт підтвердив у додатку (`WAITING_FOR_STORE_CONFIRM`)         |
| `monobank_installment_confirmed`    | Mono Partial Payment – Confirmed        | `processing`   | Менеджер підтвердив видачу, гроші отримані (`ACTIVE` / `DONE`)    |
| `monobank_installment_canceled`     | Mono Partial Payment – Cancelled        | `canceled`     | Клієнт або менеджер відхилив замовлення                            |
| `monobank_canceled_by_manager`      | Mono Partial Payment – Cancelled by Manager | `processing` | Менеджер скасував вручну через адмінку                            |
| `monobank_installment_error`        | Mono Partial Payment – Error            | `processing`   | Помилка на стороні Monobank (FAIL з технічною причиною)            |

### Webhook sub-statuses → що відбувається

#### `IN_PROCESS` (проміжні стани)

| Sub-status                  | Дія                                                                 |
|-----------------------------|---------------------------------------------------------------------|
| `WAITING_FOR_CLIENT`        | Коментар до замовлення. Статус не змінюється — чекаємо клієнта     |
| `WAITING_FOR_STORE_CONFIRM` | Гроші зарезервовано. Інвойс створено. Статус → **Paid**             |

#### `SUCCESS` (успішні стани)

| Sub-status  | Дія                                                                                         |
|-------------|---------------------------------------------------------------------------------------------|
| `ACTIVE`    | Товар передано клієнту, гроші надіслано магазину. Capture-транзакція. Статус → **Confirmed** |
| `DONE`      | Розстрочку погашено клієнтом. Capture-транзакція. Статус → **Confirmed**                    |
| `RETURNED`  | Магазин прийняв повернення товару, гроші повернено клієнту. Коментар до замовлення           |

#### `FAIL` (помилки та відмови)

| Sub-status                        | Що означає                                          | Статус замовлення  |
|-----------------------------------|-----------------------------------------------------|--------------------|
| `REJECTED_BY_CLIENT`              | Клієнт відхилив заявку в додатку                    | **Canceled**       |
| `REJECTED_BY_STORE`               | Магазин відхилив заявку                             | **Canceled**       |
| `CLIENT_PUSH_TIMEOUT`             | Клієнт не відповів протягом 15 хвилин               | **Error**          |
| `CLIENT_NOT_FOUND`                | Клієнт не знайдений або не є клієнтом Monobank      | **Error**          |
| `EXCEEDED_SUM_LIMIT`              | Клієнт перевищив ліміт на розстрочку                | **Error**          |
| `EXISTS_OTHER_OPEN_ORDER`         | У клієнта є незавершена заявка (чекати 15 хв)       | **Error**          |
| `RESTRICTED_BY_RISKS`             | Обмеження системи управління ризиками               | **Error**          |
| `NOT_ENOUGH_MONEY_FOR_INIT_DEBIT` | Недостатньо коштів для першого платежу              | **Error**          |
| `PAY_PARTS_ARE_NOT_ACCEPTABLE`    | Неприйнятна кількість частин з боку магазину        | **Error**          |
| `FRAUD_REJECTED`                  | Відхилено системою запобігання шахрайству           | **Error**          |
| `FAIL`                            | Внутрішня помилка банку                             | **Error**          |

> Статус **Error** не скасовує замовлення автоматично — менеджер може ухвалити рішення вручну.

---

## Webhook

Monobank надсилає POST-запити на endpoint:

```
POST https://your-store.com/monobank/webhook/status
```

Кожен запит верифікується через **HMAC-SHA256** підпис із заголовка `X-Sign`. Запити з невалідним підписом відхиляються з кодом `403`.

Webhook оброблюється в реальному часі та є **основним** механізмом оновлення статусів. Cron — резервний.

---

## Cron-завдання

Три завдання для надійності на випадок недоставки webhook:

| Ім'я                                          | Розклад     | Що робить                                                                                             |
|-----------------------------------------------|-------------|-------------------------------------------------------------------------------------------------------|
| `kozar_monobank_installments_check_pending`       | Кожну хв    | Поллінг замовлень у статусі Pending старших 3 хв. Опитує API Monobank. Макс. 20 спроб на замовлення  |
| `kozar_monobank_installments_reject_canceled`     | Кожну хв    | Надсилає `reject` до Monobank для замовлень, скасованих в Magento                                    |
| `kozar_monobank_installments_cancel_old_pending`  | Кожні 15 хв | Last-resort: скасовує локально замовлення, які висять у Pending більше 30 хв                         |

---

## Логування

При увімкненому **Enable debug log** всі запити та відповіді API пишуться у:

```
var/log/monobank_installments.log
```

---

## API документація

Модуль використовує наступні ендпоінти Monobank API:

| Ендпоінт                  | Метод | Опис                                      |
|---------------------------|-------|-------------------------------------------|
| `/api/order/create`       | POST  | Створення заявки на розстрочку            |
| `/api/v2/client/validate` | POST  | Валідація клієнта за номером телефону     |
| `/api/order/state`        | GET   | Отримання поточного стану заявки          |
| `/api/order/confirm`      | POST  | Підтвердження видачі товару               |
| `/api/order/reject`       | POST  | Відхилення/скасування заявки              |
| `/api/order/return`       | POST  | Повернення коштів клієнту                 |

Повна документація API: [https://monobank.ua/api-docs/chast](https://monobank.ua/api-docs/chast)

Sandbox URL: `https://u2-demo-ext.mono.st4g3.com`

---

## Ліцензія

[MIT](LICENSE.md) © 2026 Yaroslav Kozar

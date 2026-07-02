# WooCommerce Coupon Attempt Limiter

A lightweight WooCommerce plugin that limits repeated failed coupon attempts to reduce automated coupon guessing and abuse.

## Description

WooCommerce Coupon Attempt Limiter tracks failed coupon attempts and temporarily blocks repeated invalid attempts using WordPress transients.

The plugin is lightweight, privacy-conscious, and does not store coupon codes, customer data, or plain IP addresses.

## Features

- Limits repeated failed WooCommerce coupon attempts
- Temporary lock after too many failed attempts
- Uses WordPress transients
- Clears failed counter after successful coupon use
- No custom database tables
- No external API calls
- No JavaScript required
- Filterable limits and lock duration
- WooCommerce HPOS compatible
- Single-file plugin

## Requirements

- PHP 7.4+
- WordPress 6.0+
- WooCommerce 7.0+

## Installation

1. Create a folder named `woocommerce-coupon-attempt-limiter`.
2. Place `woocommerce-coupon-attempt-limiter.php` inside it.
3. Upload the folder to:

```text
wp-content/plugins/
```

4. Activate the plugin from WordPress admin.

## Usage / How it Works

Default settings:

- Failed attempts: `6`
- Counting window: `20 minutes`
- Lock duration: `30 minutes`

After too many failed coupon attempts, the customer context is temporarily blocked from applying coupons.

A successful coupon application clears the failed attempt counter.

## Data Storage

The plugin only stores temporary transient data:

- Failed attempt count
- Temporary lock marker

It does not store coupon codes, customer names, emails, or plain IP addresses.

## Development

Built with:

- WordPress Coding Standards
- Native WordPress APIs
- WooCommerce hooks
- WordPress transients
- Sanitized server input
- Escaped admin output
- Translation-ready strings
- HPOS-compatible architecture

## Hooks

- `woocommerce_coupon_is_valid`
- `woocommerce_coupon_error`
- `woocommerce_applied_coupon`

## Filters

### `wc_cal_max_failed_attempts`

Change the maximum failed attempts.

```php
add_filter(
	'wc_cal_max_failed_attempts',
	static function () {
		return 4;
	}
);
```

### `wc_cal_fail_window_ttl`

Change the failed attempt counting window.

```php
add_filter(
	'wc_cal_fail_window_ttl',
	static function () {
		return 15 * MINUTE_IN_SECONDS;
	}
);
```

### `wc_cal_lock_ttl`

Change the lock duration.

```php
add_filter(
	'wc_cal_lock_ttl',
	static function () {
		return HOUR_IN_SECONDS;
	}
);
```

### `wc_cal_locked_message`

Change the lock message.

```php
add_filter(
	'wc_cal_locked_message',
	static function () {
		return 'Too many failed coupon attempts. Please try again later.';
	}
);
```

## Future Improvements

- Admin settings page
- Optional allowlist for trusted roles
- Basic dashboard report for blocked attempts

## License

GPL-2.0-or-later

## Author

Amirreza Shayesteh Far

GitHub: https://github.com/amirrezashf

---

# محدودکننده تلاش کد تخفیف ووکامرس

یک افزونه سبک برای ووکامرس که تلاش‌های ناموفق و تکراری برای اعمال کد تخفیف را محدود می‌کند.

## توضیحات

افزونه WooCommerce Coupon Attempt Limiter تلاش‌های ناموفق اعمال کد تخفیف را بررسی می‌کند و بعد از چند تلاش ناموفق، کاربر را به‌صورت موقت محدود می‌کند.

این افزونه سبک است، از transientهای وردپرس استفاده می‌کند و کدهای تخفیف، اطلاعات مشتری یا IP خام را ذخیره نمی‌کند.

## ویژگی‌ها

- محدودسازی تلاش‌های ناموفق کوپن
- قفل موقت بعد از تلاش‌های زیاد
- استفاده از WordPress transients
- پاک شدن شمارنده بعد از اعمال موفق کوپن
- بدون جدول اختصاصی دیتابیس
- بدون API خارجی
- بدون نیاز به JavaScript
- امکان تغییر محدودیت‌ها با filter
- سازگار با WooCommerce HPOS
- معماری تک‌فایلی

## نیازمندی‌ها

- PHP 7.4+
- WordPress 6.0+
- WooCommerce 7.0+

## نصب

1. یک پوشه با نام `woocommerce-coupon-attempt-limiter` بسازید.
2. فایل `woocommerce-coupon-attempt-limiter.php` را داخل آن قرار دهید.
3. پوشه را در مسیر زیر آپلود کنید:

```text
wp-content/plugins/
```

4. افزونه را از پنل مدیریت وردپرس فعال کنید.

## نحوه استفاده / عملکرد افزونه

تنظیمات پیش‌فرض:

- تعداد تلاش ناموفق: `6`
- بازه شمارش: `20 دقیقه`
- مدت قفل موقت: `30 دقیقه`

بعد از تلاش‌های ناموفق زیاد، همان context مشتری به‌صورت موقت از اعمال کوپن محدود می‌شود.

اگر کوپن با موفقیت اعمال شود، شمارنده تلاش‌های ناموفق پاک می‌شود.

## ذخیره‌سازی داده

افزونه فقط داده موقت transient ذخیره می‌کند:

- تعداد تلاش ناموفق
- وضعیت قفل موقت

کد تخفیف، نام مشتری، ایمیل یا IP خام ذخیره نمی‌شود.

## توسعه

توسعه داده‌شده بر اساس:

- WordPress Coding Standards
- Native WordPress APIs
- WooCommerce hooks
- WordPress transients
- ورودی‌های sanitize شده
- خروجی‌های escape شده
- متن‌های آماده ترجمه
- معماری سازگار با HPOS

## هوک‌ها

- `woocommerce_coupon_is_valid`
- `woocommerce_coupon_error`
- `woocommerce_applied_coupon`

## فیلترها

### `wc_cal_max_failed_attempts`

تغییر تعداد تلاش ناموفق مجاز.

```php
add_filter(
	'wc_cal_max_failed_attempts',
	static function () {
		return 4;
	}
);
```

### `wc_cal_fail_window_ttl`

تغییر بازه زمانی شمارش تلاش‌ها.

```php
add_filter(
	'wc_cal_fail_window_ttl',
	static function () {
		return 15 * MINUTE_IN_SECONDS;
	}
);
```

### `wc_cal_lock_ttl`

تغییر مدت قفل موقت.

```php
add_filter(
	'wc_cal_lock_ttl',
	static function () {
		return HOUR_IN_SECONDS;
	}
);
```

### `wc_cal_locked_message`

تغییر پیام محدودسازی.

```php
add_filter(
	'wc_cal_locked_message',
	static function () {
		return 'تلاش‌های ناموفق زیادی ثبت شده است. لطفاً کمی بعد دوباره تلاش کنید.';
	}
);
```

## بهبودهای آینده

- صفحه تنظیمات ساده
- امکان allowlist برای نقش‌های مورد اعتماد
- گزارش ساده از تلاش‌های محدودشده

## مجوز

GPL-2.0-or-later

## نویسنده

Amirreza Shayesteh Far

GitHub: https://github.com/amirrezashf

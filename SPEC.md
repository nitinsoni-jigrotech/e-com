# Single-Vendor B2B Smartphone Parts E-Commerce — Architecture & Implementation Spec

## 1. Feature List
- **Stack**: Laravel 11, PHP 8.3, MySQL 8, Tailwind CSS v3, Laravel Breeze (Blade), File cache, Local `public` storage disk.
- **Auth & Roles**: Breeze authentication; single-vendor admin via `users.is_admin` + middleware; storefront supports both logged-in and guest checkout (name, phone, shop name, address, optional GST).
- **Device-First Catalog**: Brand -> Device Model -> Compatible Parts (`device_model_product` pivot with `part_code`); infinite nested Categories (`parent_id`); Quality Tiers (`Compatible`, `Compatible OLED`, `OG Grade`) with editable badge & warranty text.
- **Dynamic Variants & Wholesale Rules**: Admin-defined Attributes and Values; product variants with dedicated SKU, price, stock; variant-less products also supported; per-product `min_order_qty`, nullable `max_order_qty`, optional `qty_step`.
- **Search & Discovery**: Indexed search across part name, device model name, product `part_code`, pivot `part_code`, and variant SKU; live hero device-model autocomplete and chained Brand -> Model selector.
- **Cart, Coupons & Orders**: DB-backed cart (session/user); coupon engine (percent/fixed, min order, max discount, validity dates, usage limit); forward-only order status pipeline with logs and stock rollback on cancel.
- **Offline Payment & WhatsApp (`wa.me`)**: No payment gateway, QR, or Meta/Twilio API. Manual `payment_status` (`unpaid`/`paid`) + `payment_note`; order success and admin status updates open prefilled `https://wa.me/...` links via `WhatsAppMessageBuilder`.
- **CMS, Banners & Dynamic Theming**: Admin-managed homepage promo banners, 5 rich-text CMS pages (`privacy-policy`, `terms`, `refund-return-policy`, `about`, `contact`), and cached site settings (`site_name`, `site_logo`, `site_favicon`, `primary_color`, `secondary_color`, `accent_color`, `whatsapp_order_number`, `contact_email`, `contact_phone`, `contact_address`, `footer_text`, `social_links`).
- **Seeders**: 3 brands, 10 models, 20 parts (mixed variant/variant-less + `min_order_qty`), 3 quality tiers, nested categories, attributes/values, default settings, 5 CMS pages, 1 coupon, 1 admin (`admin@example.com` / `password`), 1 customer.
- **Out of Scope**: Payment gateways, QR codes, Meta/Twilio WhatsApp API, real-time courier tracking, automated refunds, multi-vendor.

## 2. Database Schema (Normalized)
- **`users`**: `id`, `name`, `email` (uniq), `password`, `phone` (nullable), `shop_name` (nullable), `gst_number` (nullable, len 15), `default_address` (text nullable), `is_admin` (bool default false), `remember_token`, `timestamps`.
- **`brands`**: `id`, `name`, `slug` (uniq), `logo_path` (nullable), `sort_order` (int default 0), `is_active` (bool default true), `timestamps`. Index: `(is_active, sort_order)`.
- **`device_models`**: `id`, `brand_id` (FK `brands.id` restrict), `name`, `slug`, `image_path` (nullable), `is_popular` (bool default false), `sort_order` (int default 0), `is_active` (bool default true), `timestamps`. Unique: `(brand_id, slug)`; Indexes: `(name)`, `(is_popular, is_active)`.
- **`categories`**: `id`, `parent_id` (nullable FK `categories.id` restrict), `name`, `slug` (uniq), `sort_order` (int default 0), `is_active` (bool default true), `timestamps`. Index: `(parent_id, is_active, sort_order)`.
- **`quality_tiers`**: `id`, `name`, `slug` (uniq), `badge_label`, `badge_color` (char 7), `warranty_text`, `sort_order` (int default 0), `is_active` (bool default true), `timestamps`.
- **`products`**: `id`, `category_id` (FK `categories.id` restrict), `quality_tier_id` (FK `quality_tiers.id` restrict), `name`, `slug` (uniq), `part_code` (string idx), `sku` (uniq nullable), `description` (text nullable), `price` (decimal 10,2), `stock` (unsigned int default 0), `min_order_qty` (unsigned int default 1), `max_order_qty` (unsigned int nullable), `qty_step` (unsigned int nullable), `has_variants` (bool default false), `is_active` (bool default true), `timestamps`. Indexes: `(name)`, `(part_code)`, `(category_id, is_active)`, `(quality_tier_id, is_active)`.
- **`device_model_product`**: `id`, `device_model_id` (FK `device_models.id` cascade), `product_id` (FK `products.id` cascade), `part_code` (nullable string idx), `timestamps`. Unique: `(device_model_id, product_id)`.
- **`product_images`**: `id`, `product_id` (FK `products.id` cascade), `path`, `alt_text` (nullable), `sort_order` (int default 0), `is_primary` (bool default false), `timestamps`. Index: `(product_id, sort_order)`.
- **`attributes`**: `id`, `name`, `slug` (uniq), `sort_order` (int default 0), `timestamps`.
- **`attribute_values`**: `id`, `attribute_id` (FK `attributes.id` cascade), `value`, `slug`, `sort_order` (int default 0), `timestamps`. Unique: `(attribute_id, slug)`.
- **`product_variants`**: `id`, `product_id` (FK `products.id` cascade), `sku` (uniq), `combination_key` (string), `label` (string), `price` (decimal 10,2), `stock` (unsigned int default 0), `is_active` (bool default true), `timestamps`. Unique: `(product_id, combination_key)`.
- **`attribute_value_product_variant`**: `product_variant_id` (FK `product_variants.id` cascade), `attribute_value_id` (FK `attribute_values.id` restrict). Composite PK: `(product_variant_id, attribute_value_id)`.
- **`coupons`**: `id`, `code` (uniq), `type` (enum `percent`,`fixed`), `value` (decimal 10,2), `min_order_amount` (decimal 10,2 default 0), `max_discount` (decimal 10,2 nullable), `starts_at` (datetime nullable), `ends_at` (datetime nullable), `usage_limit` (unsigned int nullable), `used_count` (unsigned int default 0), `is_active` (bool default true), `timestamps`. Index: `(code, is_active)`.
- **`carts`**: `id`, `user_id` (nullable FK `users.id` cascade), `session_id` (nullable idx), `coupon_id` (nullable FK `coupons.id` nullOnDelete), `timestamps`.
- **`cart_items`**: `id`, `cart_id` (FK `carts.id` cascade), `product_id` (FK `products.id` cascade), `product_variant_id` (nullable FK `product_variants.id` cascade), `variant_key` (unsigned bigint default 0), `qty` (unsigned int), `timestamps`. Unique: `(cart_id, product_id, variant_key)`.
- **`orders`**: `id`, `order_number` (uniq), `user_id` (nullable FK `users.id` nullOnDelete), `coupon_id` (nullable FK `coupons.id` nullOnDelete), `coupon_code` (nullable), `customer_name`, `customer_phone` (idx), `shop_name`, `shipping_address` (text), `gst_number` (nullable), `subtotal` (decimal 12,2), `discount_amount` (decimal 12,2 default 0), `total_amount` (decimal 12,2), `status` (enum `pending`,`confirmed`,`dispatched`,`delivered`,`cancelled`), `payment_status` (enum `unpaid`,`paid` default `unpaid`), `payment_note` (text nullable), `customer_note` (text nullable), `idempotency_key` (uniq nullable), `access_token` (char 64), `timestamps`. Indexes: `(status, created_at)`, `(payment_status)`.
- **`order_items`**: `id`, `order_id` (FK `orders.id` cascade), `product_id` (nullable FK `products.id` nullOnDelete), `product_variant_id` (nullable FK `product_variants.id` nullOnDelete), `product_name`, `variant_label` (nullable), `sku`, `part_code` (nullable), `quality_tier_name`, `unit_price` (decimal 10,2), `qty` (unsigned int), `line_total` (decimal 12,2), `timestamps`.
- **`order_status_logs`**: `id`, `order_id` (FK `orders.id` cascade), `from_status` (nullable), `to_status`, `changed_by` (nullable FK `users.id` nullOnDelete), `note` (nullable), `created_at`. Index: `(order_id, created_at)`.
- **`banners`**: `id`, `title`, `subtitle` (nullable), `image_path`, `link_url` (nullable), `cta_text` (nullable), `sort_order` (int default 0), `starts_at` (datetime nullable), `ends_at` (datetime nullable), `is_active` (bool default true), `timestamps`.
- **`settings`**: `id`, `key` (uniq), `value` (text nullable), `type` (enum `string`,`color`,`image`,`json`,`text`), `timestamps`.
- **`pages`**: `id`, `title`, `slug` (uniq), `content` (longText), `meta_title` (nullable), `meta_description` (nullable), `is_published` (bool default true), `timestamps`.

## 3. Routes & Modules
- **Storefront Module** (`HomeController`, `CatalogController`, `ProductController`, `SearchController`, `PageController`):
  - `GET /` (home hero, device search, brand grid, popular models, banners).
  - `GET /brands` and `GET /brands/{brand:slug}` (brand models listing).
  - `GET /brands/{brand:slug}/models/{model:slug}` (model parts listing with category & tier query filters).
  - `GET /parts/{product:slug}` (part detail, gallery, variant matrix, qty rules, compatible devices).
  - `GET /search` (full results across parts/models/codes) & `GET /api/device-search` (throttled JSON autocomplete for hero + brand->model dropdown).
  - `GET /pages/{page:slug}` (published CMS pages).
- **Cart & Checkout Module** (`CartController`, `CheckoutController`, `AccountOrderController`):
  - `GET /cart`, `POST /cart/items`, `PATCH /cart/items/{cartItem}`, `DELETE /cart/items/{cartItem}`, `POST /cart/coupon`, `DELETE /cart/coupon`.
  - `GET /checkout`, `POST /checkout` (validates guest/auth payload, creates order, redirects to signed/token-protected success URL).
  - `GET /checkout/success/{order:order_number}` (requires valid `token` query matching `access_token` or owning user).
  - `GET /account/orders` & `GET /account/orders/{order:order_number}` (Breeze `auth` middleware; customer order history).
- **Admin Module** (`/admin/*`, `auth` + `admin` middleware, `Admin\*` controllers):
  - `GET /admin` (dashboard KPIs: pending orders, unpaid totals, low-stock alerts).
  - Resource CRUD: `/admin/brands`, `/admin/models`, `/admin/categories`, `/admin/quality-tiers`, `/admin/attributes`, `/admin/products` (variants, images, device pivot), `/admin/coupons`, `/admin/banners`, `/admin/pages`.
  - Orders: `GET /admin/orders`, `GET /admin/orders/{order}`, `PATCH /admin/orders/{order}/status`, `PATCH /admin/orders/{order}/payment`.
  - Settings: `GET /admin/settings`, `PUT /admin/settings` (appearance, colours, WhatsApp number, contact, socials).

## 4. Order Flow, Status Transitions, Stock & Coupon Rules
- **Cart Merge**: On Breeze login, guest `session_id` cart merges into `user_id` cart while clamping quantities to valid min/max/step and active stock.
- **Wholesale Qty Rule**: Server enforces `qty >= min_order_qty`, `qty <= max_order_qty` (if not null), and `(qty - min_order_qty) % ($product->qty_step ?? 1) === 0` on cart add/update and checkout.
- **Checkout Transaction**: Wraps order creation in `DB::transaction`; checks `idempotency_key` first; locks product/variant rows (`FOR UPDATE`) in sorted ID order; verifies active status, stock >= qty, and wholesale rules; recomputes unit prices, subtotal, coupon discount, and `total_amount` from DB.
- **Stock Rules**: Variant products deduct/restore `product_variants.stock`; variant-less products deduct/restore `products.stock`. Stock deducts atomically on order creation (`pending`), and restores atomically ONLY on transition to `cancelled`.
- **Status Transitions**: Allowed forward transitions: `pending -> confirmed -> dispatched -> delivered`. `cancelled` allowed ONLY from `pending` or `confirmed`. `delivered` and `cancelled` are terminal. Every transition inserts a row in `order_status_logs` with `from_status`, `to_status`, `changed_by`, and optional `note`.
- **Coupon Rules**: Code normalized uppercase; validated server-side for `is_active`, `starts_at <= now <= ends_at`, `subtotal >= min_order_amount`, `used_count < usage_limit` (locked `FOR UPDATE`). Percent discount `round(subtotal * value / 100, 2)` capped by `max_discount` and `subtotal`; fixed discount capped by `subtotal`. Increments `used_count` on order place; decrements (min 0) if order cancelled.

## 5. WhatsApp `wa.me` Flow
- **Zero API Policy**: Pure `https://wa.me/<digits>?text=<rawurlencode($message)>` anchor/redirect links; no Meta Cloud API, Twilio, webhooks, or QR generation.
- **Service Class**: `App\Services\WhatsAppMessageBuilder` exposes `buildCustomerOrderMessage(Order $order): string`, `buildAdminStatusUpdateMessage(Order $order): string`, and `buildWaMeUrl(string $phone, string $message): string` (strips non-digits, prepends default country code `91` if 10-digit Indian mobile).
- **Customer Flow**: Checkout success page renders "Send order on WhatsApp" CTA targeting `settings.whatsapp_order_number` with order number, shop name, customer name/phone, GST (if provided), line items (`SKU`, variant, qty, price), discount, and total.
- **Admin Flow**: Admin order detail page renders "Send update on WhatsApp" CTA targeting `order.customer_phone` with status-specific template (`pending`, `confirmed`, `dispatched`, `delivered`, `cancelled`) including order number, current status, and payment reminder if `unpaid`.

## 6. Security
- **Input Validation**: Dedicated `FormRequest` classes for all storefront, cart, checkout, and admin routes; strict scalar/type/regex checks (phone digits, 15-char GST regex, hex color regex, strict enum values).
- **Mass Assignment & ORM**: Explicit `$fillable` on all Eloquent models (never `$guarded = []`); never pass `$request->all()` directly; `users.is_admin` excluded from `$fillable` and registration.
- **Authorization & Access Control**: `EnsureUserIsAdmin` middleware on all `/admin/*` routes; `OrderPolicy` ensuring customers view only own orders; guest success route protected by `64`-char `access_token` (`hash_equals`).
- **CSRF & Rate Limiting**: Laravel CSRF token on all non-GET routes; rate limiters on login/register (`5/min`), `/api/device-search` (`60/min`), `/cart/coupon` (`15/min`), and `POST /checkout` (`10/min` per IP/session).
- **Upload Validation**: Admin image uploads accept `jpeg,png,webp` (favicon also `ico`; SVG disallowed to prevent stored XSS), max `2048 KB`, validated via `mimes` + `getimagesize()`, saved with random UUID names on `public` disk.
- **HTML Sanitization & Error Hygiene**: Admin CMS `pages.content` sanitized on save via allowlist HTML sanitizer (stripping `<script>`, `<iframe>`, inline `on*` events, `javascript:` URIs); all other fields auto-escaped in Blade `{{ }}`; centralized exception handling in `bootstrap/app.php` returning structured `422`/`429` JSON on `/api/device-search` and safe generic error pages without stack traces when `APP_DEBUG=false`.

## 7. Caching Strategy (File Cache)
- **Driver**: Laravel `file` cache driver (`CACHE_STORE=file`); no Redis required.
- **Cached Keys**:
  - `settings.all` (TTL 24h): key-value map of all `settings` rows for global layout, CSS vars, and WhatsApp config.
  - `taxonomy.brands_active` (TTL 6h): active brands ordered by `sort_order` with popular models.
  - `taxonomy.categories_tree` (TTL 6h): active nested category tree (`parent_id` hierarchy) for menus/filters.
  - `taxonomy.quality_tiers` (TTL 6h): active quality tiers with badge and warranty text.
  - `storefront.active_banners` & `storefront.footer_pages` (TTL 6h): active dated banners and published CMS page slugs/titles.
- **Invalidation**: Model observers / admin service methods explicitly call `Cache::forget(...)` on relevant keys immediately after any admin create/update/delete on Settings, Brands, Models, Categories, Quality Tiers, Banners, or Pages.

## 8. Tailwind Design Tokens & CSS Variable Theming
- **Dynamic CSS Variables**: Base layout injects inline `:root` CSS variables from cached `settings` as space-separated RGB triplets (`--color-primary`, `--color-secondary`, `--color-accent`, `--color-surface`, `--color-ink`), falling back to safe defaults if unconfigured.
- **Tailwind Config (`tailwind.config.js`)**: Maps `colors.primary`, `colors.secondary`, `colors.accent`, `colors.surface`, `colors.ink` to `rgb(var(--color-*) / <alpha-value>)` so utility opacity classes (`bg-primary/10`, `text-primary`) work cleanly across v3.
- **Typography & Tokens**: Clean geometric sans (`Inter` / system fallback), tabular numbers (`tabular-nums`) for prices/SKUs/quantities, high-contrast neutral grays (`slate`), status tokens (`emerald` for OG/Paid, `amber` for Pending/Compatible OLED, `rose` for Unpaid/Low Stock).

## 9. UI/UX Spec (Repairfully-Inspired, Mobile-First)
- **Sticky Header & Footer**: Mobile-first sticky top bar with dynamic logo/site name, instant search input, cart item-count badge, and Breeze account link; footer renders brand contact details, social links, `footer_text`, and dynamic CMS page links.
- **Home Page**: High-visibility hero featuring live device-model autocomplete search widget alongside chained `Brand -> Model` dropdown selector; below hero: clickable Brand logo card grid, Popular Models quick cards, active Offers/Banners strip, and Quality Tier explainer strip.
- **Model Parts Page**: Breadcrumb (`Home > Brand > Model`), horizontal scrollable Category filter chips (nested path), Quality Tier filter chips, responsive product grid cards showing image, part name, `part_code`, tier badge, price, `"Min order: X pcs"`, stock status, and quick Add-to-Cart (or "Select Options" for variant parts).
- **Product Detail Page**: Multi-image gallery with thumbnails, Quality Tier badge + dedicated Warranty callout box, interactive Variant selector (disabling invalid/zero-stock combinations and updating SKU/price/stock live), wholesale Qty stepper (`min`/`max`/`step` + `"Min order: X pcs"` badge), Add-to-Cart button, and Compatible Device Models list.
- **Cart, Checkout & Success**: Line-item qty controls respecting wholesale steps, coupon input/feedback, guest/auth B2B shipping + shop + GST form, and order confirmation screen highlighting `"Send order on WhatsApp"`.

## 10. `.env` Keys List
- **Core & App**: `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_LOCALE`
- **Database (MySQL)**: `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- **Cache, Session & Filesystem**: `CACHE_STORE=file`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `FILESYSTEM_DISK=public`, `QUEUE_CONNECTION=sync`
- **Mail (Breeze resets)**: `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
- **App Defaults**: `DEFAULT_COUNTRY_CODE=91`, `WHATSAPP_FALLBACK_NUMBER`

## Audit Fixes
- **Stock Oversell & Deadlocks**: Replaced check-then-act stock decrements with `DB::transaction` + deterministic sorted `SELECT ... FOR UPDATE` locks + `stock >= qty` assertion; atomic stock restoration added on `pending`/`confirmed -> cancelled`.
- **Price & Total Tampering**: Stripped client price/discount inputs completely; checkout recomputes line prices, subtotal, coupon discount, and `total_amount` from locked DB rows and freezes snapshots in `order_items`.
- **Min/Max/Step Bypass**: Centralized `WholesaleQtyValidator` on both Cart endpoints and Checkout transaction (`min_order_qty`, `max_order_qty`, `(qty - min_order_qty) % qty_step === 0`), blocking invalid admin step/range configurations.
- **Coupon & Double-Submit Abuse**: Added `orders.idempotency_key` unique guard against double clicks, locked coupon rows (`FOR UPDATE`) to enforce `usage_limit` atomically, and decremented `used_count` if cancelled.
- **XSS in CMS/Settings & SVG Risk**: Enforced allowlist HTML sanitization on `pages.content` write, strict `#RRGGBB` regex on theme colour settings, Blade auto-escaping everywhere else, and disallowed `.svg` uploads.
- **File Upload Hardening**: Validated real image MIME + dimensions (`getimagesize()`), capped size at `2MB`, randomized filenames via UUID, and stored strictly under `public` disk without executing uploaded files.
- **Orphan Categories & Variant/Schema Integrity**: Applied DB `restrictOnDelete()` on `categories.parent_id`, `products.category_id`, and `attribute_value_product_variant.attribute_value_id` with cycle-detection on category update; added `cart_items.variant_key` (`0` sentinel) so MySQL unique index prevents duplicate variant-less cart rows; added `orders.access_token` (`hash_equals`) to prevent guest order IDOR.

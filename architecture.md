# Architecture Specification

Project Name: Firdous Parfums

Brand Aesthetic Notes: Firdous Parfums - Luxury Minimalist, Made-to-Order Perfumery

## 1. Purpose and Scope

This document is the Single Source of Truth for the perfume made-to-order commerce platform. It defines the target Laravel 13 architecture, database schema, Eloquent model contracts, business services, delivery rules, localization rules, admin responsibilities, and frontend integration boundaries.

The system does not keep stock for finished perfumes. Perfumes are compounded only after an order is placed. Inventory is tracked at the physical packaging level, primarily through empty bottle variants and optionally through sample vial stock for discovery sets.

## 2. Technology Baseline

- Backend: Laravel 13, PHP 8.3. The current project dependency is `laravel/framework:^13.8`, with `composer.lock` resolving Laravel Framework `v13.16.1`.
- Frontend: Inertia.js with Vue.js 3 Composition API.
- Rendering: Inertia SSR enabled through the Laravel/Vite SSR entrypoint.
- Admin panel: Laravel Filament v3.
- Database: MySQL 8.0+ or PostgreSQL 15+ supported; production should standardize on one engine before migration generation.
- Localization:
  - Database content: Spatie Laravel-Translatable.
  - Static UI content: Laravel JSON translation files.
  - Supported locales: `az`, `ru`, `en`.
  - Default locale: `az`.
- Money:
  - Stored in AZN using `decimal` columns.
  - Never stored or calculated as floating point.
  - Application services should use string decimal values, integer minor units internally, or a Money value object.

## 3. Global Domain Rules

1. The application sells configurable perfume orders, not prebuilt SKUs.
2. Product price is calculated at runtime from perfume oil cost and selected bottle variant cost.
3. Bottle stock is reduced only when an order is confirmed or otherwise reaches the configured inventory reservation state.
4. Order items must snapshot every customer-facing configuration value required to reproduce the purchased item later.
5. Translatable database fields must always contain at least the default `az` translation before the record is considered publishable.
6. Public catalog queries must exclude inactive products.
7. Admin users may manage inactive products, bottle stock, pricing inputs, delivery configuration, discovery set price, and localized content.

## 4. Database Schema

### 4.1 Schema Conventions

- Primary keys are unsigned 64-bit auto-incrementing IDs created with Laravel `bigIncrements`.
- Foreign keys use unsigned 64-bit integers created with Laravel `foreignId`.
- All tables should use UTF-8 full Unicode collation.
- All domain tables should include `created_at timestamp nullable` and `updated_at timestamp nullable` unless explicitly marked as a pure pivot table.
- Enum columns may be implemented as native database enums or string columns with Laravel validation. If portability is prioritized, use `string` plus application-level enum classes.
- JSON columns must be valid JSON and cast to arrays in Eloquent.
- Monetary columns must use `decimal` with the precision specified below.
- Deletions should be hard deletes unless a future retention policy introduces `softDeletes`.

### 4.2 `languages`

This table is optional. The preferred implementation is configuration-driven locale support via `config/app.php`, `config/translatable.php`, and JSON translation files. Create this table only if admin-managed locale metadata is required.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Language row identifier. |
| `code` | `string(5)` | no | none | unique | Locale code: `az`, `ru`, or `en`. |
| `name` | `string(64)` | no | none | none | Human-readable language name. |
| `is_default` | `boolean` | no | `false` | indexed | Exactly one row should be true if table is used. |
| `is_active` | `boolean` | no | `true` | indexed | Whether locale is available publicly. |
| `created_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

### 4.3 `notes`

Perfume notes used in top, heart, and base pyramid assignments.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Note identifier. |
| `name` | `json` | no | none | translatable | Localized note name keyed by locale. |
| `slug` | `string(255)` | no | none | unique | Stable URL/admin identifier. |
| `created_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

Validation:

- `name.az`: required string, max 255.
- `name.ru`, `name.en`: nullable string, max 255.
- `slug`: required alpha-dash string, max 255, globally unique.

### 4.4 `products`

Perfume oil catalog. Each product represents a perfume formula/oil, not a stocked finished bottle.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Product identifier. |
| `title` | `json` | no | none | translatable | Localized product title. |
| `slug` | `string(255)` | no | none | unique | Public route identifier. |
| `description` | `json` | no | none | translatable | Localized product description. |
| `oil_price_per_ml` | `decimal(8,2)` | no | none | `>= 0` | Cost added per milliliter for this perfume oil. |
| `is_active` | `boolean` | no | `true` | indexed | Public availability flag. |
| `tags` | `json` | yes | `null` | indexed where supported | Quiz and discovery metadata. |
| `created_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

Validation:

- `title.az`: required string, max 255.
- `description.az`: required string.
- `oil_price_per_ml`: required decimal with 2 fractional digits, min `0.00`, max `999999.99`.
- `tags`: nullable array of lowercase string identifiers.
- `is_active`: boolean.

Recommended indexes:

- `products(is_active)`.
- JSON index for `tags` if the selected database engine supports it.

### 4.5 `note_product`

Pivot table defining each product's note pyramid.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `product_id` | `foreignId` | no | none | references `products.id`, cascade delete | Product in the note assignment. |
| `note_id` | `foreignId` | no | none | references `notes.id`, cascade delete | Note assigned to the product. |
| `type` | `enum('top','heart','base')` | no | none | indexed | Pyramid layer. |

Constraints:

- Composite primary key or unique index: `unique(product_id, note_id, type)`.
- No timestamps are required unless the admin audit trail later requires them.

### 4.6 `bottle_designs`

Visual bottle design family. A design can have multiple volume-specific variants.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Bottle design identifier. |
| `name` | `json` | no | none | translatable | Localized bottle design name. |
| `description` | `json` | yes | `null` | translatable | Localized optional description. |
| `created_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

Validation:

- `name.az`: required string, max 255.
- `description.*`: nullable string.

### 4.7 `bottle_variants`

Physical empty bottle inventory for a specific design and volume.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Bottle variant identifier. |
| `bottle_design_id` | `foreignId` | no | none | references `bottle_designs.id`, cascade delete | Parent design. |
| `volume_ml` | `integer unsigned` | no | none | `> 0` | Bottle volume, for example `10`, `20`, `30`. |
| `bottle_price` | `decimal(8,2)` | no | none | `>= 0` | Static cost of this bottle volume/design. |
| `stock` | `integer unsigned` | no | `0` | `>= 0`, indexed | Available empty bottles in storage. |
| `created_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

Constraints:

- Unique index: `unique(bottle_design_id, volume_ml)`.
- Stock must never become negative. Enforce through transactions and conditional updates.

### 4.8 `product_images`

Image matrix allowing the storefront to change product imagery when the customer selects a bottle design.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Product image identifier. |
| `product_id` | `foreignId` | no | none | references `products.id`, cascade delete | Product owning the image. |
| `bottle_design_id` | `foreignId` | no | none | references `bottle_designs.id`, cascade delete | Design represented in the image. |
| `image_path` | `string(2048)` | no | none | none | Storage disk path or CDN-relative path. |
| `is_default` | `boolean` | no | `false` | indexed | Whether this is the fallback image. |
| `created_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

Constraints:

- At most one default image per product should be enforced by application logic or a partial unique index where supported.
- Recommended unique index: `unique(product_id, bottle_design_id, image_path)`.

### 4.9 `orders`

Customer order header and delivery/payment aggregate.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Order identifier. |
| `order_number` | `string(32)` | no | none | unique | Human-facing number, e.g. `FIRDOUS-2026-XXXXX`. |
| `customer_name` | `string(255)` | no | none | none | Customer full name. |
| `customer_phone` | `string(32)` | no | none | indexed | Customer phone in normalized display format. |
| `customer_email` | `string(255)` | yes | `null` | indexed nullable | Customer email. |
| `delivery_method` | `enum('sumgayit_courier','baku_metro_inside','baku_metro_outside','national_post')` | no | none | indexed | Selected delivery method. |
| `metro_station` | `string(255)` | yes | `null` | indexed nullable | Required for Baku metro delivery methods. |
| `delivery_address_notes` | `text` | yes | `null` | none | Custom orientation or landmark instructions. |
| `delivery_date` | `date` | no | none | indexed | Requested delivery date. |
| `delivery_slot` | `string(32)` | no | none | indexed | Requested time slot, e.g. `06:00-10:00`. |
| `total_price` | `decimal(10,2)` | no | none | `>= 0` | Final order total including delivery. |
| `status` | `enum('new','confirmed','in_production','ready_for_delivery','dispatched','completed','cancelled')` | no | `new` | indexed | Fulfillment state. |
| `payment_method` | `enum('cash_on_delivery','card_transfer_on_delivery','card_prepayment')` | no | none | indexed | Selected payment method. |
| `payment_status` | `enum('pending','paid','failed')` | no | `pending` | indexed | Payment state. |
| `created_at` | `timestamp` | yes | `null` | indexed | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

Recommended composite indexes:

- `orders(delivery_date, delivery_slot, status)`.
- `orders(customer_phone, created_at)`.
- `orders(order_number)`.

Order number generation:

- Format: `FIRDOUS-{YYYY}-{sequence}`.
- `sequence` should be a zero-padded, collision-safe numeric or random segment.
- Generation must run inside a retry loop on unique constraint violation.

### 4.10 `order_items`

Line items for configured perfume bottles and discovery sets.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Order item identifier. |
| `order_id` | `foreignId` | no | none | references `orders.id`, cascade delete | Parent order. |
| `product_id` | `foreignId` | no for perfume items; nullable only if discovery set uses aggregate row | none | references `products.id`, restrict delete | Purchased product. |
| `bottle_variant_id` | `foreignId` | no for perfume items; nullable only if discovery set uses aggregate row | none | references `bottle_variants.id`, restrict delete | Selected bottle variant. |
| `quantity` | `integer unsigned` | no | `1` | `>= 1` | Number of identical configured units. |
| `price_at_purchase` | `decimal(8,2)` | no | none | `>= 0` | Snapshotted unit price at purchase time. |
| `configuration_snapshot` | `json` | no | none | valid JSON | Immutable metadata required to reproduce the purchase. |
| `created_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

Important compatibility note:

- The requested schema lists `product_id` and `bottle_variant_id` as required. For discovery sets, prefer representing each selected sample as a normal item if sample vial variants are modelled as bottle variants. If a single aggregate discovery set row is required, make these two columns nullable and enforce item type rules through validation. The preferred Laravel implementation should add an `item_type` enum only if the product owner approves a schema extension.

Required `configuration_snapshot` shape for normal perfume items:

- `type`: string, value `perfume`.
- `product_id`: integer.
- `product_title`: object with `az`, `ru`, `en` keys where available.
- `product_slug`: string.
- `bottle_variant_id`: integer.
- `bottle_design_id`: integer.
- `bottle_design_name`: localized object.
- `volume_ml`: integer.
- `oil_price_per_ml`: decimal string.
- `bottle_price`: decimal string.
- `calculated_unit_price`: decimal string.
- `selected_locale`: string.

Required `configuration_snapshot` shape for discovery set aggregate rows:

- `type`: string, value `discovery_set`.
- `selected_product_ids`: array of exactly 5 integers.
- `selected_product_titles`: array of localized title objects.
- `flat_price`: decimal string.
- `sample_vial_stock_tracked`: boolean.
- `selected_locale`: string.

### 4.11 `waitlists`

Demand analytics and customer notification queue for unavailable bottle/product combinations.

| Column | Type | Null | Default | Constraints | Description |
| --- | --- | --- | --- | --- | --- |
| `id` | `bigIncrements` | no | auto | primary key | Waitlist identifier. |
| `product_id` | `foreignId` | no | none | references `products.id`, cascade delete | Desired product. |
| `bottle_variant_id` | `foreignId` | no | none | references `bottle_variants.id`, cascade delete | Desired bottle variant. |
| `customer_phone` | `string(32)` | no | none | indexed | Customer phone to notify. |
| `status` | `enum('pending','notified')` | no | `pending` | indexed | Waitlist notification state. |
| `created_at` | `timestamp` | yes | `null` | indexed | Laravel timestamp. |
| `updated_at` | `timestamp` | yes | `null` | none | Laravel timestamp. |

Recommended indexes:

- `waitlists(product_id, bottle_variant_id, status)`.
- `waitlists(customer_phone, status)`.
- Optional duplicate prevention: `unique(product_id, bottle_variant_id, customer_phone, status)` for pending rows only if supported.

## 5. Eloquent Model Contracts

### 5.1 Shared Model Rules

- All translatable models must use `Spatie\Translatable\HasTranslations`.
- Translatable attributes must be declared through `$translatable`.
- JSON fields must be cast to `array`.
- Boolean fields must be cast to `bool`.
- Decimal fields should be cast to `decimal:2`.
- Date-only fields should be cast to `date:Y-m-d`.
- PHP backed enums should be used for domain enums:
  - `NoteType`.
  - `DeliveryMethod`.
  - `OrderStatus`.
  - `PaymentMethod`.
  - `PaymentStatus`.
  - `WaitlistStatus`.

### 5.2 `Note`

Table: `notes`.

Attributes:

- `id`: int.
- `name`: array<string,string>, translatable.
- `slug`: string.

Relationships:

- `products()`: `BelongsToMany<Product>` through `note_product` with pivot attribute `type`.
- `topProducts()`: optional filtered `BelongsToMany<Product>` where pivot `type = top`.
- `heartProducts()`: optional filtered `BelongsToMany<Product>` where pivot `type = heart`.
- `baseProducts()`: optional filtered `BelongsToMany<Product>` where pivot `type = base`.

### 5.3 `Product`

Table: `products`.

Attributes:

- `id`: int.
- `title`: array<string,string>, translatable.
- `slug`: string.
- `description`: array<string,string>, translatable.
- `oil_price_per_ml`: string decimal.
- `is_active`: bool.
- `tags`: array<int,string>|null.

Relationships:

- `notes()`: `BelongsToMany<Note>` through `note_product` with pivot attribute `type`.
- `topNotes()`: `BelongsToMany<Note>` filtered by pivot `type = top`.
- `heartNotes()`: `BelongsToMany<Note>` filtered by pivot `type = heart`.
- `baseNotes()`: `BelongsToMany<Note>` filtered by pivot `type = base`.
- `images()`: `HasMany<ProductImage>`.
- `defaultImage()`: `HasOne<ProductImage>` where `is_default = true`.
- `orderItems()`: `HasMany<OrderItem>`.
- `waitlists()`: `HasMany<Waitlist>`.

Scopes:

- `active()`: filters `is_active = true`.
- `matchingTags(array $tags)`: filters by tag overlap using database-specific JSON operations.

### 5.4 `BottleDesign`

Table: `bottle_designs`.

Attributes:

- `id`: int.
- `name`: array<string,string>, translatable.
- `description`: array<string,string>|null, translatable.

Relationships:

- `variants()`: `HasMany<BottleVariant>`.
- `images()`: `HasMany<ProductImage>`.
- `products()`: `BelongsToMany<Product>` through `product_images` only for image availability, not catalog ownership.

### 5.5 `BottleVariant`

Table: `bottle_variants`.

Attributes:

- `id`: int.
- `bottle_design_id`: int.
- `volume_ml`: int.
- `bottle_price`: string decimal.
- `stock`: int.

Relationships:

- `design()`: `BelongsTo<BottleDesign>`.
- `orderItems()`: `HasMany<OrderItem>`.
- `waitlists()`: `HasMany<Waitlist>`.

Runtime attributes:

- `is_in_stock`: bool, computed from `stock > 0`.

Inventory behavior:

- Stock reservation must use a transaction and conditional update: update only when `stock >= requested_quantity`.
- On order cancellation before dispatch, reserved stock should be released according to the configured reservation state.

### 5.6 `ProductImage`

Table: `product_images`.

Attributes:

- `id`: int.
- `product_id`: int.
- `bottle_design_id`: int.
- `image_path`: string.
- `is_default`: bool.

Relationships:

- `product()`: `BelongsTo<Product>`.
- `bottleDesign()`: `BelongsTo<BottleDesign>`.

### 5.7 `Order`

Table: `orders`.

Attributes:

- `id`: int.
- `order_number`: string.
- `customer_name`: string.
- `customer_phone`: string.
- `customer_email`: string|null.
- `delivery_method`: `DeliveryMethod`.
- `metro_station`: string|null.
- `delivery_address_notes`: string|null.
- `delivery_date`: date.
- `delivery_slot`: string.
- `total_price`: string decimal.
- `status`: `OrderStatus`.
- `payment_method`: `PaymentMethod`.
- `payment_status`: `PaymentStatus`.

Relationships:

- `items()`: `HasMany<OrderItem>`.

State transitions:

- `new -> confirmed`.
- `confirmed -> in_production`.
- `in_production -> ready_for_delivery`.
- `ready_for_delivery -> dispatched`.
- `dispatched -> completed`.
- Any non-completed state may transition to `cancelled` if business policy allows.

Inventory reservation:

- Recommended default: reserve bottle stock when transitioning from `new` to `confirmed`.
- If card prepayment is required before confirmation, reserve after successful payment authorization.

### 5.8 `OrderItem`

Table: `order_items`.

Attributes:

- `id`: int.
- `order_id`: int.
- `product_id`: int|null depending on discovery set representation.
- `bottle_variant_id`: int|null depending on discovery set representation.
- `quantity`: int.
- `price_at_purchase`: string decimal.
- `configuration_snapshot`: array<string,mixed>.

Relationships:

- `order()`: `BelongsTo<Order>`.
- `product()`: `BelongsTo<Product>`.
- `bottleVariant()`: `BelongsTo<BottleVariant>`.

Price semantics:

- `price_at_purchase` stores the unit price, not line total.
- Line total is `price_at_purchase * quantity`.
- The order total is the sum of line totals plus delivery cost and any approved adjustments.

### 5.9 `Waitlist`

Table: `waitlists`.

Attributes:

- `id`: int.
- `product_id`: int.
- `bottle_variant_id`: int.
- `customer_phone`: string.
- `status`: `WaitlistStatus`.

Relationships:

- `product()`: `BelongsTo<Product>`.
- `bottleVariant()`: `BelongsTo<BottleVariant>`.

## 6. Core Business Services

### 6.1 Pricing Service

Service name: `App\Services\Pricing\PerfumePricingService`.

Primary responsibility:

- Calculate customer-facing unit prices for product and bottle variant combinations.
- Produce immutable pricing breakdowns for order item snapshots.

Formula:

`final_price = (bottle_variant.volume_ml * product.oil_price_per_ml) + bottle_variant.bottle_price`

Inputs:

- `Product $product`.
- `BottleVariant $bottleVariant`.
- Optional quantity only for totals, never for unit price mutation.

Output:

- `oil_component`: decimal string with 2 fractional digits.
- `bottle_component`: decimal string with 2 fractional digits.
- `unit_price`: decimal string with 2 fractional digits.
- `currency`: string, value `AZN`.

Rules:

1. `oil_price_per_ml`, `volume_ml`, and `bottle_price` must be read from persisted models at calculation time.
2. Calculated prices must be rounded to exactly 2 decimal places using a consistent decimal rounding mode.
3. The frontend may display calculated prices returned by the backend but must not be the source of truth.
4. `order_items.price_at_purchase` must snapshot the calculated unit price.
5. Historical order totals must never be recalculated from current catalog prices.
6. A virtual Eloquent accessor may expose display pricing, but checkout and order creation must call the dedicated service.

### 6.2 Delivery and Capacity Service

Service name: `App\Services\Delivery\DeliveryAvailabilityService`.

Configuration:

- `delivery.max_orders_per_slot`: integer, default `2`.
- `delivery.methods`: associative configuration for method cost, weekday slots, weekend slots, and validation rules.

Required constant:

- `MAX_ORDERS_PER_SLOT = 2` as the default application-level value. The runtime value should be configurable through `config/delivery.php`.

Delivery methods:

| Method | Cost | Weekday availability | Weekend availability | Required extra fields |
| --- | --- | --- | --- | --- |
| `sumgayit_courier` | `0.00` AZN | `06:00-10:00`, `18:00-00:00` | `09:00-22:00` | none |
| `baku_metro_inside` | `3.00` AZN | only slots after `19:30` | all day slots | `metro_station` |
| `baku_metro_outside` | `4.00` AZN | only slots after `19:30` | all day slots | `metro_station`, `delivery_address_notes` |
| `national_post` | `3.00` AZN | available by configured postal slots | available by configured postal slots | delivery address notes recommended |

Slot definitions:

- Weekday means Monday through Friday.
- Weekend means Saturday and Sunday.
- Baku weekday slots must start at or after `19:30`.
- Weekend all-day slot should be represented as `09:00-22:00` unless the admin config defines finer slots.
- Slot labels must be stable strings because capacity lookup uses `orders.delivery_slot`.

Capacity rule:

1. When the frontend requests slots for a selected date and delivery method, the backend computes all method/date-valid slots.
2. For each candidate slot, count orders where:
   - `delivery_date = selected_date`.
   - `delivery_slot = candidate_slot`.
   - `status` is not `cancelled`.
3. If `count >= MAX_ORDERS_PER_SLOT`, the slot is invalid and must not be selectable.
4. The same capacity check must run again during checkout inside a database transaction.
5. Checkout must fail with a validation error if the selected slot became full after the frontend rendered availability.

Delivery total rule:

- `orders.total_price = sum(order item line totals) + delivery cost`.
- `national_post` cost includes custom boxing overhead and must not add a second boxing fee unless a future pricing rule is approved.

### 6.3 Order Creation Service

Service name: `App\Services\Order\OrderCreationService`.

Responsibilities:

- Validate customer data, delivery method, slot capacity, payment method, and item availability.
- Generate `order_number`.
- Calculate item prices through `PerfumePricingService`.
- Calculate delivery price through `DeliveryAvailabilityService`.
- Persist `orders` and `order_items`.
- Create item configuration snapshots.
- Reserve bottle stock when the order reaches the configured reservation state.

Transaction boundaries:

1. Begin database transaction.
2. Revalidate selected delivery slot capacity.
3. Lock relevant `bottle_variants` rows for update or perform atomic conditional stock decrement.
4. Calculate prices using persisted product and bottle variant records.
5. Insert order.
6. Insert order items.
7. Commit transaction.
8. Dispatch notifications/events after commit.

Failure handling:

- If any bottle variant lacks stock, abort with validation errors and do not create a partial order.
- If slot capacity is exceeded, abort with a slot-specific validation error.
- If order number collision occurs, retry generation before failing.

### 6.4 Inventory Service

Service name: `App\Services\Inventory\BottleInventoryService`.

Responsibilities:

- Check bottle availability.
- Reserve bottle stock for confirmed orders.
- Release stock for eligible cancellations.
- Expose low-stock information for Filament admin widgets.
- Trigger waitlist notifications when stock is replenished.

Rules:

- Stock decrement quantity is `order_items.quantity`.
- Stock decrement applies to bottle variants, not products.
- Product oil has no stock table in the current model.
- Waitlist entries are analytical and notification-oriented; they do not reserve inventory.

### 6.5 Discovery Set Service

Service name: `App\Services\DiscoverySet\DiscoverySetService`.

Feature:

- Customers can build a sample box by selecting exactly 5 custom `product_id` values.

Validation:

- Request must contain `product_ids` as an array of exactly 5 integers.
- All selected products must exist and be active.
- Duplicate products should be rejected unless the business explicitly allows repeated samples.
- Flat price must be read from admin configuration, not hard-coded.

Pricing:

- Use `settings.discovery_set.flat_price` as a decimal string in AZN.
- Discovery set price does not use the standard perfume bottle formula.

Persistence options:

Preferred option:

- Create one aggregate `order_items` row with `configuration_snapshot.type = discovery_set`, `selected_product_ids`, titles, and flat price.
- This requires allowing nullable `product_id` and `bottle_variant_id` for aggregate rows or adding an approved `item_type` enum.

Strict schema option:

- Create five `order_items` rows, one per selected product, using a dedicated sample vial `bottle_variant_id`.
- Divide or allocate the configured flat price across rows in a deterministic way.
- Store the full selected ID list in every row or in a parent-level metadata structure if added later.

Inventory:

- If sample vials are tracked, decrement the configured sample vial variant stock by 5 per discovery set.
- If sample vials are not tracked, store `sample_vial_stock_tracked = false` in `configuration_snapshot`.

### 6.6 Quiz Engine Service

Service name: `App\Services\Quiz\QuizRecommendationService`.

Input:

- `tags`: array<int,string> from the Vue questionnaire.

Normalization:

- Lowercase all tags.
- Trim whitespace.
- Remove empty values.
- Deduplicate.
- Reject unknown tags if the admin maintains a controlled tag vocabulary.

Matching algorithm:

1. Query active products where `products.tags` intersects with submitted tags.
2. For each candidate product, compute `match_count = count(intersection(product.tags, submitted_tags))`.
3. Sort by `match_count desc`.
4. Apply deterministic tie-breakers:
   - higher product priority if an admin priority field is later added;
   - otherwise newest active product;
   - otherwise `id asc`.
5. Return a limited collection suitable for the quiz results UI.

Database strategy:

- MySQL: use JSON functions such as `JSON_OVERLAPS` where available, then compute exact score in PHP or SQL.
- PostgreSQL: use `jsonb` or array-compatible operators with a GIN index if tags become high volume.
- Portable fallback: filter active products, then score tags in PHP for small catalog sizes.

Response shape:

- Product ID.
- Localized title.
- Slug.
- Default image URL.
- Matching tags.
- Match count.
- Available bottle variants and runtime prices.

## 7. Localization Architecture

### 7.1 Supported Locales

- `az`: default and fallback locale.
- `ru`: public locale.
- `en`: public locale.

Laravel configuration:

- `config/app.php`: `locale = az`, `fallback_locale = az`.
- `config/translatable.php`: supported locales must be `['az', 'ru', 'en']`.
- Static translations live in:
  - `lang/az.json`.
  - `lang/ru.json`.
  - `lang/en.json`.

### 7.2 Translatable Models

Models using Spatie Laravel-Translatable:

- `Note`: `name`.
- `Product`: `title`, `description`.
- `BottleDesign`: `name`, `description`.

Rules:

1. Admin forms must expose `az`, `ru`, and `en` inputs for every translatable field.
2. `az` is required for public content.
3. Missing non-default translations should fall back to `az`.
4. Slugs are not translatable in the initial architecture. One canonical slug per record avoids route ambiguity.
5. Search should initially target the current locale and may fall back to `az`.

### 7.3 Inertia Locale Handling

- Locale should be determined from route prefix, session, or explicit locale switcher. The selected strategy must be consistent across SSR and browser navigation.
- Shared Inertia props must include:
  - current locale.
  - supported locales.
  - static UI translations required by the rendered page.
- SSR must receive the same locale context as the HTTP request.

## 8. Frontend and API Boundaries

### 8.1 Public Inertia Pages

Expected page groups:

- Catalog listing.
- Product detail.
- Bottle design and volume configurator.
- Cart or checkout flow.
- Delivery method and slot selector.
- Discovery set builder.
- Quiz questionnaire and results.
- Waitlist registration form.

### 8.2 Runtime Product Configurator

The product detail page must receive:

- Active product details.
- Notes grouped by `top`, `heart`, and `base`.
- Bottle designs with variants.
- Current bottle stock indicators.
- Product image matrix keyed by `bottle_design_id`.
- Backend-calculated prices for each active bottle variant.

UI behavior:

- When customer changes bottle design, frontend swaps image using `product_images`.
- When customer changes variant, frontend updates displayed price from backend-provided pricing data.
- Checkout submission must send IDs and quantities only; backend recalculates all prices.

### 8.3 Delivery Slot Endpoint

Endpoint responsibility:

- Accept `delivery_method` and `delivery_date`.
- Return valid slots after method rules and capacity filtering.
- Include delivery cost.
- Include reason codes for unavailable slots if the UI needs disabled-state explanations.

No slot returned by this endpoint is guaranteed until checkout transaction completes.

### 8.4 Discovery Set Endpoint

Endpoint responsibility:

- Accept exactly 5 product IDs.
- Validate active products.
- Return selected product previews and flat price.
- On checkout, persist the selected IDs in `configuration_snapshot`.

### 8.5 Quiz Endpoint

Endpoint responsibility:

- Accept normalized or raw questionnaire tags.
- Return ranked product recommendations.
- Do not mutate product data.
- Do not expose inactive products.

## 9. Filament v3 Admin Architecture

### 9.1 Resources

Required Filament resources:

- `NoteResource`.
- `ProductResource`.
- `BottleDesignResource`.
- `BottleVariantResource`, optionally nested under bottle designs.
- `ProductImageResource`, optionally managed through product relation managers.
- `OrderResource`.
- `WaitlistResource`.
- Settings page for delivery configuration and discovery set price.

### 9.2 Product Admin

Product form fields:

- Translatable title.
- Slug with uniqueness validation.
- Translatable description.
- Oil price per ml.
- Active toggle.
- Tags JSON/tag input.
- Notes relation manager grouped by pyramid type.
- Images relation manager by bottle design.

Admin constraints:

- Product cannot be public unless `title.az`, `description.az`, and at least one default image are present.
- Tags should use a controlled list if quiz quality becomes important.

### 9.3 Bottle Admin

Bottle design fields:

- Translatable name.
- Translatable optional description.

Bottle variant fields:

- Volume in ml.
- Bottle price.
- Stock.

Admin constraints:

- Duplicate volume per design is prohibited.
- Stock updates should be auditable at application level if inventory operations become operationally sensitive.

### 9.4 Order Admin

Order resource must expose:

- Order number.
- Customer contact details.
- Delivery method, date, slot, station, and notes.
- Payment method and status.
- Fulfillment status.
- Order items and configuration snapshots.
- Calculated totals.

Allowed actions:

- Confirm order.
- Move to production.
- Mark ready for delivery.
- Dispatch.
- Complete.
- Cancel with optional inventory release.

## 10. Validation Rules

### 10.1 Checkout Validation

- `customer_name`: required string, max 255.
- `customer_phone`: required string, max 32.
- `customer_email`: nullable email, max 255.
- `delivery_method`: required enum.
- `metro_station`: required for `baku_metro_inside` and `baku_metro_outside`; otherwise nullable.
- `delivery_address_notes`: required for `baku_metro_outside`; nullable for other methods.
- `delivery_date`: required date, not in the past.
- `delivery_slot`: required string and must be available for selected method/date.
- `payment_method`: required enum.
- Items: at least one valid perfume item or one valid discovery set item.

### 10.2 Perfume Item Validation

- `product_id`: required integer, exists in active products.
- `bottle_variant_id`: required integer, exists in bottle variants with stock for requested quantity.
- `quantity`: required integer, min 1.

### 10.3 Waitlist Validation

- `product_id`: required integer, exists in products.
- `bottle_variant_id`: required integer, exists in bottle variants.
- `customer_phone`: required string, max 32.
- Waitlist should be accepted only when the requested bottle variant has no available stock.

## 11. Events, Jobs, and Notifications

Recommended domain events:

- `OrderCreated`.
- `OrderConfirmed`.
- `OrderCancelled`.
- `BottleStockReplenished`.
- `WaitlistCustomerNotified`.

Recommended jobs:

- Send order confirmation notification.
- Send admin new order notification.
- Notify waitlist customers when stock is replenished.

Notification channels:

- Email if customer email exists.
- SMS or WhatsApp integration can be introduced behind a notification service contract.
- Admin notifications through Filament database notifications or mail.

## 12. Security and Data Integrity

- Public checkout must never trust frontend prices.
- All order creation operations must run inside database transactions.
- Stock decrement must be atomic.
- Admin routes must require authenticated Filament users.
- Customer phone and email should be normalized before persistence.
- Rate-limit checkout, waitlist, quiz, and discovery set endpoints.
- Validate uploaded product images through Laravel file validation and store them on a configured disk.
- Do not expose raw internal configuration snapshots beyond authenticated admin views.

## 13. Testing Expectations

Architecture-level test coverage should include:

- Pricing service formula and decimal rounding.
- Delivery slot generation for each delivery method on weekdays and weekends.
- Slot capacity invalidation when count reaches `MAX_ORDERS_PER_SLOT`.
- Checkout transaction rejecting full slots.
- Bottle stock decrement and release rules.
- Discovery set validation requiring exactly 5 products.
- Quiz ranking by tag intersection count.
- Localization fallback for translatable content.

End-to-end scenarios:

1. Customer configures a perfume, selects an available slot, places an order, and stock is reserved.
2. Customer attempts to select a full slot and receives validation feedback.
3. Customer joins waitlist for an out-of-stock bottle variant.
4. Customer builds a discovery set with exactly five active products.
5. Customer completes quiz and receives ranked active product recommendations.

## 14. Open Implementation Decisions

The following decisions must be finalized before writing migrations:

1. Whether discovery sets require a schema extension such as `order_items.item_type` or nullable `product_id` and `bottle_variant_id`.
2. Whether order stock is reserved at `new`, `confirmed`, or after successful card prepayment.
3. Whether locale handling uses route prefixes or session-based locale persistence.
4. Whether production database is MySQL or PostgreSQL, which affects JSON indexing and enum strategy.
5. Whether bottle stock changes require a dedicated inventory ledger table for auditability.

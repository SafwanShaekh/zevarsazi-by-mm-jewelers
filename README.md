# ZevarSazi – Setup Guide

Jewellery catalogue website in plain PHP + MySQL/MariaDB with a custom admin panel.
No framework, no Composer. Customers order through WhatsApp (there is no cart or checkout).

## Requirements

- PHP 8.0+ with the **pdo_mysql**, **gd** and **mbstring** extensions enabled
  (XAMPP: open `C:\xampp\php\php.ini`, make sure `extension=gd` has no `;` in front, then restart Apache).
  GD is needed for image uploads in the admin panel.
- MySQL 5.7+ or MariaDB 10.3+.
- Apache with `.htaccess` support (`AllowOverride All`), or equivalent rules on another web server.

## 1. Fresh installation

1. Copy the project into your web root (e.g. `C:\xampp\htdocs\ZevarSazi`).
2. Create an empty database (e.g. `zevarsazi`) and import `database/schema.sql`
   (phpMyAdmin → Import, or `mysql -u root -p zevarsazi < database/schema.sql`).
3. Put your database credentials in `includes/db.credentials.php`.
4. From a terminal, run once: `php database/seed.php`.
   It asks you to choose the admin username and password (min. 10 characters)
   and adds sample categories and types. It disables itself after one run.
5. Then import the site content: `mysql -u root -p --default-character-set=utf8mb4 zevarsazi < database/content_v4.sql`
   (categories, materials, FAQs, testimonials, store details and the first guides).
6. Log in at `/admin/login.php`.

## 2. Upgrading an existing installation

Back up your database first (phpMyAdmin → Export), then run **once**:

```
mysql -u root -p zevarsazi < database/migration_v3.sql
```

(or phpMyAdmin → select the database → SQL tab → paste `database/migration_v3.sql` → Go)

**Version 4 (SEO and content update).** Run these two files once, in this order:

```
mysql -u root -p zevarsazi < database/migration_v4.sql
mysql -u root -p --default-character-set=utf8mb4 zevarsazi < database/content_v4.sql
```

`migration_v4.sql` adds the SEO fields (heading, intro, content, meta title and description) to categories and types; karat, weight, stones, "made for", bridal and SEO fields to products; and the `guides` table. It also moves the old "Bridal" type onto the product bridal switch and removes the Bridal and Casual types.
`content_v4.sql` writes the real site content: 11 categories, 3 materials (Gold, Diamond, Silver), 18 FAQs, 4 testimonials, the store address, phone and `site_url`, and 3 guides. It updates rows by slug, so running it again is safe. It does **replace all FAQs and testimonials**, so if you have edited those in the admin panel, export them before running it again.

This keeps all your data and:
- converts the tables to `utf8mb4` so Urdu text and emoji are saved correctly,
- adds the `newsletter_subscribers` table,
- adds database indexes for faster shop/homepage pages,
- adds the new Contact page / social link settings.

`database/zevarsazi db.sql` is an older full export of a development database
(including test products and an admin account). Use `schema.sql` for new installs.

## 3. Admin panel

| Section | What it does |
|---|---|
| Products | Add/edit products, images, gallery, sale price, "Hot" badge, "Trending" toggle, show/hide price. SKUs are generated automatically. |
| Categories / Materials | Product taxonomy. Each has its own page (`/shop/earrings`, `/shop/gold-jewellery`) with a heading, intro, long description and search-engine title and description. Categories can have an image and appear in the homepage "Top Categories" carousel. |
| Guides | Articles shown at `/guides`, with a cover image, excerpt, publish date (can be scheduled) and search-engine title and description. |
| Reviews | Customer reviews stay hidden until approved. |
| Testimonials | Customer feedback (e.g. from WhatsApp) shown on the homepage and About page. |
| Contact Messages | Messages sent through the Contact page form. |
| Subscribers | Newsletter signups from the homepage / About page, with CSV download. |
| FAQs | Topics and questions shown on the FAQ page. |
| Settings | WhatsApp number, currency, products per page, business hours, store address (Contact page map), Facebook/Instagram links, admin password. |

**Layout:** the admin panel is responsive (desktop, tablet, phone). Its layout follows the Velzon admin style,
but it is built from free, open-source parts only, and no Velzon files are used:

- `admin/assets/vendor/bootstrap/`: Bootstrap 5.3.3 (MIT license)
- `admin/assets/vendor/remixicon/`: Remix Icon 4.5.0 (Apache 2.0 license)
- `admin/assets/admin.css`: ZevarSazi theme and layout (brand colours are CSS variables at the top)
- `admin/assets/admin.js`: sidebar behaviour, delete confirmations, auto-saving switches
- `admin/includes/header.php` / `footer.php`: the shared layout (sidebar menu items are listed in `header.php`)
- `admin/includes/ui.php`: small shared view helpers (pagination, status badges, stars)

Sidebar: full width on desktop (the ☰ button collapses it to icons, and the choice is remembered), icons only on
tablets, and hidden on phones (☰ slides it in).

## 4. Clean URLs

Pages are served without ".php" (rules in the root `.htaccess`, needs Apache `mod_rewrite`
and `AllowOverride All`; both are on by default in XAMPP and on most cPanel hosts):

| URL | File |
|---|---|
| `/` | `index.php` |
| `/shop` | `shop-grid-fullwidth.php` |
| `/product/<slug>` | `shop-details.php?slug=<slug>` |
| `/about`, `/contact`, `/faq` | `page-about.php`, `page-contact.php`, `page-faq.php` |
| `/admin`, `/admin/products`, … | `admin/index.php`, `admin/products.php`, … |

Old `.php` links permanently (301) redirect to the clean URLs. In PHP, build links with
`url('shop')` / `product_url($product)` from `includes/functions.php`; public pages carry a
`<base href>` tag so these relative links work at any depth and in a subfolder.

## 5. Notes

- "Order Now" opens WhatsApp with the product's name, SKU and category pre-filled.
- Uploaded images live in `uploads/products/`, `uploads/categories/` and `uploads/testimonials/`;
  these folders must be writable by the web server. PHP execution is blocked inside `uploads/`.
  Old image files are deleted automatically when an image is replaced or its item is deleted.
- The Contact page map and the footer social icons only appear once the store address /
  social links are filled in under Settings.
- `assets/js/app.js` is the original (obfuscated) theme script. ZevarSazi-specific behaviour
  lives in `assets/js/custom.js` (search) and `assets/js/product-popups.js` (Compare / Quick View).

# ZevarSazi

**ZevarSazi** is the website of **M.M Jewellery Manufacturers**, a family-run maker of gold, diamond and silver jewellery in Saddar, Karachi, founded in 1970. The site is a catalogue and enquiry website: customers browse the collection, read guides, and order directly from the makers on WhatsApp. Every piece is made to order, and prices are given on request because gold rates change daily.

Domain: [zevarsazi.com](https://zevarsazi.com)

## What the website does

**For customers**
- **Jewellery catalogue.** Bridal sets, necklace sets, locket sets, lockets and pendants, earrings, rings, bangles and kangan, bracelets, chains, nose pins, and tikka and jhoomar, in 24K, 22K and 21K gold, silver and natural certified diamonds.
- **Collection pages.** Every category and material has its own page with written content, such as `/shop/earrings` and `/shop/gold-jewellery`. There are also dedicated pages for `/bridal-jewellery` and `/mens-jewellery`.
- **Product pages.** A photo gallery with zoom, a details table (karat, weight, stones, who it is made for, lead time), customer reviews and related designs.
- **WhatsApp ordering.** "Order Now" opens WhatsApp with the product name, SKU, category and karat already filled in. There is no cart or online payment.
- **Services.** Pages for custom jewellery, repair and restoration, and delivery and payment.
- **Guides.** Buying advice such as gold karats, how gold jewellery is priced in Pakistan, and a bridal jewellery checklist.
- **Other features.** Search, Compare and Quick View, a FAQ, a contact form, testimonials and a newsletter signup.

**For search engines**
- A unique title, meta description, canonical URL and Open Graph tags on every page.
- Structured data (JSON-LD): JewelryStore, WebSite, BreadcrumbList, FAQPage, Product and Article.
- Clean URLs with 301 redirects from old addresses, `noindex` on filtered and search results, `/sitemap.xml` and `robots.txt`.

**For the site owner (admin panel)**
- Manage products, categories, materials, guides, FAQs, testimonials, reviews, contact messages, newsletter subscribers and site settings.
- Export products to Excel or CSV, and import many products at once from a spreadsheet (with a preview before anything is saved).
- Export customer data (reviews, testimonials, contact messages, newsletter subscribers) to Excel or CSV.
- Every category, material, product and guide has its own search-engine title and description.

## Tech stack

- Plain **PHP 8** with **MySQL / MariaDB** (PDO). No framework, no Composer.
- **Apache** `mod_rewrite` for clean URLs.
- Public site: a customised HTML jewellery theme (Bootstrap, jQuery, Slick).
- Admin panel: Bootstrap 5 and Remix Icon. See [section 3](#3-admin-panel).

## Project structure

```
index.php, shop-*.php, page-*.php   public pages (home, shop, product, about, contact, FAQ, services)
guides.php, guide.php               guides index and article pages
sitemap.php                         XML sitemap, served at /sitemap.xml
includes/                           shared code: config, functions, SEO helpers, header/footer, page blocks
includes/landing/                   copy for the bridal and men's landing pages
actions/                            form handlers (contact, review, newsletter) and the search endpoint
admin/                              admin panel
assets/, libs/, media/              theme styles, scripts, libraries and template images
uploads/                            images uploaded through the admin panel
database/                           schema, migrations, seed script and site content
docs/seo/content-plan.md            keyword research and content plan
```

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

Back up your database first (phpMyAdmin → Export). Then run each upgrade your database hasn't had yet, **once**, in order.

**Version 3.**

```
mysql -u root -p zevarsazi < database/migration_v3.sql
```

(or phpMyAdmin → select the database → SQL tab → paste `database/migration_v3.sql` → Go)

This keeps all your data and:
- converts the tables to `utf8mb4` so Urdu text and emoji are saved correctly,
- adds the `newsletter_subscribers` table,
- adds database indexes for faster shop/homepage pages,
- adds the new Contact page / social link settings.

**Version 4 (SEO and content update).** Run these two files once, in this order:

```
mysql -u root -p zevarsazi < database/migration_v4.sql
mysql -u root -p --default-character-set=utf8mb4 zevarsazi < database/content_v4.sql
```

`migration_v4.sql` adds the SEO fields (heading, intro, content, meta title and description) to categories and types; karat, weight, stones, "made for", bridal and SEO fields to products; and the `guides` table. It also moves the old "Bridal" type onto the product bridal switch and removes the Bridal and Casual types.
`content_v4.sql` writes the real site content: 11 categories, 3 materials (Gold, Diamond, Silver), 18 FAQs, 4 testimonials, the store address, phone and `site_url`, and 3 guides. It updates rows by slug, so running it again is safe. It does **replace all FAQs and testimonials**, so if you have edited those in the admin panel, export them before running it again.

`database/zevarsazi db.sql` is an older full export of a development database
(including test products and an admin account). Use `schema.sql` for new installs.

## 3. Admin panel

| Section | What it does |
|---|---|
| Products | Add/edit products, images, gallery, sale price, "Hot" badge, "Trending" toggle, show/hide price. SKUs are generated automatically. |
| Products → Import / Export | Download products as Excel (.xlsx) or CSV, or upload a spreadsheet to add/update products in bulk. Rows are matched by SKU, empty cells keep current values, every row is validated and shown in a preview, and the import is saved in one transaction. Templates and column rules are on the page. Limits: 5 MB, 2,000 products per file. Images must already be on the server. |
| Categories / Materials | Product taxonomy. Each has its own page (`/shop/earrings`, `/shop/gold-jewellery`) with a heading, intro, long description and search-engine title and description. Categories can have an image and appear in the homepage "Top Categories" carousel. |
| Guides | Articles shown at `/guides`, with a cover image, excerpt, publish date (can be scheduled) and search-engine title and description. |
| Reviews | Customer reviews stay hidden until approved. |
| Testimonials | Customer feedback (e.g. from WhatsApp) shown on the homepage and About page. |
| Contact Messages | Messages sent through the Contact page form. |
| Subscribers | Newsletter signups from the homepage / About page. |
| Export Customer Data | Download reviews, testimonials, contact messages and subscribers as one Excel workbook (a sheet for each) or as CSV (a .zip when several are chosen). Filters: date range and review status. Each page above also has an Export button. Downloads are logged in the server error log (admin, data sets, row counts; no customer details). |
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
| `/shop/<category-slug>`, `/shop/<material-slug>-jewellery` | `shop-grid-fullwidth.php?collection=<slug>` |
| `/bridal-jewellery`, `/mens-jewellery` | `shop-grid-fullwidth.php?landing=<name>` (copy in `includes/landing/`) |
| `/product/<slug>` | `shop-details.php?slug=<slug>` |
| `/about`, `/contact`, `/faq` | `page-about.php`, `page-contact.php`, `page-faq.php` |
| `/custom-jewellery`, `/jewellery-repair`, `/delivery-payment` | `page-custom-jewellery.php`, `page-jewellery-repair.php`, `page-delivery-payment.php` |
| `/guides`, `/guides/<slug>` | `guides.php`, `guide.php?slug=<slug>` |
| `/sitemap.xml` | `sitemap.php` |
| `/admin`, `/admin/products`, … | `admin/index.php`, `admin/products.php`, … |

Old `.php` links permanently (301) redirect to the clean URLs, and so do old filter links such as
`/shop?category[]=3` (to `/shop/<category-slug>`). `/shop/bridal-sets` redirects to `/bridal-jewellery`.
Use `category_url($cat)`, `type_url($type)` and `guide_url($guide)` to link to these pages. In PHP, build links with
`url('shop')` / `product_url($product)` from `includes/functions.php`; public pages carry a
`<base href>` tag so these relative links work at any depth and in a subfolder.

## 5. Notes

- "Order Now" opens WhatsApp with the product's name, SKU, category and karat pre-filled.
- SEO tags and structured data are printed by `includes/seo.php`. Each page sets `$page_title_html`,
  `$meta_description`, `$canonical_path` and `$schema_items` before including the header.
  Set **Settings → Site URL** so canonical links and the sitemap use the live domain.
- Uploaded images live in `uploads/products/`, `uploads/categories/`, `uploads/testimonials/` and `uploads/guides/`;
  these folders must be writable by the web server. PHP execution is blocked inside `uploads/`.
  Old image files are deleted automatically when an image is replaced or its item is deleted.
- The Contact page map and the footer social icons only appear once the store address /
  social links are filled in under Settings.
- `assets/js/app.js` is the original (obfuscated) theme script. ZevarSazi-specific behaviour
  lives in `assets/js/custom.js` (search) and `assets/js/product-popups.js` (Compare / Quick View).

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

Use `schema.sql` for new installs. Never commit a database export (phpMyAdmin dump): it contains password hashes and customers' personal data. `.gitignore` blocks the usual dump file names.

**Version 5 (security hardening).** Optional: the site creates the new table by itself the first time it needs it.

```
mysql -u root -p zevarsazi < database/migration_v5.sql
```

Adds the `throttle` table used to rate-limit admin logins and the public forms.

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
| Settings | WhatsApp number, currency, products per page, business hours, store address (Contact page map), Facebook/Instagram links, email alerts, admin password. |
| Email alerts | Set an *Alert Email* in Settings to get an email for every new contact message and review (press Reply to answer the customer). Uses PHP `mail()`, so it works on normal cPanel/shared hosting but not on local XAMPP. Use *Send a test email* after going live. Mail comes from `noreply@yourdomain` unless you set a *Sender Email*. |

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
| `/custom-jewellery`, `/jewellery-repair`, `/delivery-payment`, `/privacy-policy` | `page-custom-jewellery.php`, `page-jewellery-repair.php`, `page-delivery-payment.php`, `page-privacy-policy.php` |
| `/guides`, `/guides/<slug>` | `guides.php`, `guide.php?slug=<slug>` |
| `/sitemap.xml` | `sitemap.php` |
| `/admin`, `/admin/products`, … | `admin/index.php`, `admin/products.php`, … |

Old `.php` links permanently (301) redirect to the clean URLs, and so do old filter links such as
`/shop?category[]=3` (to `/shop/<category-slug>`). `/shop/bridal-sets` redirects to `/bridal-jewellery`.
Use `category_url($cat)`, `type_url($type)` and `guide_url($guide)` to link to these pages. In PHP, build links with
`url('shop')` / `product_url($product)` from `includes/functions.php`; public pages carry a
`<base href>` tag so these relative links work at any depth and in a subfolder.

## 5. Going live (production checklist)

The code is hardened (see "Security" below), but a few things depend on the server. Do these when you put the site online.

**Before uploading**
1. **Change the admin password** (Admin → Settings → Change Password) to a long one you don't use anywhere else. The admin panel shows a red warning while the current password is weak.
2. **Database password:** create a MySQL user just for this site with a strong password and access to this database only (not `root`). Put its details in `includes/db.credentials.local.php` (see the comment at the top of `includes/db.credentials.php`) or in environment variables `ZS_DB_HOST`, `ZS_DB_NAME`, `ZS_DB_USER`, `ZS_DB_PASS`. Never put live passwords in a file that git tracks.
3. **Don't upload** the `.git` folder, `database/`, `docs/` or `README.md` if you upload files by hand. (They are blocked by `.htaccess` anyway, but it is safer not to have them on the server.)

**On the server**
4. **HTTPS:** install an SSL certificate (free with Let's Encrypt / cPanel "SSL/TLS Status"). Set *Website Address* in Admin → Settings to `https://yourdomain.com`; the site then redirects every http:// page to https:// automatically and turns on HSTS.
5. **PHP settings** (cPanel → "MultiPHP INI Editor" or `php.ini`):
   - `display_errors = Off`, `log_errors = On`, `expose_php = Off`
   - `opcache.enable = 1` (makes every page noticeably faster)
   - `upload_max_filesize = 8M`, `post_max_size = 10M` (product images are limited to 5 MB; imports to 5 MB)
   - `session.cookie_httponly = 1`, `session.use_strict_mode = 1`
6. **Apache:** make sure `mod_rewrite`, `mod_headers`, `mod_deflate` and `mod_expires` are enabled and `AllowOverride All` is set for the site folder (most shared hosts already do this). If you manage the server yourself, also set `ServerTokens Prod` and `ServerSignature Off` so the Apache/PHP version isn't advertised.
7. **Behind Cloudflare or another proxy?** Set the environment variable `ZS_TRUSTED_PROXY=1` so rate limits see the visitor's real IP address.
8. **File permissions:** folders `755`, files `644`; only `uploads/` and its subfolders need to be writable by PHP.
9. **Backups:** schedule a daily database backup (cPanel → Backup, or a cron job with `mysqldump`) and keep a copy of the `uploads/` folder.
10. **Email alerts:** create the mailbox or forwarder for your sender address (e.g. `noreply@yourdomain.com`) in cPanel → Email, set *Alert Email* in Admin → Settings, and press *Send a test email*. If it lands in spam, mark it "Not spam"; if it doesn't arrive, ask your host whether PHP mail is enabled.

**After going live**
11. Open `https://yourdomain.com/.git/HEAD` and `https://yourdomain.com/includes/db.credentials.php`: both must show "Not Found" or "Forbidden".
12. Check the PHP error log now and then; failed admin logins and rate-limit blocks are logged there too.

## 6. Security

What the code does to protect the shop and its customers:

- **Admin login:** passwords hashed with bcrypt; database-backed lockout (5 wrong passwords per username and IP → 15 minutes; 20 failures per IP → 1 hour), so clearing cookies doesn't reset it; same response time for unknown usernames; weak passwords are refused.
- **Admin sessions:** HttpOnly, SameSite cookies (Secure over HTTPS); new session ID at login; logged out after 30 minutes idle or 12 hours in total; changing the password signs out every other device; every form has a CSRF token.
- **Public forms (contact, reviews, newsletter):** signed anti-spam token, hidden trap field for bots, length limits and a per-IP limit (5 messages or reviews, 10 sign-ups per hour). Rate-limit records store a one-way code of the IP address, never the address itself, and are deleted after a day. Public pages set no cookies.
- **Privacy policy:** `/privacy-policy` (`page-privacy-policy.php`) describes exactly this behaviour. If you add analytics, ads, online payments or new forms, update that page too.
- **Email alerts:** customer names and subjects are stripped of line breaks so they can't add hidden recipients to the email.
- **Database:** every query uses prepared statements.
- **Output:** all text is HTML-escaped; HTML written in the admin panel (guides, collection text) is cleaned to plain formatting tags before it is shown.
- **Uploads:** images only, checked by content, re-encoded (strips hidden code), limited to 5 MB and 8000 × 8000 px, and resized to 2000 px; PHP can't run in `uploads/`, which serves image files only.
- **Headers:** Content Security Policy (scripts, styles and fonts only from this site), X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS on HTTPS.
- **Hidden files:** `.git`, `.env`, `database/`, `docs/`, `includes/` and `admin/includes/` can't be opened from a browser.
- **Errors:** never shown to visitors (a plain "something went wrong" page instead); details go to the error log. Set `ZS_DEBUG=1` locally to see them in the browser.

## 7. Notes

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

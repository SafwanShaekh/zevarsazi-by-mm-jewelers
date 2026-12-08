# ZevarSazi: SEO Keyword Research & Content Plan (v2)

**Status:** Implemented on 2026-12-09 (see [§9](#9-implementation-status-and-open-items)). The answers to the v2 questions are built into the copy.
**Prepared:** 2026-12-09. v2 replaces v1, which assumed artificial jewellery.
**Business:** ZevarSazi is the digital portfolio of **M.M Jewellery Manufacturers**, a family jewellery manufacturer founded in 1970, with its production house in **Saddar, Karachi**. It makes real **gold, diamond and silver** jewellery to order and specialises in **bridal jewellery**. Products: rings, earrings, bangles, lockets, nose pins, locket sets, necklace sets, chains, bracelets, bridal sets, tikka and jhoomar. It ships all over Pakistan, takes cash, JazzCash, Easypaisa and bank transfer, and offers after-sales repair and restoration. Site copy is English only.
**Domain:** `zevarsazi.com` (confirmed).

Contents
1. [Positioning: what we are selling to Google and to buyers](#1-positioning)
2. [Current-state audit](#2-current-state-audit)
3. [Research method and limits](#3-research-method-and-limits)
4. [Competitor landscape](#4-competitor-landscape)
5. [Keyword clusters](#5-keyword-clusters)
6. [Keyword → page map (site structure)](#6-keyword--page-map)
7. [Page-by-page content plan](#7-page-by-page-content-plan)
8. [Guides calendar](#8-guides-calendar) · [Technical work](#8b-technical-seo-work)
9. [Implementation status and open items](#9-implementation-status-and-open-items)
10. [Sources](#10-sources)

---

## 1. Positioning

You have three advantages that most online competitors can't claim. Every page should repeat them.

1. **Manufacturer, not a showroom:** "manufacturer prices, no showroom markup". This turns price-seeking searches ("gold bridal set price in Pakistan", "making charges") into your strongest content.
2. **Heritage since 1970, three generations:** trust, which matters a lot for a high-value online purchase.
3. **Made to order and fully custom:** bespoke bridal pieces, plus a full repair and restoration service. Almost no Karachi jeweller has a proper web page for these (see §4).

**One-line brand statement (for the homepage, meta descriptions and social bios):**
*"ZevarSazi by M.M Jewellery Manufacturers: handcrafted gold, diamond and bridal jewellery from our Karachi workshop since 1970, at manufacturer prices."*

**Claims to stop making:** "Ethically Sourced" (unless you can explain how) and anything about returns or exchanges (make-to-order has no returns). Use "Handcrafted in our Karachi workshop since 1970" instead.

---

## 2. Current-state audit

### 2.1 Template / dummy content to replace
| Where | Current | Action |
|---|---|---|
| Home slider (`index.php:22,35,48`) | "Discover a world of jewelry", "Discover the Best of the Best", "Oh, Hello Newness!" (all `<h2>`; the page has **no H1**) | Rewrite (§7.1) and add an H1 |
| Home category tiles | Rings / Bracelets / Necklaces / Earrings / **Charm**, all linking to `/shop` | Replace with Bridal Sets / Necklace Sets / Earrings / Rings / Bangles, each linking to its own page |
| Home intro | "Handcrafted & Ethically Sourced"; "Fair pricing… Message us on WhatsApp" | Rewrite around manufacturer pricing and the 1970 heritage |
| Home banners | "Summer Collections" / "Make It Memorable", "Freshwater pearl necklace and earrings" | Replace with "Bespoke Bridal" and "Repair & Restoration" banners |
| About page | Generic "Where It All Began" story | Replace with your real story (§7.6) |
| FAQ (DB) | Template invoice/account/refund answers | Replace all entries (§7.9) |
| Testimonials (DB) | "Test", "Testing it" | Replace with the 4 real reviews you supplied |
| Products/categories (DB) | "check", "test" | Delete; restructure the taxonomy (§6.1) |
| Footer | "Shipping & Returns" links to `/faq` | Change to "Delivery, Payment & After-Sales" (new page) |
| Product price | "Contact Us to Inquire Price" | Keep price-on-request (gold rates move daily), but **show karat, approximate gold weight and stone details**, which shoppers search for ("gold set design **with weight**") |
| Titles | "ZevarSazi – Jewelry Store", "Shop \| ZevarSazi" | Rewrite (§7) |
| Image alt | "Image Slider", "Banner Image", "intro" | Write descriptive alt text |

### 2.2 Template-level SEO gaps
- No meta descriptions, no canonical tags, no Open Graph tags (WhatsApp link previews), no structured data, no `robots.txt`, no `sitemap.xml`.
- **Categories are filters (`shop?category[]=2`), not landing pages.** They have no clean URL, unique title, H1 or text.
- Product page has two H1s (`shop-details.php:41`, `:86`). The Quick View popup adds a hidden third one.
- Products have no structured fields for karat, gold weight, stones, diamond carat/certificate or lead time.

---

## 3. Research method and limits

- **Method (2026-12-08/09):** started from your product list and services. Expanded it with Pakistani buyer language (tola, kangan, jhumka, rani haar, jhoomar, making charges, "with weight", 21k/22k). Reviewed live search results for each family and noted which competitors own them. Checked Pakistani press for seasonality and market context.
- **No measured search volumes.** I had no keyword tool set to Pakistan. Demand is rated **High / Medium / Low** from three signals: how many competitors build dedicated pages for the term, marketplace density, and press coverage. It is not a monthly-search figure.
- Search results came from a US-based search tool, not a localized Google.pk results page, so rank positions are not reported.
- **Next step for real numbers:** run the §5 seeds through Google Keyword Planner (location: Pakistan; Karachi for the local terms). After launch, use Search Console (4–6 weeks of data) to confirm or re-prioritise.

---

## 4. Competitor landscape

| Competitor | Why it matters | Observed SEO approach |
|---|---|---|
| **Zanvari** (zanvari.com) | **Closest match:** a Saddar, Karachi family jeweller since 1947 that takes WhatsApp orders | City landing pages ("Diamond Rings in Karachi", "…in Faisalabad"), price-guide pages ("Diamond rings for men in Pakistan: prices"), silver guides |
| **Almas Jewelers** (almasjewelers.com) | Karachi, founded 1967; real-gold bridal sets online with prices and weights; made to order in 1–3 weeks | Product pages with price and gram weight; bridal collection page |
| **Hanif Jewellers** | National fine-jewellery brand | Blog targets price queries ("diamond rings price in Pakistan", "top jewellers") |
| ARY, Afzal, Damas, Sherwani, Hassan Alimohammad Javeri | Established gold/diamond names in Karachi | Brand-driven, little content depth |
| Zeesy, Jadeno, RS Zevar, Daraz | **Artificial** jewellery. They dominate broad "jewellery set / bridal set" results | Not your audience, but they take generic terms, so always say **gold / diamond** in titles |

**Gaps observed:**
- **Repair:** a search for jewellery repair, polishing and resizing in Karachi returned **no Karachi business pages**, only UK, Ireland and Australia jewellers. This is your clearest near-term opening.
- **Making charges:** no authoritative Pakistani page explains how a gold price is built up (rate × weight + making charges + wastage). Only low-authority tools and Indian guides cover it.
- **Custom bridal:** no Karachi manufacturer has a clear page on how custom bridal jewellery is made.

---

## 5. Keyword clusters

IDs are referenced in the page map.

### A. Head / leadership terms (hard; build toward them over 6–12 months)
| ID | Primary | Variants | Intent | Demand |
|---|---|---|---|---|
| K-01 | gold bridal jewellery sets Pakistan | bridal gold set design, gold bridal set price in Pakistan, dulhan gold set | Commercial | High |
| K-02 | gold jewellery Karachi | jewellers in Karachi, gold jewellery shop Karachi, best jewellers in Karachi | Local commercial | High |
| K-03 | gold jewellery online Pakistan | buy gold jewellery online, gold jewellery design | Commercial | High |
| K-04 | diamond jewellery Pakistan | diamond jewellery Karachi, diamond set price in Pakistan | Commercial | Medium-High |

### B. Your clearest openings (near-term)
| ID | Primary | Variants | Demand | Why winnable |
|---|---|---|---|---|
| K-10 | jewellery manufacturer Karachi | gold jewellery manufacturer in Pakistan, jewellery wholesale Karachi, buy direct from manufacturer | Medium | Few real manufacturer sites exist; it matches your entity exactly |
| K-11 | custom jewellery Karachi | custom bridal jewellery, bespoke gold jewellery, jewellery made to order, custom engagement ring Karachi | Medium | Gap (§4) |
| K-12 | jewellery repair Karachi | gold jewellery repair, chain soldering, ring resizing Karachi, bangle repair | Medium | **No local pages found** |
| K-13 | gold polishing Karachi | jewellery polishing, rhodium plating Karachi, gold plating, ultrasonic cleaning | Medium | Same gap |
| K-14 | antique / bridal jewellery restoration | kundan restoration, polki repair, heirloom jewellery restoration, old jewellery remake | Low-Medium | Very specialised, and it's your skill |
| K-15 | Saddar jewellers | Saddar gold market, jewellers near Saddar Karachi | Low-Medium | Local plus Google Business Profile |

### C. Product-category terms (design-browsing intent; Pakistani searchers often add "design", "price" or "with weight")
| ID | Primary | Variants | Demand |
|---|---|---|---|
| K-20 | gold necklace set design | gold necklace set with weight, gold choker set, rani haar gold | High |
| K-21 | gold locket set | gold locket design for girls, gold pendant set | Medium-High |
| K-22 | gold earrings design | gold jhumka, gold tops, gold bali / hoops, chandbali gold | High |
| K-23 | gold ring for women | gold ring design for girls, engagement ring, wedding ring, gold ring for men | High |
| K-24 | gold bangles design | gold kangan, gold churi, bridal bangles, bangles with weight | High |
| K-25 | gold bracelet for women | gold bracelet design, men's gold bracelet | Medium |
| K-26 | gold chain | gold chain for men, gold chain for women, chain design with weight | High |
| K-27 | gold nose pin | diamond nose pin, nath, laung, nose ring | Medium |
| K-28 | gold tikka / jhoomar | matha patti, jhoomar/passa gold, bridal tikka | Medium |
| K-29 | diamond ring price in Pakistan | diamond engagement ring, solitaire ring, diamond ring for women | High (price queries) |
| K-30 | silver jewellery Karachi | 925 silver ring, silver bangles, silver jewellery for women | Medium |

### D. Price / buying-knowledge questions (guides; your manufacturer pricing is the differentiator)
| ID | Question | Demand |
|---|---|---|
| K-40 | gold making charges in Pakistan (how jewellery price is calculated) | Medium |
| K-41 | 21k vs 22k gold: which is better for jewellery | Medium |
| K-42 | how to check gold purity / hallmark in Pakistan | Medium |
| K-43 | how much gold in a bridal set / bridal set weight in tola | Medium |
| K-44 | 1 tola in grams / tola to gram | **Very high** (tool-type query) |
| K-45 | diamond buying guide (4Cs, certificate, natural vs lab-grown) | Medium |
| K-46 | Pakistani bridal jewellery checklist (barat, walima, mehndi) | Medium |
| K-47 | how to clean gold jewellery at home / store it | Medium |
| K-48 | ring size guide / bangle size guide | Medium |
| K-49 | gold rate in Pakistan today | **Very high**, but owned by news sites and needs **daily** updates. **Decision: later / optional.** Build it only if you can update the rate every day from a reliable Karachi Sarafa source. A stale rate would hurt trust. |

### E. Occasion / gifting
| ID | Primary | Demand | Season |
|---|---|---|---|
| K-50 | wedding jewellery (barat, walima, mehndi gold sets) | High | Wedding season (roughly Oct–Mar), plus after Eid |
| K-51 | engagement / nikah ring | Medium-High | All year |
| K-52 | gold gift for wife (anniversary, birthday, Valentine's) | Medium | Feb peak |
| K-53 | Eid gold jewellery / Eidi gift | Medium | Before Eid ul-Fitr (around early-mid March 2027) and Eid ul-Adha (around mid-May 2027). Both dates depend on the moon. |
| K-54 | everyday / lightweight gold jewellery | Medium | All year |

### F. Brand
"ZevarSazi", "zevar sazi", "M.M Jewellery Manufacturers", "M.M Jewellers" (the name one of your reviews uses). The word "Zevar" is shared with others (RS Zevar, Zevar King), so keep one exact spelling everywhere, and make sure the domain matches it (§9 Q1).

---

## 6. Keyword → page map

### 6.1 Proposed taxonomy (admin changes)
- **Categories = item type:** Bridal Sets · Necklace Sets · Locket Sets · Lockets & Pendants · Earrings · Rings · Bangles & Kangan · Bracelets · Chains · Nose Pins · Tikka & Jhoomar
- **Types = material:** Gold · Diamond · Silver. This replaces Gold / Silver / Bridal / Casual. "Bridal" becomes its own collection, and "Casual" becomes an "Everyday" flag.
- **New product fields:** karat (18k/21k/22k) · approximate weight (grams/tola) · stones · diamond carat/clarity/certificate · lead time · "Bridal" flag · "Everyday" flag.

### 6.2 Page ownership (one owner per cluster)
| Clusters | Owner page | Status | Primary keyword | Track · priority |
|---|---|---|---|---|
| K-02, K-03, K-10, F | **Home** `/` | exists, rewrite | bridal gold & diamond jewellery manufacturer, Karachi | Leadership · now |
| K-03 (browse) | **Shop** `/shop` | exists, rewrite | gold, diamond & silver jewellery collection | now |
| K-01, K-43, K-50 | **Bridal Jewellery** `/bridal-jewellery` | **planned** | gold bridal jewellery sets in Pakistan | **Leadership · now** (your specialty) |
| K-20 | Necklace Sets `/shop/necklace-sets` | planned | gold necklace set designs | now |
| K-21 | Locket Sets `/shop/locket-sets` (+ Lockets & Pendants as a section) | planned | gold locket set | now |
| K-22 | Earrings `/shop/earrings` | planned | gold earrings designs (jhumka, tops, bali) | now |
| K-23, K-51 | Rings `/shop/rings` | planned | gold & diamond rings for women and men | now |
| K-24 | Bangles & Kangan `/shop/bangles` | planned | gold bangles & kangan designs | now |
| K-25 | Bracelets `/shop/bracelets` | planned | gold bracelets | next |
| K-26 | Chains `/shop/chains` | planned | gold chains for men & women | next |
| K-27 | Nose Pins `/shop/nose-pins` | planned | gold & diamond nose pins | next |
| K-28 | Tikka & Jhoomar `/shop/tikka-jhoomar` | planned | bridal tikka & jhoomar | next |
| K-03 | Gold Jewellery `/shop/gold-jewellery` | planned (material) | gold jewellery online Pakistan | Leadership · next |
| K-04, K-29 | Diamond Jewellery `/shop/diamond-jewellery` | planned (material) | diamond jewellery Karachi / Pakistan | Leadership · next |
| K-30 | Silver Jewellery `/shop/silver-jewellery` | planned (material) | silver jewellery Karachi | later |
| K-11 | **Custom Jewellery** `/custom-jewellery` | **planned** | custom & bespoke jewellery in Karachi | **Near-term · now** |
| K-12, K-13, K-14 | **Jewellery Repair & Restoration** `/jewellery-repair` | **planned** | jewellery repair & polishing in Karachi | **Near-term · now**. Split into its own pages (e.g. `/jewellery-repair/polishing-plating`) only once demand data shows it is needed. |
| Product long-tail | Product `/product/<slug>` | exists, template rewrite | "<karat> gold <item> <style>", e.g. "22k gold jhumka with rubies" | now |
| Brand trust, K-10 | About `/about` | rewrite | ZevarSazi / M.M Jewellery Manufacturers since 1970 | now |
| K-15 | Contact `/contact` | rewrite | ZevarSazi Saddar Karachi / WhatsApp | now |
| Order questions | FAQ `/faq` | rewrite | — | now |
| Policies | **Delivery, Payment & After-Sales** `/delivery-payment` | **planned** | — | now |
| K-40…K-48, K-52, K-53 | **Guides** `/guides/<slug>` | **planned** (guides module, approved) | see §8 | next / later |
| K-44 | Tola ↔ gram converter `/guides/tola-to-gram` | planned (small tool + explanation) | 1 tola in grams | later |
| K-49 | Gold rate page | **deferred** | gold rate today | Only with a daily update source |

**Overlap rules:**
- **Home vs Bridal:** the home page owns the brand, "manufacturer" and "Karachi" terms. `/bridal-jewellery` owns every bridal-set term. The home page links to Bridal with the anchor "gold bridal jewellery".
- **Diamond Jewellery vs Rings:** Rings owns "diamond ring" design-browsing searches. The "diamond ring price" searches go to a guide (K-45) that links to both pages.
- **Filter combinations** (category + type + search) get `noindex, follow` with a canonical to the parent category.

---

## 7. Page-by-page content plan

Titles ≤ 60 characters, meta descriptions ≤ 155. Write for people first: no keyword stuffing, no hidden text.

### 7.1 Home `/`
- **Title:** `Gold & Diamond Bridal Jewellery in Karachi | ZevarSazi`
- **Meta:** `Handcrafted gold, diamond & bridal jewellery from M.M Jewellery Manufacturers, Karachi, since 1970. Manufacturer prices, custom designs, delivery across Pakistan.`
- **H1:** "Bridal Gold & Diamond Jewellery, Handcrafted in Karachi Since 1970"
- **Slider:**
  1. "Heirloom Bridal Sets, Made for You" → Bridal
  2. "Manufacturer Prices, No Showroom Markup" → About / How pricing works
  3. "Custom Designs, From Sketch to Final Polish" → Custom
- **Intro (150–200 words):** who you are (three generations, M.M Jewellery Manufacturers), what you make, the manufacturer price advantage, Pakistan-wide delivery, ordering on WhatsApp.
- **Category tiles:** Bridal Sets · Necklace Sets · Earrings · Rings · Bangles & Kangan (+ "View all").
- **Why buy from the manufacturer (4 points):** Manufacturer prices · Made to order and fully customisable · Master karigars, 55+ years · After-sales repair and polishing.
- **How ordering works (4 steps):** Choose or share a design → confirm karat, weight and price on WhatsApp → we craft it → delivery or collection. Exact wording waits on the answers in §9.
- **Trending products** (dynamic).
- **Services banner:** "Repair, Polishing & Restoration": soldering, resizing, stone setting, 22k/24k and rhodium plating, kundan and polki restoration.
- **Testimonials:** your 4 real reviews.
- **Mini FAQ (3 questions):** Do you make custom designs? How are prices calculated? Do you deliver outside Karachi?

### 7.2 Shop `/shop`
- **Title:** `Gold, Diamond & Silver Jewellery Collection | ZevarSazi`
- **H1:** "Our Jewellery Collection"
- 60–100 words above the grid; 150–250 words below (how pricing and custom orders work, with links to categories and guides).

### 7.3 Bridal Jewellery `/bridal-jewellery` (the flagship page)
- **Title:** `Gold Bridal Jewellery Sets in Pakistan | ZevarSazi`
- **Meta:** `Heirloom gold & diamond bridal sets handcrafted in Karachi since 1970. Custom designs for barat, walima & nikah at manufacturer prices. Order on WhatsApp.`
- **H1:** "Gold Bridal Jewellery Sets"
- **Sections (900–1,300 words, plus product grid):**
  - H2: Bridal sets, crafted in our workshop (heritage and craftsmanship)
  - H2: What a Pakistani bridal set includes (necklace/rani haar, jhumkay, tikka, jhoomar, nath, bangles), linking to each category
  - H2: Barat, walima, nikah and mehndi: which pieces for which day
  - H2: Customise your bridal set (karat, weight range, stones, kundan/polki), linking to Custom Jewellery
  - H2: How bridal jewellery is priced (gold weight × rate + making charges; why manufacturer prices are lower), linking to the making-charges guide
  - H2: When to order (lead time before the wedding)
  - FAQ (4–5 questions) with FAQPage schema

### 7.4 Category pages (template; Earrings as the example)
- **URL** `/shop/earrings` · **Title:** `Gold Earrings Designs: Jhumka, Tops & Bali | ZevarSazi`
- **Meta:** `Gold and diamond earrings handcrafted in Karachi: jhumkas, tops, balis and chandbalis in 21k/22k gold. Custom designs at manufacturer prices.`
- **H1:** "Gold & Diamond Earrings"
- **Above the grid:** 60–100 words.
- **Below the grid (300–450 words):** H2 per style (Jhumka · Tops & Studs · Bali & Hoops · Chandbali). One paragraph on karat and weight options, one on customisation. Links to related categories and guides.
- **2–3 FAQs.**
- Apply the same template to every category, using the §6.2 keywords.

### 7.5 Product page template
- **Name formula:** `<Karat> Gold <Item> – <Style/Stone>`, e.g. "22K Gold Bridal Jhumka – Ruby & Pearl"
- **Title:** `<Product name> | ZevarSazi`
- **Spec table (from the new fields):** Karat · Approx. weight (g / tola) · Stones · Diamond details/certificate · Lead time · Customisable (yes)
- **Description (120–250 words):** the design and craftsmanship, the occasion, which customisations are possible, a care note.
- **Price line:** "Price depends on today's gold rate and final weight. Message us for a quote." This links to the pricing guide.
- **Images:** 3–5 real photos (one worn). Alt text = product name.
- **Schema:** Product (name, image, sku, material, brand). Add an `offers` price only when it is shown.

### 7.6 About `/about`: your story
- **Title:** `About ZevarSazi – M.M Jewellery Manufacturers Since 1970`
- **H1:** "Crafting Heirloom Bridal Artistry Since 1970"
- **Sections:** use your supplied text, lightly edited:
  - H2 Our story: founded in 1970 by the late Mr. Sheikh Abdul Mateen; the second generation (Sheikh Mahmood, Sheikh Mansoor) runs the workshops; the third generation (Sheikh Muhammad Safwan) leads ZevarSazi
  - H2 The Manufacturer's Advantage
  - H2 Bespoke creations, direct from the artisans
  - H2 Our workshop in Saddar, Karachi (with photos of karigars at work, if possible)
  - Testimonials, then a call to action
- **Schema:** Organization / JewelryStore with `foundingDate: 1970`, founder, and `alternateName: "M.M Jewellery Manufacturers"`.

### 7.7 Custom Jewellery `/custom-jewellery` (new)
- **Title:** `Custom Gold & Diamond Jewellery in Karachi | ZevarSazi`
- **H1:** "Custom Jewellery, Made by the Manufacturer"
- **Sections (700–1,000 words):** what we can make · the process (idea or photo → design/sketch → quote → advance → crafting → final polish → delivery) · timelines · remaking old gold or heirlooms (if offered, §9 Q5) · why working directly with the maker matters · FAQ.

### 7.8 Jewellery Repair & Restoration `/jewellery-repair` (new)
- **Title:** `Jewellery Repair, Polishing & Restoration in Karachi | ZevarSazi`
- **H1:** "Jewellery Repair & Restoration in Karachi"
- **H2 sections** (your five service groups, each 80–150 words):
  - Structural & breakage repair: chain soldering, snapped bangles and bracelets, clasps and locks, reshaping bent items
  - Stone & setting work: tightening prongs, resetting diamonds and gems, sourcing replacement stones
  - Resizing & adjustments: rings and bangle fittings
  - Polishing & replating: ultrasonic cleaning, scratch removal, 22k/24k gold plating, silver and rhodium plating
  - Antique & bridal restoration: kundan, polki and heirloom sets
- Then: how it works (drop-off in Saddar or courier? §9 Q4) · typical turnaround · FAQ.
- **Schema:** Service, with `areaServed`, linked to the Organization.

### 7.9 FAQ `/faq` (replace everything)
- **Ordering & Custom:** How do I order? · Can I customise a design? · Can I send my own design or photo? · How long does an order take? · Do you need an advance?
- **Pricing:** How is the price calculated? · Why are your prices lower than showrooms? · Which karat do you use? · Do you give a receipt stating weight and karat?
- **Payment:** Cash, JazzCash, Easypaisa and bank transfer: how does each work?
- **Delivery:** Do you deliver all over Pakistan? · How is high-value jewellery shipped? · Can I collect from Saddar?
- **After-sales:** Why no returns or exchanges (make-to-order)? · What repair and polishing services do you offer? · Do you buy back or exchange old gold? (§9 Q5)
- **Diamonds & purity:** Are diamonds certified? · How can I check gold purity?
- Add FAQPage schema that mirrors only the visible questions and answers.

### 7.10 Delivery, Payment & After-Sales `/delivery-payment` (new)
Payment methods and advance rules · production lead times · delivery method and areas · collection from the workshop · the make-to-order no-return policy, written clearly and politely · after-sales repair · how to raise an issue.

### 7.11 Contact `/contact`
- **Title:** `Contact ZevarSazi – Saddar, Karachi | WhatsApp`
- Full address, map, hours, WhatsApp click-to-chat, phone. Note "workshop visits by appointment" (if that's the case). The name, address and phone must match the Google Business Profile exactly.

### 7.12 Testimonials (the 4 supplied)
Use them as written (fixing only typos), with a first name and city where the customer agrees (§9 Q7). One review says "M.M jewellers", which is a useful brand-entity link. Never invent names.

---

## 8. Guides calendar

These go in the guides module you approved: admin CRUD with title, slug, excerpt, body, cover image, meta title/description, published date, author. Each guide links to 2–3 product or category pages and back to `/bridal-jewellery` or `/custom-jewellery`.

| # | Working title | Cluster | Target date | Why |
|---|---|---|---|---|
| 1 | How Gold Jewellery Is Priced in Pakistan: Gold Rate, Karat, Making Charges & Wastage | K-40 | Dec 2026 | Shows the manufacturer advantage; little authoritative coverage exists |
| 2 | The Pakistani Bridal Jewellery Checklist: Barat, Walima, Nikah & Mehndi | K-46, K-01 | Dec 2026 | Wedding season is under way |
| 3 | 21K vs 22K vs 18K Gold: Which Is Best for Bridal and Everyday Jewellery? | K-41 | Jan 2027 | Evergreen, high intent |
| 4 | Designing a Custom Bridal Set: Process, Timeline & How Early to Order | K-11 | Jan 2027 | Supports the Custom page |
| 5 | How to Check Gold Purity & Hallmarks in Pakistan | K-42 | Jan 2027 | Trust (refer to the PGJDC hallmarking centres) |
| 6 | Gold & Diamond Gift Guide for Your Wife: Anniversary, Birthday & Valentine's | K-52 | late Jan 2027 | Indexed before the February peak |
| 7 | Buying a Diamond in Pakistan: 4Cs, Certificates & Natural vs Lab-Grown | K-45, K-29 | Feb 2027 | Price searches; content waits on §9 Q2 |
| 8 | Eid Gold Jewellery Ideas & Eidi Gifts 2027 | K-53 | early Feb 2027 | About 5 weeks before Eid ul-Fitr |
| 9 | How to Clean & Store Gold Jewellery at Home (and When to Polish) | K-47 | Mar 2027 | Links to the Repair page |
| 10 | Restoring Heirloom Kundan & Polki Bridal Jewellery | K-14 | Mar 2027 | Unique expertise |
| 11 | Ring & Bangle Size Guide (printable) | K-48 | Apr 2027 | Cuts resizing requests |
| 12 | Tola to Gram Converter & Gold Weight Guide | K-44 | Apr 2027 | High-volume tool query; earns links |

Cadence: 2 guides per month. Update #1, #6 and #8 every year rather than writing new versions.

## 8b. Technical SEO work

These are code changes I'll make once you approve the plan:
1. **Taxonomy and product fields** (§6.1): categories, material types, bridal/everyday flags, karat, weight, stones, lead time.
2. **Category and material landing pages:** clean URLs (`/shop/earrings`, `/shop/gold-jewellery`), intro and bottom-text fields in the admin, 301 redirects from `shop?category[]=N`.
3. **New pages:** `/bridal-jewellery`, `/custom-jewellery`, `/jewellery-repair`, `/delivery-payment`.
4. **Guides module:** admin CRUD, `/guides` index, `/guides/<slug>`.
5. **Meta title and description fields** for every page type, with automatic fallbacks for products.
6. **One H1 per page:** add the homepage H1, remove the duplicate product H1, change the Quick View popup title to a non-heading element.
7. **Canonical and Open Graph tags** (WhatsApp/Facebook previews).
8. **Structured data:** Organization/JewelryStore (address, geo, hours, founder, `foundingDate`), Product, BreadcrumbList, FAQPage, Service, Article (guides).
9. **`robots.txt` and a dynamic `sitemap.xml`**, then submit to Search Console and Bing Webmaster Tools.
10. **Alt text:** automatic from the product name; manual for banners.
11. `noindex` on filter combinations, search results and empty categories.
12. **Off-site (your side):** create a **Google Business Profile** for the Saddar workshop (if customers can visit by appointment), plus Instagram and Facebook pages. Use the exact same name, address and phone everywhere. Ask happy customers for Google reviews.

---

## 9. Implementation status and open items

### Answers received (built into the copy)
- Domain **zevarsazi.com**. Karats **24K, 22K, 21K**. Diamonds are **natural and certified**, with a receipt stating weight and karat.
- Most pieces take **3–5 working days**. The advance is agreed in a meeting once requirements are final. Delivery is by secure shipment across Pakistan.
- Workshop: **SB/14, Shahzada Building, Dawood Pota Road, Saddar, Karachi**. Phone **0315-1182258**. The copy says "please call or message before visiting".
- **No** old gold buyback, exchange or remake. **Prices on request** everywhere. Testimonials are **nameless**. Men's rings and chains are **included**. Taxonomy restructured as in §6.1.

### What was built
| Area | Result |
|---|---|
| Taxonomy | 11 categories with their own pages (`/shop/<slug>`); materials Gold, Diamond and Silver (`/shop/<slug>-jewellery`). The Bridal and Casual types were removed; bridal is now a product switch. |
| Landing pages | `/bridal-jewellery` (bridal switch + Bridal Sets category; `/shop/bridal-sets` 301s here) and `/mens-jewellery` (Made for: men / unisex). |
| New pages | `/custom-jewellery`, `/jewellery-repair`, `/delivery-payment`, `/guides`, `/guides/<slug>`. |
| Rewritten pages | Home, About, Contact, FAQ, product page (spec table, price on request), footer, navigation, testimonials, newsletter. |
| Content in DB | `database/content_v4.sql`: category and material copy, 18 FAQs, 4 testimonials, 3 guides. |
| Technical | Unique title, description and canonical on every page; a single H1 per page; Open Graph tags; JSON-LD (JewelryStore, WebSite, BreadcrumbList, FAQPage, Product, Article); noindex on filtered and search views; 301s from old `shop?category[]=` URLs; `/sitemap.xml`; `robots.txt`. |
| Admin | SEO fields for categories, materials, products and guides; a Guides manager; jewellery details on products; site URL and phone settings. |

### Still open
1. **Business hours.** Blank for now. Add them in Settings and they appear on the Contact page.
2. **Repairs.** The copy doesn't say whether repairs are only for your own customers or for anyone. Tell me if you want that stated.
3. **Testimonial ratings.** All four are set to 5 stars. Adjust them in admin if needed.
4. **Images.** The logo (`media/logo.png` still shows the template brand), slider, banners and category tiles are template stock photos. Replace them with your own photography; category images can be uploaded in admin.
5. **Products.** Add real products with karat, weight, stones and "Made for" filled in, and tick the bridal switch where relevant.
6. **After launch.** Verify the site in Google Search Console and Bing Webmaster Tools and submit `https://zevarsazi.com/sitemap.xml`. Create a Google Business Profile for the Saddar workshop using exactly the address and phone above.
7. **Guides calendar.** 3 of the 12 guides in §8 are published. Write the rest at a steady pace.

---

## 10. Sources

All accessed 2026-12-08/09. They are market and competitor observations, not volume data.

- Closest competitor: [Zanvari – Saddar, since 1947](https://www.zanvari.com/pages/saad-akhtar), [Zanvari – Diamond Rings in Karachi](https://www.zanvari.com/pages/diamond-rings-in-karachi), [Zanvari – Diamond rings for men](https://www.zanvari.com/pages/diamond-rings-for-men-pakistan)
- Real-gold bridal pricing: [Almas – Golden Era bridal set](https://almasjewelers.com/products/golden-era-opulence-bridal-set), [Almas – Bridal Collection](https://almasjewelers.com/collections/bridal-collection), [Almas – Diamond Rings](https://almasjewelers.com/collections/diamond-rings)
- Price-query content: [Hanif – diamond ring prices](https://www.hanifjewellers.com/blogs/diamond-rings-price-in-pakistan), [Zalika – diamond ring prices 2026](https://zalikawomen.com/blogs/news/diamond-rings-price-in-pakistan-affordable-rings-2026)
- Karachi jeweller landscape: [Graana – top jewellery brands](https://graana.com/blog/top-jewellery-brands-in-pakistan), [Hanif – Pakistan's top jewellers](https://www.hanifjewellers.com/public/blogs/pakistans-top-jewellers), [Business Standard – made-to-order jewellery](https://www.business-standard.com/article/pti-stories/made-to-order-jewelery-clothes-at-pakistan-expo-114091200211_1.html)
- Making charges / karat: [Ujrat (making charges) calculator](https://tola-dfp.pages.dev/tools/making-charges), [goldpricedata – 22K per gram](https://www.goldpricedata.com/en/gold-rates/pakistan/gram/22k/), [UrduPoint – 21K rate](https://www.urdupoint.com/business/21k-gold-rate-in-pakistan.html)
- Purity / hallmarking: [ARY – identifying authentic gold](https://arynews.tv/identification-of-gold-step-by-step-guide), [PGJDC – assaying & hallmarking](https://pgjdc.org/company-initiatives.php?catId=28), [GIA – touchstone method](https://www.gia.edu/bench-tip-use-the-touchstone-method-for-testing-purity-karat-gold)
- Repair-search gap (only non-Pakistani results): [SH Jewellery – resizing & rhodium](https://www.shjewellery.com.au/pages/services-resizing-polishing-rhodium-plating), [Cartier – adjust & repair](https://www.cartier.com/en-sa/jewellery-adjust-repair.html)
- Old gold / buyback context: [Resale estimator](https://tola-dfp.pages.dev/tools/resale-estimator), [Dawn – gold trade](https://www.dawn.com/news/1956691)
- Design trends (bangles/kangan): [Jadeno – gold kangan prices](https://jadeno.pk/blogs/news/gold-kangan-price-in-pakistan-2024), [BlueStone – kangan designs 2026](https://blog.bluestone.com/gold-kangan-latest-design-2026/)
- Eid / seasonal: [Arab News – Kashmiri choorian](https://www.arabnews.pk/node/2637118), [Dawn – Eid shopping](https://www.dawn.com/news/1982482)

**Refresh triggers:** answers to §9 · domain goes live (pull Search Console data at 4–6 weeks) · 6 weeks before each Eid · start of the wedding season · any change in product range.

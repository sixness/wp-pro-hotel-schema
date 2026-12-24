# Changelog

## 1.10.1 — 2026-12-24
- Prices written the German, French or Swiss way are read correctly in the schema: "1.430 THB" → 1430 (it was 1.43), "1 430 THB" → 1430, "1.430,50" → 1430.5. Applies to rooms, offers, packages and treatments.
- Sizes with a decimal comma: "25,5 m²" → 25.5 (it was 255).

## 1.10.0 — 2026-12-24
- New: Site Info > Import / Export. Download every Site Info field as a CSV (one column per language), let the team fill it in with Excel or Google Sheets, and import the CSV or .xlsx again. The changes are shown before anything is saved, an empty cell changes nothing, "-" clears a field, and the last import can be undone.
- Importing a settings file without a logo no longer removes the site's logo.

## 1.9.3 — 2026-12-24
- Max guests: ages are no longer counted as guests ("3 adults and 1 child aged 5–11 years" → 4, in several languages), and "2–3 guests" is read as 3.
- Views, beds and amenities: an ID is never printed as a name on translated pages.
- Site Info in another language: default texts such as "- Hotel phone no. -" no longer appear on the form or on pages; an unfilled field uses the main language. Hotel type, country, 24-hour reception, pets and smoking always follow the main language.

## 1.9.2 — 2026-12-24
- Empty stays empty: a new site no longer starts with check-in 14:00 / check-out 12:00. Times already saved are kept.
- Offers: "15% off" in the price field is no longer read as a price of 15. "THB 1,300++" is marked as tax not included when no tax field says otherwise.
- Social links that are only the front page of a network (`https://www.facebook.com/`) are left out of the schema.
- Coming from 1.6.0, this update also brings 1.7.0 to 1.9.1 (Site Info, Spa, event venues with their own pages): see CHANGELOG.md. The schema stays the same until new fields are chosen or Site Info is imported.
- Detect fields prefers fields and taxonomies that have content over empty ones, and also finds `price_discount_rate`.

## 1.9.1 — 2026-12-24
- Site Info: every field has a Thai description of one line, so the boxes in a row line up.

## 1.9.0 — 2026-12-24
Schema that WP Pro Hotel Kit used to add is now made here, so any site can have it. Existing sites print exactly the same schema until new fields are chosen or the new option is switched on.
- New tab **Spa**: each spa post is a Service with an Offer per treatment and length (from a repeater, also with prices in a repeater inside it), category, audience and booking link. The spa is a DaySpa inside the hotel; its facts (hours, days, phone, facilities, photos …) are typed there or read field by field from an options page or post.
- **Event venues with a page of their own** (Venues & Packages): choose the post type and which field is which: use, photos, size, ceiling, setting, features, 11 layouts, tax, packages, questions. Each page gets MeetingRoom or EventVenue plus its package Offers; the meeting page gets a Service with rooms and packages. Venues typed in the settings keep working.
- **Offers**: book from / until, stay from / until, minimum nights, days in advance, promo code, booking link. **Packages**: valid from, tax, more photos, guests, venues, extras with a price. **Rooms**: price unit, tax, bedrooms, bathrooms, beds, category.
- Questions and answers of spa and venue pages (repeater) join the page's FAQPage.
- **Complete page schema** (Schema tab, off by default): breadcrumb, main subject of every page, article details, the hotel naming its rooms, venues and spa, the room price as its own offer, and Rank Math's graph with real numbers, yes/no values and "&".
- Field lists: cells of repeaters are no longer listed one by one, ACF fields nobody has filled in yet are, and a saved choice stays even when no post uses the field at the moment.
- Filters: wpphi_spa_schema, wpphi_spa_service_schema, wpphi_meeting_schema, wpphi_breadcrumb, wpphi_article_schema, wpphi_article_mentions, wpphi_mention_type, wpphi_author_schema.

## 1.8.0 — 2026-12-24
- **Site Info no longer needs ACF Pro.** Without it the plugin shows its own form with the same tabs and fields (photo, gallery, rows to add and drag). Values are saved the same way, so ACF Pro can be added or removed later without losing anything. With ACF Pro nothing changes.
- Facts saved by an ACF Site Info are found and imported even when ACF is switched off.
- Without ACF, translations work with WPML and Polylang: switch the admin language and fill in the Site Info of that language; empty fields use the main language.
- Link shortcuts for places without dynamic tags (WordPress menus, Gutenberg, free Elementor): `#site-phone`, `#site-email`, `#site-line`, `#site-map`, `#site-book`, `#site-facebook` … (list under Hotel Schema → Usage & tools).

## 1.7.0 — 2026-12-24
- **Site Info is part of the plugin** (needs ACF Pro): one page with the tabs General, Stay facts and Policy facts. Name, logo, contact, address, stay facts and policies are typed once; the schema, widgets, shortcodes and Elementor read them from there. Hotel Schema moves under the Site Info menu.
- After installing or updating, a notice offers to **import**: an existing Site Info options page is taken over in one click (same fields and values, nothing is rewritten, extra fields are kept, can be undone), facts typed in Hotel Schema fill the empty fields, or start empty, or import a settings file from another site (now with Site Info facts and photos).
- General: **Site Logo** (also the logo of the site), Phone, **Fax**, Email and **More contacts** (as many phones, emails, WhatsApp, LINE or links as needed). Old "Phone URL" / "Email URL" fields are gone from the form: those links are built from the number and the address, and designs that use them keep working.
- Elementor: the dynamic tags are now **Site Info: text / link / image**. The choices open at once and show today's value, e.g. "Phone (call) · +66…"; no tel: or mailto: to type.
- Booking link built from the Travelanium Property ID when no link is given.
- Schema: faxNumber, contactPoint, amenityFeature, availableLanguage, paymentAccepted, currenciesAccepted, foundingDate, smokingAllowed and hotel photos from Site Info.
- A policy sentence with {checkin_time} or {checkout_time} is hidden while that time is empty.

## 1.6.0 — 2026-12-22
- New tab **Venues & Packages**:
  - **Meeting rooms & venues**: type each venue once (MeetingRoom or EventVenue, size, "up to" guests, capacity for theatre / classroom / banquet / U-shape / boardroom / cocktail, description, features, photo) and choose the pages that show it. Those pages get MeetingRoom / EventVenue schema linked to the hotel. A warning shows when a capacity cannot fit the room's size (e.g. a row copied from a bigger room).
  - **Packages** (e.g. a wedding post type): each package page gets an Offer (price, tax included from "net" / "++", valid dates, inclusions) or, with no price, a Service; priced table rows become add-on offers. The hub page (e.g. Wedding) gets a Service with the packages as its catalog and the venues shown there. Expired packages are left out.
  - **Find in the page text**: price, inclusions, valid period and description can be read from the page itself when the site keeps them in Elementor ("Package Price: Baht 210,000 net", the list after "Package includes", "valid from 1st April 2027 until 31st March 2028").
- New Elementor widget **Venue Capacity** and shortcode `[wpp_venue_capacity]`: the venues' size and capacity by layout as a table (cards on phones), from the same settings as the schema.

## 1.5.2 — 2026-12-20
- Fix: Room Compare side by side — when the table scrolled sideways on a phone, the values slid under the first column and showed through it. The first column (and the "Amenities" title) now has a solid background (new setting *First column background*, white by default) and a light shadow.
- Fix: the theme's table styles (e.g. Hello Elementor's grey rows and cell borders) no longer show through Room Compare.

## 1.5.1 — 2026-12-20
- Fix: Room Compare buttons and room names took the theme's / Elementor kit's link colour and font (e.g. dark "Book now" text on a dark button), and their style settings in Elementor had no effect. They now always use the widget's own settings, on hover too.

## 1.5.0 — 2026-12-20
- New Elementor widget **Room Compare** (WP Pro category) and shortcode `[wpp_room_compare]`: the rooms compared in a table, read through the Rooms mapping (Hotel Schema → Rooms & Offers), so the numbers always match the HotelRoom schema.
  - **One room per row** (turns into one card per room on phones) or **rooms side by side** (first column stays in place while the table scrolls on phones).
  - Rows: max guests (as written, or "Up to 3 guests"), room size (m², ft², or both), bed, view, price from, amenities (short list with "+3 more", or check marks with one row per amenity when side by side). Rows no room has a value for are left out.
  - Pick the rooms (in the order you pick them) or show all; room photo; "View room" and "Book now" buttons (booking link from Hotel Schema, or your own); every label editable.
  - Style: lines, header and alternate-row backgrounds, padding, photo and column width, typography and colours, button colours and radius.

## 1.4.0 — 2026-12-20
- **One FAQPage per page**: Elementor Accordion, Toggle and Nested Accordion widgets with "FAQ Schema" on now join the plugin's FAQPage instead of printing a second one, so a page with an FAQ accordion and Policy Facts has a single FAQPage (Schema → *One FAQPage per page*, on by default). Their answers go in as plain text (no `<p>` tags or `&amp;`), and a stray backtick at the end of a question is dropped.
- Works with Elementor's element cache: those FAQ widgets are rendered on each visit so their questions are never missing.

## 1.3.1 — 2026-12-20
- Fix: with Rank Math, `petsAllowed: false` came out empty (`""`) in the hotel schema. Yes/no values merged into an SEO plugin's graph are now written as `"true"` / `"false"`.

## 1.3.0 — 2026-12-20
- Renamed **WP Pro Hotel Schema** (was WP Pro Hotel Info): plugin folder `wp-pro-hotel-schema`, GitHub repo `sixness/wp-pro-hotel-schema`, settings page *Hotel Schema*. Settings are kept: they stay in the same option, so a site moving from WP Pro Hotel Info only deactivates and deletes the old plugin, then installs this one.

## 1.2.2 — 2026-12-20
- The settings page is now called **Hotel Schema** in the WordPress dashboard menu (same address and settings as before).

## 1.2.1 — 2026-12-20
- Rooms, offers and lists are printed in their own JSON-LD script with the same `@id` as the SEO plugin's node, which keeps only what this plugin doesn't write (e.g. `mainEntityOfPage`). Rank Math turned their numbers and `true` into text ("3", "1") when they were inside its graph.

## 1.2.0 — 2026-12-20
- **Facts from the site's own Site Info**: on the Hotel tab, choose where the facts come from — typed in Hotel Info, an **ACF options page** (e.g. *Site Info.*) or a post of a site-info post type. Each field can then point to one of its fields (shown with a link icon and its current value); fields it doesn't have stay typed here. **Detect fields** links them from the field names. Everything — widget, shortcodes, dynamic tags, schema — follows the source, so the data lives in one place. WPML: the post of the current language is used.
- Social & review profiles can come from several fields at once (Facebook, Instagram, TripAdvisor, YouTube …).
- New fields **Address (one text)** — shown as is; schema uses it as the street address and picks out the postcode when the parts are empty — and **Booking link** — added to the Hotel schema as a `ReserveAction`; `[wpp_hotel field="booking_url"]`.
- Times from a source are read as written ("2 PM", "14.00", "12:00 noon").
- Phone links drop the "(0)" of numbers written like "+66 (0)76 391 123".

## 1.1.0 — 2026-12-20
- New **Rooms & Offers** tab: point each item to the field the site already uses (ACF fields — text, number, wysiwyg, gallery, image, taxonomy, true/false, date picker, relationship —, taxonomies, post meta, title / excerpt / featured image). **Detect fields** fills the choices from the field names.
- Room pages get **HotelRoom**: description, photos, max guests (reads "2 Adults + 1 Child, 3 Adults" as 3), size (m² or ft²), bed types, view and amenities, optional price from, linked to the hotel.
- Offer pages get **Offer**: description, image, category, price with currency, unit ("per room per night") and tax included, inclusions and rooms (itemOffered), booking period (validFrom / validThrough) and stay period (availabilityStarts / availabilityEnds) read from text such as "16 April – 31 October 2027" or "Now to 19 Dec 2026", or from a date picker; the **WP Pro Post Expiry** date wins when set.
- Expired offers: no Offer schema and left out of the list (can be switched off).
- The room and offer **list pages** (and their translations, or the post type archive) get an **ItemList**.
- With **Rank Math** or **Yoast**, the nodes replace the ones with the same @id (e.g. Rank Math PRO schema templates `%url%#hotelroom` / `%url%#offer`); empty or wrong values from templates (a validFrom like "At least 14 days before arrival", an empty price) are dropped.
- Filters: `wpphi_room_schema`, `wpphi_offer_schema`.

## 1.0.0 — 2026-12-20
- First release — part 1: **Policy Facts**.
- **Hotel Info** settings page: hotel type, name, description, address, coordinates, map link, phone, email, LINE ID, website, social / review profiles, check-in / check-out times, pets, star rating, rooms, price range, photo, logo.
- **Policy Facts**: check-in, check-out, children, pets, fees, cancellation and parking, plus your own; one sentence each, icon, on/off, drag to reorder, `{checkin_time}`-style placeholders.
- **Policy Facts** Elementor widget: accordion, list, grid or table, with full style controls.
- Shortcodes `[wpp_policy_facts]`, `[wpp_policy]`, `[wpp_hotel]`; Elementor Pro dynamic tags *Hotel Info* and *Hotel Info link*.
- **Hotel JSON-LD**, merged into Rank Math's or Yoast's Organization node when present; **FAQPage JSON-LD** from the policies shown on each page.
- WPML / Polylang string translation, settings export / import, updates from GitHub Releases.

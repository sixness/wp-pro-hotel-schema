# WP Pro Hotel Schema

One place for a hotel's facts — by **WP Pro Design**. Requires WordPress 6.0+ and PHP 7.4+. The widget needs Elementor (free is enough); the shortcodes and schema work without it.

Fill in the hotel's name, address, phone, LINE and one-sentence policies once. The **Policy Facts** widget, the shortcodes, Elementor dynamic tags and the **Hotel + FAQPage JSON-LD** all read from there, so the website and AI search always give the same answer.

## What to install first

Only WordPress 6.0+ with PHP 7.4+. Everything else is optional:

| Plugin | Needed for | Without it |
|---|---|---|
| ACF Pro | Nothing | Site Info uses the plugin's own form |
| Elementor | The widgets | Use the shortcodes |
| Elementor Pro | Picking phone, email … under Dynamic Tags | Use the link shortcuts (`#site-phone`, `#site-email`, `#site-map` …) or shortcodes |
| Rank Math / Yoast | Nothing | The plugin prints its own schema |

**New site:** activate, click *เริ่มกรอก Site Info* in the notice (or import a settings file), fill in the tabs, then choose the room and offer post types under Hotel Schema → Rooms & Offers.

**Existing site:** back up, update the plugin, click *นำเข้าข้อมูล* in the notice, check Site Info, then clear the page cache. Undo is under Hotel Schema → Usage & tools. Only remove ACF when no page, template or post type of the site uses it any more: this plugin does not need it, but the design may.

## Part 1 — Policy Facts

### Settings (WP admin → Hotel Schema)
- **Hotel**: type (Hotel, Resort, Lodging business …), name, description, address, coordinates, map link, phone, email, **LINE ID**, website, social / review profiles, check-in and check-out times, pets (schema), star rating, number of rooms, price range, main photo, logo.
- **Policy Facts**: check-in, check-out, children, pets, fees, cancellation, parking — plus any you add (breakfast, Wi-Fi, smoking, extra bed …). Each has a short label, a question and **one answer sentence**, an icon and an on/off switch; drag to reorder. An empty answer hides the policy everywhere. Answers can use `{checkin_time}`, `{checkout_time}`, `{hotel_name}`, `{phone}`, `{email}`, `{line_id}`, `{address}`.
- **Schema**: Hotel schema Automatic / own script / off, on the home page or every page; FAQPage on/off; a live JSON-LD preview with links to the Rich Results Test.
- **Usage & tools**: shortcode cheat sheet with the current values, settings export / import (copy a hotel's set-up to its staging site), reset.

### Policy Facts widget (Elementor → WP Pro)
- Layouts: **Accordion (FAQ)**, **List**, **Grid / cards** (columns per device) and **Table** (label · answer).
- Pick which policies to show (empty = all), question or short label as the title, title tag, icons on/off, accordion open first / none / all, one open at a time, chevron or plus toggle.
- Style: spacing, background (and when open), divider colour, border, radius, padding, shadow, alignment; icon colour, circle, size and line weight; title and answer typography and colours; table label width.
- **Add to FAQPage schema** (on by default).

### Shortcodes
| Shortcode | Shows |
|---|---|
| `[wpp_policy_facts]` | All policies as an accordion, with FAQPage schema |
| `[wpp_policy_facts items="checkin,checkout,pets" layout="table"]` | Some policies; `layout` = accordion, list, grid, table |
| `[wpp_policy_facts layout="grid" columns="3" title="label"]` | Grid of short labels with icons |
| `[wpp_policy id="pets"]` | One answer as text (`part="question"` for the question) |
| `[wpp_hotel field="phone" link="yes"]` | One hotel fact; `link="yes"` for phone, email, line_id, address (map), website |

Other attributes of `[wpp_policy_facts]`: `icons="no"`, `open="none|all"`, `exclusive="yes"`, `tag="h4"`, `schema="no"`.

### Dynamic tags (Elementor Pro)
Group **Site Info**: *Site Info: text*, *Site Info: link* (tel:, mailto:, LINE, map, booking and every extra contact) and *Site Info: image* (logo, cover).

### Schema
- **Hotel** (or Resort …): name, description, url, telephone, email, image, logo, address, geo, hasMap, priceRange, starRating, numberOfRooms, checkinTime, checkoutTime, petsAllowed, sameAs (+ LINE).
- With **Rank Math** or **Yoast** and *Automatic*, the facts are merged into the SEO plugin's `#organization` node — one hotel with one `@id`, types such as `["Resort","Organization"]` — instead of a second hotel. Two nodes with that `@id` (e.g. Organization plus a custom Hotel node, as on Nora Buri) are folded into one.
- **One FAQPage per page**: Elementor Accordion / Toggle / Nested Accordion widgets with *FAQ Schema* on join the same FAQPage instead of printing a second one (setting, on by default).
- **FAQPage** only on pages that show Policy Facts, with only the policies shown there; several blocks on one page become one FAQPage. Nothing is added in the Elementor editor.
- Filters: `wpphi_hotel_schema`, `wpphi_faq_schema`.

### Facts from the site's own Site Info
If the site already keeps its address, phone and links in an **ACF options page** (e.g. *Site Info.*) or a site-info post, choose it under **Hotel → Where the facts come from** and click **Detect fields**. Each field then points to the source field (shown with a link icon and its current value), so editors keep updating the place they know and everything here follows. Fields the source doesn't have (name, coordinates, check-in times, stars …) stay typed in Hotel Schema.

### Room Compare widget (Elementor → WP Pro)
The rooms compared in a table — one room per row (cards on phones) or side by side with an amenity check-mark matrix — read through the Rooms mapping below, so the numbers match the HotelRoom schema. Shortcode: `[wpp_room_compare rooms="12,15" rows="guests,size,bed,view,price,amenities" layout="rows|columns" amenities="list|matrix" guests="text|max" both_units="yes"]`.

## Part 2 — Rooms & Offers schema

**Hotel Schema → Rooms & Offers**: choose the post type of the rooms and of the offers, then point each item to the field the site already uses (ACF field, taxonomy, post meta, title, excerpt, featured image). **Detect fields** fills the choices from the field names; check and save. A preview shows the schema of the first item.

| Page | Schema |
|---|---|
| Room | `HotelRoom` — description, photos, occupancy (max guests), floorSize, bed, amenityFeature (view + amenities), optional price from; `containedInPlace` → the hotel |
| Offer | `Offer` — description, image, category, price / priceCurrency / priceSpecification (unit, tax included), itemOffered (rooms + inclusions), validFrom / validThrough (booking period or WP Pro Post Expiry), availabilityStarts / availabilityEnds (stay period); `seller` → the hotel |
| Room / offer list page | `ItemList` of the published rooms / current offers |

- Text is read the way hotels write it: "2 Adults + 1 Child, 3 Adults" → 3 guests, "64 sq.m." → 64, "16 April – 31 October 2027", "1 – 20 Apr 2026", "Now to 19 Dec 2026", "31/10/2027", ACF date pickers. Text with no date is ignored.
- Expired offers get no Offer schema and leave the list (setting).
- With Rank Math / Yoast the nodes replace the ones with the same `@id` (`<url>#hotelroom`, `<url>#offer`), so Rank Math PRO schema templates and this plugin never give two different rooms or offers for one page.

## Part 3 — Venues & Packages schema (Hotel Schema → Venues & Packages)
Meeting rooms, ballrooms and wedding venues are typed once (they usually live only in an Elementor table): name, MeetingRoom or EventVenue, size, "up to" guests, capacity for theatre / classroom / banquet / U-shape / boardroom / cocktail, description, features, photo, and the pages that show it.

| Where | Schema |
|---|---|
| Pages chosen for a venue | `MeetingRoom` / `EventVenue` — floorSize, maximumAttendeeCapacity, capacity per layout and features as amenityFeature, `containedInPlace` → the hotel |
| Package page (e.g. a wedding package post) with a price | `Offer` — price, priceCurrency, tax included (from "net" / "++"), validFrom / validThrough, itemOffered (the package as a Service + its inclusions), `seller` → the hotel |
| Package page with no price | `Service`; priced table rows ("Wedding video – From Baht 35,000") become an OfferCatalog of add-ons |
| Hub page (e.g. Wedding) | `Service` (serviceType Wedding, provider → the hotel) with the priced packages as its OfferCatalog and the venues shown there |

- **Find in the page text** reads facts sites keep in Elementor: the price after "Price" ("Package Price: Baht 210,000 net"), the list after "Package includes", the "valid from 1st April 2027 until 31st March 2028" sentence.
- Expired packages (valid period or WP Pro Post Expiry date passed) get no schema and leave the catalog.
- A capacity that cannot fit the size (more than 2.5 guests per m²) shows a warning on the settings page.
- None of this is `Event`: Event is only for a dated event (a New Year gala), never for a venue or package page.

### Venues, spa and packages kept as posts (1.9.0)
When a site has a post type for venues or spa pages, choose it in **Venues & Packages** or **Spa**, press **Detect fields**, check the choices and save. Lists of treatments or packages are read from a repeater: choose the repeater, and its columns are filled in from their names. Then switch on **Schema → Complete page schema** and test one page of each kind in the Rich Results Test.

### Venue Capacity widget (Elementor → WP Pro)
The venues' size and capacity by layout as a table (cards on phones), from the same settings as the schema. Shortcode: `[wpp_venue_capacity venues="tamarind-bay,marlin" columns="size,theatre,banquet,classroom" both_units="yes" description="yes"]`.

### Translations
`wpml-config.xml` registers the name, description, address, labels, questions and answers (and venue names, descriptions and features) as admin texts, so WPML / Polylang String Translation gives each language its own sentences and its own FAQPage.

## Install

1. Download `wp-pro-hotel-schema.zip` from the [latest release](https://github.com/sixness/wp-pro-hotel-schema/releases/latest).
2. WordPress admin → **Plugins → Add New → Upload Plugin** → choose the zip → **Install Now** → **Activate**.
3. Fill in **Hotel Schema** in the admin menu, then add the **Policy Facts** widget (WP Pro category) or a shortcode.

Updates come from GitHub Releases: "Update now" appears on the Plugins page.

## Releasing a new version

1. In `wp-pro-hotel-schema.php` bump **both** the `Version:` header and `WPPHI_VERSION` to the same number (and `Last Updated:`).
2. Add a `## X.Y.Z — YYYY-MM-DD` section at the top of `CHANGELOG.md`.
3. Commit to `main` (locally or in GitHub's web editor).

The **Release** workflow then builds `wp-pro-hotel-schema.zip`, creates Release `vX.Y.Z` with the changelog notes and attaches the zip. Sites pick it up within ~6 hours, or immediately via **Check for updates** under the plugin name.

## License

GPL-2.0-or-later

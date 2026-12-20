# Changelog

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

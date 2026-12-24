=== WP Pro Hotel Schema ===
By WP Pro Design. Widget needs Elementor (free is enough); shortcodes and schema work without it.
Settings: WP admin > Hotel Schema. Widget: Elementor panel > WP Pro > Policy Facts.

--------------------------------------------------------------------------------
Hotel Schema > Hotel
--------------------------------------------------------------------------------
Where the facts come from: Typed here | an ACF options page (e.g. Site Info.) | a site-info post.
- With a source, each field below has a choice: "— Type it here —" or one of the source's fields
  (then shown with a link icon and its current value). Detect fields links them from the field names.
- Social & review profiles: pick several fields.
- Address (one text): shown as is; used as the schema street address when the parts are empty.
- Booking link: Hotel schema ReserveAction; [wpp_hotel field="booking_url"].
- Type: Hotel | Resort | Lodging business | Bed and breakfast | Hostel | Motel | Campground (schema @type)
- Hotel name (empty = site title), short description
- Address: street, city / district, province / region, postal code, country code (TH), latitude, longitude,
  map link (empty = Google Maps link from the coordinates or the address)
- Contact: phone, email, LINE ID (@name or a full LINE link), website (empty = this site),
  social & review profiles (one link per line)
- Stay facts: check-in time, check-out time, pets allowed for schema (Yes / No / use the Pets sentence),
  star rating, number of rooms, price range, main photo, logo

--------------------------------------------------------------------------------
Hotel Schema > Policy Facts
--------------------------------------------------------------------------------
Each row: on/off, icon, short label (Pets), question (Are pets allowed?), answer (one sentence).
- Empty answer or switched off = hidden everywhere (widget, shortcodes, schema).
- Drag rows to reorder; "Add a policy" for your own (breakfast, Wi-Fi, smoking, extra bed, transfer …).
- Placeholders in answers: {checkin_time} {checkout_time} {hotel_name} {phone} {email} {line_id} {address}
- Time format for {checkin_time}/{checkout_time}: empty = site setting; H:i = 14:00, g:i A = 2:00 PM.
- The code under each row ([wpp_policy id="..."]) is the policy's id for shortcodes and the widget.

--------------------------------------------------------------------------------
Hotel Schema > Rooms & Offers
--------------------------------------------------------------------------------
For Rooms and for Offers:
- Post type (— Off — = no schema), Detect fields (fills empty choices from the field names)
- Each item points to a field: Post (title, excerpt, content, featured image), a taxonomy, or a custom
  field (ACF or post meta).
Rooms: room name, description, photos, max guests, room size, bed type, view, amenities, price from;
       room size unit (m² / ft²), schema type (HotelRoom / Suite / Accommodation), list page
Offers: offer name, description, image, price, currency, price unit, tax included, inclusions, category,
        booking period, stay period, rooms in this offer; default currency; expired offers (hide); list page
- Booking period → validFrom / validThrough; stay period → availabilityStarts / availabilityEnds.
  WP Pro Post Expiry's date, when set, is the end of the booking period.
- Preview shows the schema of the first published room / offer.

--------------------------------------------------------------------------------
Hotel Schema > Schema
--------------------------------------------------------------------------------
- Hotel schema: Automatic (merge into Rank Math / Yoast Organization node when present, otherwise own
  script) | Always own script | Off
- Where: home page (every language) | every page
- FAQPage schema: on pages that show Policy Facts, with only the policies shown there.
- Preview of the JSON-LD + links to Google Rich Results Test and the Schema.org validator.

--------------------------------------------------------------------------------
Policy Facts widget
--------------------------------------------------------------------------------
Content
- Show: pick policies (empty = all with an answer; order follows the settings page)
- Layout: Accordion (FAQ) | List | Grid / cards | Table (label · answer)
- Columns (grid, per device), Title shows: Question | Short label, Title HTML tag, Icons
- Accordion: open at start (first / none / all), one open at a time, toggle icon (chevron / plus / none)
- Add to FAQPage schema (on)
Style
- Items: space between, background, background when open, divider colour, border, radius, padding,
  shadow, alignment (grid / list)
- Icon: colour, background, icon size, circle size, line weight
- Title: typography, colour, colour when open / hover, label column width (table), toggle colour
- Answer: typography, colour, link colour, space above

--------------------------------------------------------------------------------
Room Compare widget
--------------------------------------------------------------------------------
Content > Rooms: rooms (empty = all), layout (one room per row | rooms side by side), compare (rows, in
  order), room photo, guests shown as (as written | most guests), size in m² and ft², amenities (short list |
  check marks, side by side only), amenities listed
Content > Labels & buttons: first column, a label per row, most guests text (%d), before the price,
  more amenities text (%d), room page button, book button, book link (empty = hotel booking link)
Style: table (lines, header / alternate row background, padding, photo width, room column width),
  text (headings, room name, values, check mark), buttons (typography, colours, radius)

--------------------------------------------------------------------------------
Hotel Schema > Venues & Packages
--------------------------------------------------------------------------------
Meeting rooms & venues: name, type (MeetingRoom | EventVenue), size (m² or ft²), up to (guests),
  capacity: theatre, classroom, banquet, U-shape, boardroom, cocktail (empty = layout not offered),
  description, features (one per line), photo, schema on these pages. Warning when the capacity
  cannot fit the size.
Packages: post type, package name, description, image, price, inclusions, valid period
  ("Find in the page text" for price / inclusions / valid period / description), service type
  (e.g. Wedding), hub page, service name, default currency, expired packages.
Schema: venue pages > MeetingRoom / EventVenue; package page > Offer (with price) or Service;
  hub page > Service + OfferCatalog of the packages.

--------------------------------------------------------------------------------
Venue Capacity widget
--------------------------------------------------------------------------------
Content > Venues: venues (empty = all), columns (empty = every column with a value), size in m² and
  ft², description under the name, photo
Content > Labels: first column, a label per column, "Up to" value (%d), empty cell
Style: lines, header background / text, alternate rows, first column background, venue name, numbers,
  cell padding, photo width, typography

--------------------------------------------------------------------------------
Shortcodes
--------------------------------------------------------------------------------
[wpp_policy_facts items="checkin,pets" layout="accordion|list|grid|table" title="question|label"
                  icons="yes|no" open="first|none|all" exclusive="no|yes" tag="h3" schema="yes|no" columns="3"]
[wpp_policy id="pets"]               answer text      ( part="question" for the question )
[wpp_room_compare rows="guests,size,bed,view,price,amenities" layout="rows|columns" amenities="list|matrix"
                  guests="text|max" images="yes|no" both_units="no|yes" rooms="12,15"]
[wpp_venue_capacity venues="tamarind-bay,marlin" columns="size,guests,theatre,classroom,banquet,ushape,boardroom,cocktail"
                    both_units="no|yes" description="no|yes" images="no|yes" venue_label="Venue"]
[wpp_hotel field="phone" link="yes"] one hotel fact
  fields: name address phone email line_id line_url website map_url checkin_time checkout_time description
          street locality region postal country price_range star_rating rooms policy:{id}
  link="yes": phone (tel:), email (mailto:), line_id (add friend), address (map), name / website

--------------------------------------------------------------------------------
Elementor Pro dynamic tags (group "Hotel Info")
--------------------------------------------------------------------------------
- Hotel Info: any field above, or a policy answer
- Hotel Info link: phone, email, LINE, map, website

--------------------------------------------------------------------------------
Translations
--------------------------------------------------------------------------------
WPML / Polylang: String Translation > admin texts > wpphi_settings (name, description, address,
labels, questions, answers).

--------------------------------------------------------------------------------
Hotel Schema > Spa, and Event venues with a page of their own (1.9.0)
--------------------------------------------------------------------------------
Choose the post type > Detect fields > check > Save. Treatments and packages come from a repeater;
its columns are filled in from their names. Schema > Complete page schema connects all pages.

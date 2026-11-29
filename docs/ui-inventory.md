# Homepage UI Completeness Inventory

Every interactive link, button, form, dropdown, and category chip rendered on the Govipola homepage (`GET /`) and shared navigation layout.

## Header Navigation (`resources/views/layouts/app.blade.php`)
- **Brand logo + wordmark + slogan (`$brandManager->wordmark()` & `$brandManager->get('slogan')`)**: Links to `route('marketplace.index')` (`/`).
- **Marketplace link**: `route('marketplace.index')`.
- **Wanted link**: `route('wanted.index')`.
- **How [Brand] Works link**: `route('marketplace.index') . '#how-it-works'`.
- **Categories dropdown button** (Alpine state `catMenuOpen`):
  - **Vegetables & Fruits**: `route('marketplace.index', ['vertical' => 'produce']) . '#harvests'`
  - **Paddy and Other Crops**: `route('marketplace.index', ['vertical' => 'produce', 'category_slug' => 'paddy']) . '#harvests'`
  - **Tractors**: `route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => 'tractors']) . '#vehicles'`
  - **Lorries**: `route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => 'lorries']) . '#vehicles'`
  - **Pickups**: `route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => 'pickups']) . '#vehicles'`
  - **Three-wheelers**: `route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => 'three-wheelers']) . '#vehicles'`
  - **Browse all categories**: `route('marketplace.index') . '#categories'`
- **Language switcher (`EN` / `සිං` / `தமிழ்`)**: `route('lang.switch', 'en'|'si'|'ta')`.
- **Dark mode toggle**: `toggleTheme()` (`localStorage.theme` + `html.dark`).
- **Install App CTA**: `triggerInstallApp()` PWA prompt / native share helper.
- **Sign in / Register (guests)**: `route('login')`, `route('register')`.

## Hero Section (`resources/views/marketplace/index.blade.php`)
- **Primary Badge**: Dynamic from `brand_settings` (`badge`), strictly one badge above H1.
- **Slogan (`<h1>`) & Supporting Tagline**: Dynamic per locale via `BrandManager` (`slogan`, `subline`).
- **Search Form (`GET /#harvests`)**:
  - Category select (`vertical`: `all`, `produce`, `vehicles`) managed by `heroSearchSelector` Alpine component updating the search input placeholder dynamically.
  - Query input (`name="q"`).
  - Submit button (`Search`).
- **Hero CTAs**:
  - `Start selling` -> `route('register', ['intent' => 'selling', 'role' => 'farmer'])` (guests) or `route('listings.create')` (logged-in sellers).
  - `Start buying` -> `route('register', ['intent' => 'buying', 'role' => 'buyer'])` (guests) or `route('bids.my')` (logged-in buyers).
- **Hero Right Category Tiles**:
  - Produce tile (`Vegetables & Fruits` + `Browse produce`) -> `route('marketplace.index', ['vertical' => 'produce']) . '#harvests'`.
  - Vehicles tile (`Vehicles` + `Browse vehicles`) -> `route('marketplace.index', ['vertical' => 'vehicles']) . '#vehicles'`.

## Daily Produce Prices Strip (`resources/views/components/produce-price-strip.blade.php`)
- Shown on homepage & produce views; hidden when `vertical=vehicles`.
- Renders empty state notice + `View all` link when `market_prices` has no rows.
- Header pill -> `route('market-prices.index')`; each crop pill -> `route('market-prices.index', ['crop' => $mp->crop_name])`.

## Explore Your Marketplace (`#categories`)
- **Vegetables & Fruits card**: `Browse all` (`vertical=produce`) + 4 sub-category chips (`vegetables`, `fruits`, `paddy`, `other-crops`) linking to `/?vertical=produce&category_slug=<slug>#harvests`.
- **Vehicles card**: `Browse all` (`vertical=vehicles`) + 4 sub-category chips (`tractors`, `lorries`, `pickups`, `three-wheelers`) linking to `/?vertical=vehicles&category_slug=<slug>#harvests`.

## Listings & Filter Controls (`#harvests`)
- Quick vertical pills (`All categories`, `Produce`, `Vehicles`).
- Desktop inline District filter form (`Apply Filters`).
- Mobile `< 768px` `Filters` button -> opens `mobileFilterSheet` Alpine bottom-sheet modal with Vertical + District selectors + `Clear filters` + `Apply Filters`.
- **Latest Produce** cards (`listing-card.blade.php`): Link to `route('listings.show', $listing)` (`View Harvest`), plus optional `shop.show` link.
- **Latest Vehicles** cards (`vehicle-card.blade.php`): Link to `route('listings.show', $listing)` (`View Vehicle`).

## How [Brand] Works (`#how-it-works`)
- 3 informational steps (`Discover`, `Place a Bid`, `Complete the Deal`) with inline outline SVG icons.

## Footer (`resources/views/layouts/app.blade.php`)
- Brand logo, wordmark, localized slogan, settlement notice.
- Links: `About Us` (`/about`), `Contact` (`/contact`), `Terms & Conditions` (`/terms`), `Privacy Policy` (`/privacy`), `Help` (`/help`), `Points Policy` (`/points-policy`).
- Social media links (Facebook, YouTube, WhatsApp) rendered from `BrandManager` settings with external target attributes.

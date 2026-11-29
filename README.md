# Govipola — Semi-Blind Agri Bidding Marketplace

Production-oriented Laravel 11 + Tailwind CSS + Alpine.js platform for Sri Lankan harvest ranked bidding.

## Features

- Farmer storefronts with **2 free active listing slots** (+ Rs. 200 extra slots)
- Full-lot vs partial-quantity selling modes
- **Bid Service Credits** (non-refundable prepaid units, CBSL-aligned — not a cash wallet)
- Guest + registered bidding with auto account creation by phone
- Semi-blind ranked leaderboard (`රු. *** 🔒`) with owner unmasking
- Farmer accept / report-reject with strike-based auto-ban
- Pessimistic locking, policies, honeypots, rate limits, security headers, audit ledger

## Quick start

```bash
composer install
cp .env.example .env   # if needed
php artisan key:generate
# Ensure DB_CONNECTION=sqlite and database/database.sqlite exists
php artisan migrate:fresh --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

### Demo accounts (password: `Password1`)

| Role   | Phone       |
|--------|-------------|
| Farmer | 0771111001  |
| Farmer | 0771111002  |
| Buyer  | 0772222001  |

## Security notes

- Financial fields (`credit_balance`, `extra_listing_slots`, `complaint_strikes`, `is_banned`, `role` mutations) are not mass-assigned via unsafe updates; credits/slots mutate only through `CreditService`.
- Bid amounts are masked at the service layer before views (`BiddingService::buildLeaderboard`).
- All bid/credit/accept flows use `DB::transaction` + `lockForUpdate()`.

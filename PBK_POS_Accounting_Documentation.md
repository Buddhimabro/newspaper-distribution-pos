# PBK POS System — Accounting & Financial Documentation

**System:** PBK Newspaper Distribution POS  
**Database:** `pawara_pos` (MySQL)  
**Last Updated:** February 2026

---

## Table of Contents

1. [System Overview](#1-system-overview)
2. [Database Tables (Accounting Related)](#2-database-tables-accounting-related)
3. [Sale / Order Flow](#3-sale--order-flow)
4. [Payment Flow](#4-payment-flow)
5. [Returns & Refunds Flow](#5-returns--refunds-flow)
6. [Stock Management](#6-stock-management)
7. [Pricing Model & Margins](#7-pricing-model--margins)
8. [Ledger System (Dealer Balance Tracking)](#8-ledger-system-dealer-balance-tracking)
9. [Invoice Numbering](#9-invoice-numbering)
10. [Dealer Reports & Balance Summary](#10-dealer-reports--balance-summary)
11. [Daily & Monthly Summary Reports](#11-daily--monthly-summary-reports)
12. [Access Control for Financial Operations](#12-access-control-for-financial-operations)
13. [Data Integrity & Business Rules](#13-data-integrity--business-rules)

---

## 1. System Overview

This POS system manages the distribution of newspapers and publications from publishers to sub-dealers (shops/agencies). The core financial cycle is:

```
Publishers ──[supply stock]──► PBK Shop ──[sell orders]──► Sub-Dealers
                                  ▲                            │
                                  │         [payments] ◄───────┤
                                  │         [returns]  ◄───────┘
```

**Key financial flows:**
- **Inbound:** Stock received from publishers (cost tracked)
- **Outbound:** Sales orders to sub-dealers (revenue tracked)
- **Collections:** Payments from sub-dealers (cash, bank transfer, cheque)
- **Returns:** Unsold/defective items returned by sub-dealers
- **Ledger:** Running balance per dealer tracking what they owe

---

## 2. Database Tables (Accounting Related)

### 2.1 `daily_stock` — Inventory Tracking

| Column | Type | Purpose |
|--------|------|---------|
| `daily_stock_id` | INT PK AUTO_INCREMENT | Primary key |
| `date` | DATE | Stock date |
| `fk_product_id` | INT FK → product | Which publication |
| `quantity_recevied` | INT | Qty received from publisher |
| `unit_price` | DECIMAL | **Cost price** (what we pay the publisher) |
| `selling_price` | DECIMAL | **Selling price** (what sub-dealers pay us) |
| `quantity_availalble` | VARCHAR (cast to UNSIGNED) | Remaining unsold qty |
| `is_closed` | TINYINT(1) DEFAULT 0 | Stock day lock flag |

### 2.2 `shop_sales` — Sales Orders

| Column | Type | Purpose |
|--------|------|---------|
| `sales_id` | INT PK (manual MAX+1) | Primary key |
| `invoice_number` | VARCHAR(30) | Format: `INV-YYYYMMDD-NNNN` |
| `fk_sub_id` | INT FK → sub_name | Which dealer bought |
| `quantity` | INT | Total items in order |
| `total_amount` | DECIMAL | Total order value |
| `issued_date` | DATE | Sale date |
| `user_user_id` | INT FK → user | Cashier who processed |

### 2.3 `sales_items` — Order Line Items

| Column | Type | Purpose |
|--------|------|---------|
| `sale_items_id` | VARCHAR PK (manual) | Format: `{salesId}_{lineNum}` |
| `fk_daily_stock_id` | INT FK → daily_stock | Which stock entry |
| `fk_shop_sales_id` | INT FK → shop_sales | Parent order |
| `quantity` | INT | Line item qty |
| `unit_price` | DECIMAL | Selling price per unit |
| `line_total` | DECIMAL | `quantity × unit_price` |

### 2.4 `payments` — Payment Collections

| Column | Type | Purpose |
|--------|------|---------|
| `payment_id` | INT PK AUTO_INCREMENT | Primary key |
| `sub_id` | INT FK → sub_name | Which dealer paid |
| `payment_method` | VARCHAR | `Cash` / `Bank Transfer` / `Cheque` |
| `reference_number` | VARCHAR | Cheque no. or bank ref |
| `payment_ammount` | DECIMAL | Amount received |
| `payment_date` | DATE | Payment date |

### 2.5 `shop_returns` — Return Records

| Column | Type | Purpose |
|--------|------|---------|
| `shop_returns_id` | INT PK (manual MAX+1) | Primary key |
| `daily_stock_id` | INT FK → daily_stock | Stock item returned |
| `sub_id` | INT FK → sub_name | Dealer returning |
| `return_quantity` | INT | Qty returned |
| `return_value` | DECIMAL | Monetary value |
| `return_date` | DATE | Return date |
| `refund_status_id` | INT FK → refund_status | 1=Pending, 2=Refunded, 3=Rejected |
| `restore_stock` | TINYINT(1) DEFAULT 1 | Whether stock is eligible for restoration |

### 2.6 `refund_status` — Lookup Table

| ID | Status | Meaning |
|----|--------|---------|
| 1 | Pending | Return received, refund not yet processed |
| 2 | Refunded | Return accepted, balance adjusted |
| 3 | Rejected | Return denied, no financial effect |

### 2.7 `ledger` — Financial Ledger (Running Balance)

| Column | Type | Purpose |
|--------|------|---------|
| `ledger_id` | INT PK AUTO_INCREMENT | Sequential order |
| `sub_id` | INT FK → sub_name | Dealer account |
| `transaction_type` | VARCHAR | `Sale`, `Payment`, `Return`, `Return Reversal`, `Payment Reversal` |
| `debit` | DECIMAL | Amount that increases dealer's debt |
| `credit` | DECIMAL | Amount that decreases dealer's debt |
| `balance_after` | DECIMAL | Running balance after this transaction |
| `created_at` | DATETIME | Timestamp |

### 2.8 `daily_price_table` — Latest Price Lookup

| Column | Type | Purpose |
|--------|------|---------|
| `price` | DECIMAL | Current selling price |
| `fk_product_id` | INT FK → product | Upserted when stock is added |

### 2.9 `saved_bills` — Bill Archive

| Column | Type | Purpose |
|--------|------|---------|
| `bill_id` | INT PK AUTO_INCREMENT | Primary key |
| `sales_id` | INT | Links to shop_sales |
| `sub_name` | VARCHAR | Dealer name |
| `bill_date` | DATE | Bill date |
| `total_amount` | DECIMAL(12,2) | Order total |
| `filename` | VARCHAR | HTML file stored in `/bills/` folder |

---

## 3. Sale / Order Flow

**Backend:** `Main/place_order.php`

### Step-by-Step Process

```
1. Validate → 2. Generate Invoice → 3. Insert Sale → 4. Insert Line Items
                                                            ↓
5. Reduce Stock ← ← ← ← ← ← ← ← ← ← ← ← ← ← ← ← ← ←┘
       ↓
6. Create Ledger DEBIT Entry
       ↓
7. Return Response (invoice, balance)
```

### Detailed Breakdown

**Step 1 — Validate:** Checks if any referenced stock item has `is_closed = 1`. If so, the entire order is rejected.

**Step 2 — Generate Invoice Number:**
```
Next ID     = MAX(sales_id) + 1
Invoice Date = YYYYMMDD (date with dashes removed)
Invoice No.  = "INV-" + InvoiceDate + "-" + zero-padded(NextID, 4 digits)
```
Example: `INV-20260208-0019`

**Step 3 — Insert Sale Record:** Stores the order header in `shop_sales`.

**Step 4 — Insert Line Items:** Each product in the order becomes a `sales_items` row with:
```
line_total = quantity × selling_price
```

**Step 5 — Reduce Stock:** For each line item:
```
quantity_availalble = quantity_availalble - sold_quantity
```

**Step 6 — Ledger Debit Entry:**
```
Previous Balance = last balance_after for this dealer
New Balance      = Previous Balance + total_amount
→ INSERT ledger: type='Sale', debit=total_amount, credit=0, balance_after=New Balance
```

> **Sales INCREASE the dealer's outstanding balance.**

### Calculation Formulas

```
Line Total   = Quantity × Selling Price (per unit)
Order Total  = Sum of all Line Totals
```

---

## 4. Payment Flow

**Backend:** `Main/add_payment.php`

### Payment Methods

| Method | Reference | Example |
|--------|-----------|---------|
| Cash | Not required | — |
| Bank Transfer | Bank reference number | `BOC-2026020701` |
| Cheque | Cheque number | `CHQ-990011` |

### Step-by-Step Process

```
1. Insert Payment Record
       ↓
2. Create Ledger CREDIT Entry
       ↓
3. Return Updated Balance
```

**Ledger Credit Entry:**
```
Previous Balance = last balance_after for this dealer
New Balance      = Previous Balance - payment_amount
→ INSERT ledger: type='Payment', debit=0, credit=amount, balance_after=New Balance
```

> **Payments DECREASE the dealer's outstanding balance.**

### Payment Deletion (Admin Only)

**Backend:** `Main/delete_payment.php`

When a payment is deleted:
1. The payment record is removed
2. A **reversal entry** is added to the ledger:
```
→ INSERT ledger: type='Payment Reversal', debit=amount, credit=0
→ balance_after = Previous Balance + amount (balance goes back up)
```

> **Deleting a payment reverses its financial effect by adding a debit.**

---

## 5. Returns & Refunds Flow

**Backend:** `Main/add_return.php`, `Main/update_return_status.php`

### Creating a Return

```
1. Determine if stock can be restored (same-day check)
       ↓
2. Insert Return Record
       ↓
3. Apply Effects Based on Status
```

**Stock Restore Rule:**
```
If return_date = stock.date → restore_stock = 1 (eligible)
If return_date ≠ stock.date → restore_stock = 0 (not eligible, stock already settled)
```

### Effects by Refund Status

| Status | Stock Effect | Ledger Effect |
|--------|-------------|---------------|
| **Pending** | ❌ No change | ❌ No entry |
| **Refunded** | ✅ Stock restored (if same-day) | ✅ Credit entry (balance decreases) |
| **Rejected** | ❌ No change | ❌ No entry |

**Refunded Ledger Entry:**
```
→ INSERT ledger: type='Return', debit=0, credit=return_value
→ balance_after = Previous Balance - return_value
```

> **Only Refunded returns affect the dealer's balance.**

### Changing Return Status (Admin Only)

**Backend:** `Main/update_return_status.php`

| Status Change | Stock Effect | Ledger Effect |
|---------------|-------------|---------------|
| Pending/Rejected → **Refunded** | +qty to stock (if restore_stock=1) | Credit (type `Return`) |
| **Refunded** → Pending/Rejected | −qty from stock (if restore_stock=1) | Debit (type `Return Reversal`) |
| Pending ↔ Rejected | No change | No change |

### Return Deletion (Admin Only)

**Backend:** `Main/delete_return.php`

- If the deleted return was **Refunded**: reverses stock restoration + adds `Return Reversal` debit entry
- If **Pending/Rejected**: simply deletes with no financial reversal needed

---

## 6. Stock Management

**Backend:** `Main/add_stock.php`, `Main/update_stock.php`, `Main/delete_stock.php`

### Adding Stock (Admin Only)

```
1. Check stock day is not closed
       ↓
2. Insert daily_stock record
   → quantity_availalble = quantity_recevied (all available initially)
       ↓
3. Upsert daily_price_table
   → Stores latest selling_price for this product
```

### Updating Stock (Admin Only)

When received quantity changes, available quantity is recalculated:
```
Sold Quantity     = Old Received - Old Available
New Available     = MAX(0, New Received - Sold Quantity)
```

This preserves already-sold quantities.

### Deleting Stock (Admin Only)

**Blocked if:**
- Stock day is closed (`is_closed = 1`)
- Stock has linked `sales_items` (products were sold from this stock)
- Stock has linked `shop_returns` (returns reference this stock)

### Stock Day Close/Open (Admin Only)

**Backend:** `Main/toggle_stock_day.php`

Closing a stock day sets `is_closed = 1` for ALL stock records on that date. This prevents:
- Adding new stock for that date
- Editing or deleting existing stock
- Placing orders against that stock

Reopening sets `is_closed = 0`, allowing modifications again.

---

## 7. Pricing Model & Margins

### Two-Price System

Each stock entry carries two prices:

| Price | Column | Meaning |
|-------|--------|---------|
| **Cost Price** | `unit_price` | What PBK pays the publisher per copy |
| **Selling Price** | `selling_price` | What sub-dealers pay PBK per copy |

### Margin Calculation

```
Margin Per Unit = Selling Price - Cost Price
```

**Example (from seed data):**
| Product | Cost Price | Selling Price | Margin |
|---------|-----------|--------------|--------|
| Daily News | Rs. 40.00 | Rs. 50.00 | Rs. 10.00 |
| Lankadeepa | Rs. 40.00 | Rs. 50.00 | Rs. 10.00 |

### Revenue vs Cost (Monthly Report)

```
Total Cost     = SUM(quantity_received × cost_price)
Total Revenue  = SUM(quantity_sold × selling_price)
Gross Margin   = Total Revenue - Total Cost
```

Where: `quantity_sold = quantity_received - quantity_available`

### Price Lookup

The `daily_price_table` keeps the **latest selling price** per product. It is automatically updated (upserted) every time new stock is added. The billing UI uses this for quick price lookups when creating orders.

---

## 8. Ledger System (Dealer Balance Tracking)

### How It Works

The ledger maintains a **running balance** per dealer using an append-only log. Each entry records the new balance after the transaction:

```
balance_after = previous_balance ± transaction_amount
```

The previous balance is determined by reading the most recent `balance_after` for that dealer (ordered by `ledger_id DESC`).

### Complete Transaction Map

| Event | Type | Debit | Credit | Balance Effect |
|-------|------|-------|--------|----------------|
| Sale placed | `Sale` | total_amount | 0 | **Increases** (dealer owes more) |
| Payment received | `Payment` | 0 | amount | **Decreases** (dealer paid) |
| Return refunded | `Return` | 0 | return_value | **Decreases** (refund applied) |
| Refund reversed | `Return Reversal` | return_value | 0 | **Increases** (refund taken back) |
| Payment deleted | `Payment Reversal` | amount | 0 | **Increases** (payment undone) |

### Convention

- **Positive balance** = Dealer owes PBK (receivable)
- **Negative balance** = PBK owes the dealer (overpayment/excess refunds)
- **Debit** = Dealer's debt increases
- **Credit** = Dealer's debt decreases

### Important Design Notes

1. **Append-only:** Ledger entries are never updated or deleted. Corrections are made via reversal entries.
2. **No cascade recalculation:** Each entry computes its `balance_after` from the previous entry at the time of creation. Historical entries are not recalculated.
3. **Per-dealer isolation:** Each dealer maintains an independent balance trail.

---

## 9. Invoice Numbering

### Format: `INV-YYYYMMDD-NNNN`

| Part | Source | Example |
|------|--------|---------|
| `INV-` | Fixed prefix | `INV-` |
| `YYYYMMDD` | Sale date (dashes removed) | `20260208` |
| `NNNN` | sales_id, zero-padded to 4 digits | `0019` |

**Full example:** `INV-20260208-0019`

**Note:** The 4-digit suffix is the global `sales_id` (sequential across all dates), not a per-day counter.

---

## 10. Dealer Reports & Balance Summary

### Balance Summary (`Main/get_dealer_balance.php`)

Returns four key financial metrics per dealer:

| Metric | Source | Meaning |
|--------|--------|---------|
| Outstanding Balance | `ledger.balance_after` (latest) | Current amount owed |
| Total Purchases | `SUM(shop_sales.total_amount)` | All-time purchase value |
| Total Payments | `SUM(payments.payment_ammount)` | All-time payments received |
| Total Returns | `SUM(shop_returns.return_value)` where Refunded | All-time refunded value |

**Cross-check formula:**
```
Outstanding Balance ≈ Total Purchases - Total Payments - Total Refunded Returns
```

### Full Dealer Report (`Main/get_dealer_report.php`)

Provides comprehensive data:
1. **Dealer Info** — name, owner, mobile, address
2. **Financial Summary** — purchases, payments, returns, balance
3. **Purchase History** — grouped by date with order count, qty, daily total
4. **Payment History** — each payment with method, reference, amount, date
5. **Return History** — each return with product, qty, value, refund status
6. **Full Ledger** — every ledger entry in reverse chronological order

---

## 11. Daily & Monthly Summary Reports

### Daily Summary (`Main/get_daily_summary.php`)

Provides a snapshot of a single day's operations:

| Section | Key Metrics |
|---------|-------------|
| **Stock** | Qty received, received value (qty × cost), available, sold, day closed status |
| **Sales** | Total revenue, qty sold, order count |
| **Payments** | Total collected, count, breakdown by Cash / Bank / Cheque |
| **Returns** | Total value, qty, count, refunded vs pending amounts |
| **Ledger** | Total debits, credits, entry count, net movement |
| **Dealer Breakdown** | Per-dealer: sales, payments, returns, net |
| **Stock Breakdown** | Per-product: received, sold, available, cost price, sell price |

### Monthly Summary (`Main/get_monthly_summary.php`)

Aggregates an entire month with additional insights:

| Section | Key Metrics |
|---------|-------------|
| Everything in daily | Aggregated across the month |
| **Stock Days** | Number of distinct days with stock activity |
| **Daily Trend** | Day-by-day totals for stock, sales, payments, returns |
| **Top Products** | Ranked by qty sold with cost, revenue, and margin |

### Key Formulas in Reports

```
Net Ledger Movement = Total Debits - Total Credits
  → Positive = dealers took on more debt than they paid
  → Negative = dealers paid more than they bought

Product Revenue = (Qty Received - Qty Available) × Selling Price
Product Cost    = Qty Received × Cost Price  
Product Margin  = Revenue - Cost
```

---

## 12. Access Control for Financial Operations

| Operation | Admin | Operator |
|-----------|-------|----------|
| Place orders / sales | ✅ | ✅ |
| Add payments | ✅ | ✅ |
| Add returns | ✅ | ✅ |
| View reports & summaries | ✅ | ✅ |
| Add/edit/delete stock | ✅ | ❌ |
| Close/reopen stock day | ✅ | ❌ |
| Change return refund status | ✅ | ❌ |
| Delete payments | ✅ | ❌ |
| Delete returns | ✅ | ❌ |
| User management | ✅ | ❌ |
| View daily/monthly summaries | ✅ | ❌ |

---

## 13. Data Integrity & Business Rules

### Stock Protection
- Stock cannot be deleted if it has linked sales or returns
- Stock day closure freezes all operations for that date
- Available quantity is automatically adjusted when stock is updated

### Ledger Integrity
- Entries are **never modified or deleted** — only appended
- Corrections use reversal entries (`Payment Reversal`, `Return Reversal`)
- Each entry computes `balance_after` from the previous entry at creation time

### Soft Deletes
- Publishers, products, and sub-dealers use `deleted_at` timestamps
- Soft-deleted records are hidden from active lists but preserved for historical reference
- Foreign key relationships to financial records remain intact

### Return Constraints
- Same-day returns can restore stock; cross-day returns cannot
- Only "Refunded" status triggers financial effects (ledger credit)
- Status changes between Pending ↔ Rejected have no financial impact

### Bill Archive
- HTML bill files are generated and stored in the `/bills/` directory
- Bill metadata is saved in `saved_bills` table for retrieval

---

## System Flow Diagram

```
                        ┌─────────────┐
                        │  PUBLISHERS │
                        └──────┬──────┘
                               │ (supply)
                               ▼
                        ┌─────────────┐     ┌──────────────────┐
                        │ DAILY STOCK │────►│ daily_price_table │
                        │ (inventory) │     │ (latest prices)   │
                        └──────┬──────┘     └──────────────────┘
                               │
              ┌────────────────┼────────────────┐
              │                │                │
              ▼                ▼                ▼
       ┌────────────┐  ┌────────────┐   ┌─────────────┐
       │ SHOP SALES │  │  RETURNS   │   │ STOCK CLOSE │
       │ (orders)   │  │ (refunds)  │   │ (lock day)  │
       └─────┬──────┘  └─────┬──────┘   └─────────────┘
             │               │
             │    ┌──────────┤
             │    │          │
             ▼    ▼          ▼
       ┌──────────────┐  ┌─────────────┐
       │   LEDGER     │  │  PAYMENTS   │
       │ (balance     │◄─┤ (cash/bank/ │
       │  tracking)   │  │  cheque)    │
       └──────────────┘  └─────────────┘
             │
             ▼
       ┌──────────────┐
       │   DEALER     │
       │   BALANCE    │
       │ (receivable) │
       └──────────────┘
```

---

*This document covers all accounting operations in the PBK POS system as of February 2026.*

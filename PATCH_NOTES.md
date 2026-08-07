# KAR Labs POS v1.15.8 — Dashboard Real Sales Data Consistency Hotfix

## Purpose
Fix dashboard ranking and sales figures so the values shown are derived from the same actual order rows used by Orders List and receipt flows.

## Root issue addressed
The previous dashboard ranking implementation used SQL aggregate aliases (`withSum` / `SUM(total)`) for customer and cashier sales. This created a separate monetary aggregation path from the normal Order model flow and could produce values that did not match the real order totals visible in the POS/order history.

## Changes
- Best Customers now groups actual paid `Order` models for the selected date and sums the hydrated `order.total` values.
- Best Cashiers now groups actual paid orders by `author_id`, so the ranking reflects whoever really created the POS orders (including Administrator during testing), rather than requiring membership in only the Store Cashier role.
- Sales Today / selected-day Sales is recalculated from actual paid order totals (`day_paid_orders`), while accounting income/expense fields remain untouched.
- Incomplete Orders is recalculated from actual unpaid order totals.
- Paid/unpaid order counts, discounts and taxes use the same selected-day order collection.
- Weekly Sales now uses actual paid orders for each day while retaining existing accounting income/expense information from DashboardDay.
- Best Customers and Best Cashiers show the number of orders behind each sales total.
- Sales card replaces the potentially confusing lifetime `Total` footer with `Avg Order` for the selected day.

## Data rule
Dashboard sales now follows:

`Selected date -> nexopos_orders -> payment_status = paid -> Order model monetary values -> dashboard widgets`

This keeps Sales, Best Customers, Best Cashiers and Weekly Sales aligned with the transactions visible in Orders List.

## Files changed
- `app/Http/Controllers/DashboardController.php`
- `resources/ts/widgets/ns-best-customers.vue`
- `resources/ts/widgets/ns-best-cashiers.vue`
- `resources/ts/widgets/ns-sale-card-widget.vue`

## Added
- `tests/Unit/DashboardRealSalesConsistencyContractTest.php`

## Database / dependencies
- No migration.
- No new package.

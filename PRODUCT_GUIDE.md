# FiveNeurals E-Commerce Platform — Product & Operations Guide

Welcome to the **FiveNeurals E-Commerce Platform**. This guide outlines every capability available to **Super Admins (Platform Owner / FiveNeurals)**, **Client Admins & Staff (Store Operators)**, and **Storefront Customers**.

---

## 1. Roles & Access Architecture

Access across the platform is **100% permission-based** (powered by Spatie Roles & Permissions):

| Role Tier | Who Uses It | Visibility & Scope |
| :--- | :--- | :--- |
| **Super Admin** (`superadmin`) | FiveNeurals Platform Owner | Unrestricted access to all modules, Platform Control (`/superadmin`), all staff accounts, all roles, and all system/activity logs. Completely invisible to client admins in Staff, Roles, Activity Logs, and Notification lists. |
| **Client Admin** (`admin`) | Store Owner / Primary Manager | Full access to enabled store modules, branding/theme settings, staff invitations, role management, finance reports, order fulfillment, and exports. Cannot see or modify Super Admin accounts, logs, or platform quotas. |
| **Custom Staff Roles** (e.g., `Manager`, `Finance`, `Warehouse`) | Store Team Members | Access strictly limited to the modules and actions granted under **Roles & Permissions** (e.g., View-only Finance, Order Processing only, Product Catalog only). |
| **Customer** (`user`) | Online Shoppers | Storefront shopping, multi-currency browsing, checkout, order tracking, profile/address management, and product reviews. |

---

## 2. Super Admin Capabilities (FiveNeurals Platform Control)

> **Default Login:** `superadmin@fiveneurals.com` (change password after first sign-in under My Profile)  
> **Console URL:** `/superadmin` (**Sidebar -> PLATFORM CONTROL -> Plan & System Control**)

### A. Price Plan, Cycle Dates & Usage Quotas (`/superadmin?tab=plan`)
- **Live Usage Dashboard**: Real-time progress bars for:
  - **Users Registered (This Cycle)** vs. monthly cap
  - **Total Users** vs. total cap (excludes Super Admin accounts)
  - **Products Added (This Cycle)** vs. monthly cap
  - **Total Products** vs. total cap
- **Billing Cycle Dates**: Configure custom **Month / Cycle Start Date** and **Cycle End Date** that govern all monthly quota calculations and billing periods.
- **Quota Enforcement**:
  - Set **Max Users per Cycle**, **Max Total Users**, **Max Products per Cycle**, and **Max Total Products** (leave blank for unlimited).
  - Automatically blocks client product additions, staff invitations, and new customer signups once a limit is reached, with a clear upgrade message.
  - Super Admin accounts are exempt from quota locks so platform management is never interrupted.
- **System Suspension**: Toggle **Suspend Client System** with a custom suspension notice (returns a clean `503 Subscription Suspended` screen to client admins and storefront visitors while Super Admin keeps full access to `/superadmin` and `/login`).

### B. System Feature Enable / Disable Toggles (`/superadmin?tab=features`)
Turn any module **On** or **Off** for the client deployment in real time:
- **Commerce**: Order Management, Product Management, Category Management, Collections, Variations & Options, Customer Management
- **Analytics & Growth**: Finance (Spend & Income), Notifications & Broadcasts, Search Terms Tracking
- **System**: Store Configurations & Currencies, Staff / User Management, Roles & Permissions, Activity Logs, CSV Exports
- **AI & Integrations**: **AI / LLM MCP Server (Read-Only)** (disabled by default until Super Admin turns it on) + **MCP Plan Ceiling Scopes** (`Orders`, `Finance & Profit`, `Product Stock & Catalog`) controlling which data domains the client is permitted to expose to external LLMs.
- **Behavior**: Disabled features disappear from client navigation and return a clean `403 Feature Unavailable` screen if visited directly. Super Admin retains full access and sees an `Off` badge next to disabled items in the sidebar.

### C. Client Billing & Payment Tracking (`/superadmin?tab=payments`)
- Update client **Payment Status** (`Paid`, `Pending`, `Overdue`, `Suspended`), **Next Due Date**, reference, and internal billing notes.
- **Record Client Payments**: Log amount, payment date, cycle start/end dates, payment method, receipt reference, and notes — with a one-click checkbox to automatically mark the subscription `Paid`, reactivate access, and advance the active cycle dates.
- View paginated **Client Payment History** and download **Export Payments CSV**.

### D. Complete Platform Oversight
- View and manage **all staff accounts** (including `admin` and `superadmin`), **all roles & permissions** (including editing the `admin` role), **all activity logs**, and **all notification delivery logs**.

---

## 3. Client Admin & Staff Capabilities

### A. Dashboard (`/dashboard`)
- **KPI Summary Cards** with dot-matrix mini sparkbars: **Sales**, **Net Profit** (Revenue − Purchase Spend), **Orders**, **Average Order Value**, and **New Customers**.
- **Revenue Forecast (Dot-Matrix Chart)**: Interactive dot-matrix chart with **30 days** (default), **6 months**, and **12 months** filters, target achievement badge, Spend & Profit summary pill, and hover tooltips.
- **Live Global Search** (Dashboard navbar only): Instant permission-scoped search across Orders, Products, Categories, and Customers.
- **Action Panels**: *Needs Attention* (orders to ship, cash to collect, out/low stock), *Recent Orders*, *Orders by Status*, *Top Products*, and *Sales by Category*.

### B. Orders, Direct Payment Verification & Invoices (`/orders`)
- Tabbed order views (*All*, *To ship*, *Shipped*, *Delivered*, *Cancelled*, *Unfinished payments*), search, sort, pagination, and **Export CSV**.
- **Order Detail & Fulfillment (`/orders/show/{id}`)**:
  - One-click workflow transitions (*Mark as shipped*, *Mark as delivered*, *Cancel order* with automatic stock restoration & optional customer email).
  - **Direct Bank Transfer Verification**: For orders placed via **Direct Payment**, view the customer's submitted **Bank Name**, **Transfer Date**, **Amount Transferred**, **Reference Number**, and **Payment Slip** (clickable image thumbnail or PDF link). Add **Admin Remarks** and click **Confirm Payment** to mark the order as Paid and record who confirmed it.
  - **Print Invoice**: Clean print layout displaying the configured **Store Logo & Name**, store contact details, **numbered line items** (`1`, `2`, `3` — no product photos), totals, payment & shipping details, and a branded footer.

### C. Product Catalog & Purchase Cost Tracking (`/products`, `/categories`, `/collections`, `/variations`)
- **Products**: Add/edit products with **Selling Price**, **Sale Price + Deal End Timer**, **Purchase Value (Cost)** with a live **Estimated Profit & Margin %** preview, Stock management, Multi-image gallery, Related products, and Variant combinations (per-variant price, purchase cost, and stock).
- **Categories**: Manage catalog categories, visibility toggles, icons, and slugs.
- **Collections**: Hand-picked homepage product shelves with up/down ordering, pagination, and visibility toggles.
- **Variations**: Define option groups (Size, Weight, Grade, etc.) mapped to categories with safe delete guards.
- Every table includes search, filters, pagination, and **Export CSV**.

### D. Finance — Spend & Income (`/finance`)
- Period filters (**30 days**, **6 months**, **12 months**, **All time**).
- Headline KPIs: **Total Income**, **Total Spend (COGS)**, **Net Profit (+ Margin %)**, and **Inventory Spend Value** (`Current Stock × Purchase Value`).
- Product-wise table showing Purchase Cost, Selling Price, Units Sold, Total Spend, Total Income, Net Profit & Margin %, and Inventory Value — filterable by category/search, sortable, paginated, and exportable via **Export CSV**.

### E. Customers (`/customers`)
- Customer directory with total spent (base currency), order count, status filters (*Active*, *Blocked*, *Unverified*), sorting, **Export CSV**, and detailed Customer Profile pages with paginated order history, block/unblock, and manual signup approval.

### F. Notifications & Campaigns (`/notifications`)
- **Inbox**: Personal admin notifications with search, unread filter, mark-as-read, and CSV export.
- **Compose & Send**: Broadcast custom promotions or announcements **by Role**, **by Specific Users**, or **to All Active Users** via **Email**, **In-App Push**, or **Both**, with live preview and optional CTA button.
- **Delivery & Queue Logs**: Track every email/push attempt (`Sent`, `Queued`, `Failed`), filter by channel/status/category, retry individual failed items, bulk retry all failed, process queued items, and export logs to CSV.

### G. Store Configurations & Branding (`/configurations`, `/settings`)
- **Store Configurations (`/configurations`)**:
  - **Store Contact & Social Links**
  - **Payments**: Toggle *Cash on Delivery*, *Direct Bank Transfer*, *PayHere*, and *Stripe*, customize display names, and configure **Direct Bank Transfer Instructions** (bank name, account number, branch) shown at checkout.
  - **Delivery Zones & Fees**: Country-based delivery zones, flat fees, and free-shipping thresholds.
  - **Currencies (`/configurations/currencies`)**: Base currency & multi-currency exchange rates.
  - **Order Minimum**, **Homepage Hero & Banner Slides**, and **WhatsApp Chat Button**.
- **System Branding & Theme (`/settings`)**:
  - **General Settings**: Site Name, main **Logo**, and **White Logo** (automatically applied across Admin Panel, Website Header/Footer, Login/Register pages, Invoices, and all Email templates).
  - **Theme Settings**: Customize Admin Sidebar background/text/brand/accent colors, Storefront primary & accent colors, and Email header/accent colors (with one-click Reset to Defaults).
  - **Authentication & Google Sign-In**: Toggle registration, forgot password, admin approval for new customers, reCAPTCHA, and Google OAuth.

### H. Team, Roles, Search Terms & Audit Logs
- **Staff Management (`/users`)**: Invite staff via 7-day email setup link, manage active/invited/suspended/removed tabs, edit roles, suspend/reactivate, restore, and export CSV.
- **Roles & Permissions (`/roles`)**: Create custom roles and toggle granular module/action permissions via a clean visual matrix.
- **Search Terms (`/search-trackings`)**: Monitor what shoppers search for and export trends to CSV.
- **Activity Logs (`/activity-log`)**: Filterable audit trail by user, action, model, and date range with pagination and CSV export (Super Admin activity is strictly hidden from client roles).

### I. AI / LLM Read-Only MCP Server (`/mcp-settings` & `POST /api/mcp`)
Connect external AI assistants and LLMs (Claude Desktop, Cursor, Windsurf, Antigravity, or custom AI workflows) directly to live store analytics using the standard **Model Context Protocol (MCP — JSON-RPC 2.0 Streamable HTTP)**.

#### Two-Tier Governance (Super Admin + Client Admin)
1. **Super Admin Enable & Plan Ceiling** (`/superadmin?tab=features`):
   - Master switch **AI / LLM MCP Server (Read-Only)** enables or disables the entire MCP server for the client.
   - **MCP Plan Ceiling Scopes** decide which read-only domains (`orders`, `finance`, `inventory`) the client's plan is allowed to expose.
2. **Client Admin Store Toggle & Token Issuance** (`/mcp-settings`, gated by `mcp_management` permission):
   - Client Admin chooses which of the plan-allowed scopes to turn ON or OFF for their own LLMs.
   - Effective access is always the strict intersection: **`Super Admin Allowed` ∩ `Client Admin Enabled` ∩ `Token Scopes`**.

#### Standard Security Architecture
- **Strictly Read-Only**: Zero mutation/write/delete tools exist; all tools carry MCP `readOnlyHint: true` annotations and execute sanitized `SELECT` queries (no passwords, card numbers, or gateway secrets are ever returned).
- **SHA-256 Hashed Bearer Tokens**: Tokens (`fn_mcp_...`) are generated with cryptographically secure randomness, displayed **once** at creation, and stored exclusively as SHA-256 hashes verified with constant-time `hash_equals()`.
- **Scoped, Expirable & Revocable**: Every token is bound to specific scopes, supports optional expiration dates, and can be revoked in one click.
- **Per-Token Rate Limiting**: Configurable requests/minute cap (default `60/min`, HTTP `429` with `Retry-After`).
- **Full Audit Logging**: Every MCP handshake and tool call is recorded in the paginated, CSV-exportable **MCP Access Audit Log** (`timestamp`, `token`, `method/tool`, `scope`, `status`, `latency`, `IP`).
- **Instant Kill-Switch**: Disabling MCP or suspending the client subscription immediately blocks all active tokens.

#### Available Read-Only MCP Tools

| Scope | Tool Name | What LLMs Can Read |
| :--- | :--- | :--- |
| `orders` | `list_orders` | Placed orders filtered by status, payment status, payment method, recent days, and limit (1–50). |
| `orders` | `get_order_details` | Full line items, totals, status timeline, and direct bank transfer verification summary for one order ID. |
| `orders` | `get_order_summary` | Status breakdown counts, gross sales, pending direct payments awaiting confirmation, and COD to collect. |
| `finance` | `get_finance_summary` | Total Income, Total Spend (COGS), Net Profit, Profit Margin %, Orders Count, Units Sold, and Inventory Spend Value. |
| `finance` | `get_product_finance_breakdown` | Product-wise spend, income, net profit, margin %, and inventory valuation sorted by top metrics. |
| `inventory` | `list_products_stock` | Product catalog, selling/sale/purchase prices, live stock levels, active status, and variant stock breakdown. |
| `inventory` | `get_stock_alerts` | Out-of-stock and low-stock active products list for restock planning. |

#### Example MCP Client Configuration (Claude Desktop / Cursor / Antigravity)
```json
{
  "mcpServers": {
    "store-analytics": {
      "url": "https://your-domain.com/api/mcp",
      "headers": {
        "Authorization": "Bearer fn_mcp_YOUR_TOKEN_HERE"
      }
    }
  }
}
```

#### Quick `curl` Verification
```bash
curl -X POST https://your-domain.com/api/mcp \
  -H "Authorization: Bearer fn_mcp_YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'
```

---

## 4. Storefront Customer Capabilities

- **Browsing & Discovery**: Category navigation, live search suggestions, product detail pages with variants, deals countdown, and customer reviews.
- **Multi-Currency Shopping**: Switch currencies seamlessly; totals convert automatically.
- **Flexible Checkout (`/cart/checkout`)**:
  - **Card Payment** (Stripe / PayHere)
  - **Cash on Delivery** (domestic Sri Lankan addresses)
  - **Direct Bank Transfer**: View the store's bank details directly at checkout and submit **Bank Name**, **Payment Date**, **Amount Paid**, **Reference Number**, and **Payment Slip** (JPG, PNG, WebP, or PDF up to 5 MB).
- **Branded Emails & Account Portal**: Automated Geist-styled emails (Order Confirmation, Shipped, Delivered, Cancelled, Promotions, Account Verification) carrying the store's configured logo & colors, plus `/my-orders` and `/my-profile` for tracking orders and managing saved addresses.

---

*Powered by [FiveNeurals](https://www.fiveneurals.com/)*

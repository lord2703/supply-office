# Technical Documentation

Supply Office – CCIS Procurement and Inventory System, University of Antique – TLMC.

The diagrams are written in [Mermaid](https://mermaid.js.org/); GitHub and VS Code (with a Mermaid
extension) display them as pictures.

---

## 1. Architecture

| Layer | Technology |
|---|---|
| Server | PHP 8.3, Laravel 13 (MVC) |
| Database | MySQL 8 |
| Pages | Blade templates, plain CSS, vanilla JavaScript |
| Libraries in the browser | Font Awesome 6.5 (icons), Chart.js 4.5 (dashboard charts), idiomorph 0.7.4 (page updates without reload; `public/js/vendor/idiomorph.js`) |

It is a single web application (monolith): the server renders every page; JavaScript adds the
background form submission, live polling of counts and notifications, chat and dialogs.

```text
Browser ──HTTPS──> Laravel (routes → middleware → controllers → models) ──> MySQL
                         │                                        └──> storage/app/private (PDFs)
                         └── Blade views (HTML) ──> Browser
```

**Request path:** `routes/web.php` → middleware (`auth`, `role:admin|ccis`, `throttle:*`,
`SecurityHeaders`, `LogActivity`) → controller → model → view.

| Folder | Contents |
|---|---|
| `app/Http/Controllers/Admin` | Supply Office pages and actions |
| `app/Http/Controllers/Ccis` | CCIS pages and actions |
| `app/Http/Middleware` | Role check, security headers, activity logging |
| `app/Models` | Database models and business rules (e.g. `ItemRequest::procurementProgress()`) |
| `app/Support/CsvExport.php` | CSV downloads |
| `app/Console/Commands/BackupRun.php` | `php artisan backup:run` |
| `resources/views` | Pages (`admin/`, `ccis/`, `partials/`, `errors/`) |
| `public/css`, `public/js` | Styles and scripts |
| `database/migrations` | Table definitions |
| `tests/Feature` | Automated tests |

## 2. Stakeholders and roles

| Stakeholder | Role in the system |
|---|---|
| Supply Office staff | **Admin** account |
| CCIS department (secretary / staff) | **CCIS** account |
| University administration / auditors | Read the printed forms and the activity log through the Supply Office |

| Role | Can |
|---|---|
| Admin | Approve/disapprove Purchase Requests and Activity Designs; approve/reject POs, set costs, mark processing/delivered, cancel; redeliver rejected deliveries; issue/deny requisitions; manage inventory and stock-outs; reports; users and settings; activity log |
| CCIS | Submit Purchase Requests and Activity Designs (with PDF); chat with the Supply Office; raise and edit POs; inspect deliveries (accept/reject); request issues (RIS); confirm receipt; view My Inventory and reports |

## 3. Requirements

### Functional

1. Users sign in with a username and password; each role sees only its own portal.
2. CCIS submits Purchase Requests (one or more items, catalogue or new items), optionally under an
   Activity Design; Activity Design items are limited to Food, Tokens, Tarpaulins and
   Venue/Accommodation.
3. The Supply Office approves (with an estimated unit cost) or disapproves a Purchase Request.
4. CCIS raises a Purchase Order from an approved Purchase Request; the Supply Office approves it
   (actual unit cost) or rejects it, marks it processing, then delivered.
5. Delivery creates an IAR; CCIS inspects it and accepts (full or partial) or rejects it with a
   reason; a rejected delivery is redelivered by the Supply Office and inspected again.
6. Accepted items go into Supply Office stock; CCIS requests their issue (RIS); the Supply Office
   issues or denies it; CCIS confirms receipt, which adds the items to My Inventory and completes
   the request.
7. CCIS can also request (RIS) items the Supply Office already has in stock.
8. The Supply Office manages the inventory catalogue, records manual stock-outs and prints/exports
   inventory, transaction and Issue Utilization (IUR) reports.
9. Both sides get in-system notifications for every step, and can chat per Purchase Request.
10. Every action is recorded in an activity log that the Supply Office can filter and export.
11. PO, IAR and RIS can be printed.

### Non-functional

| Area | Requirement |
|---|---|
| Security | Role-based access, record ownership checks, CSRF, XSS escaping, rate limits, sign-in lockout, security headers, hashed passwords, encrypted sessions, private uploads, audit log |
| Reliability | Stock changes run in database transactions with row locks; status changes apply only once (double clicks or stale pages can't repeat them); daily backups |
| Usability | Works on desktop and phone; actions run without reloading the page; confirmation dialogs; clear success/error messages |
| Accessibility | Keyboard focus ring, Esc closes dialogs, labelled controls, readable contrast for text |
| Performance | Paginated lists; related records loaded together (no N+1 queries) |
| Maintainability | Automated tests (`php artisan test`), documented setup and deployment |

## 4. Scope

**In scope:** the Supply Office and the CCIS department; Purchase Requests, Activity Designs, POs,
IAR, RIS, Supply Office inventory and stock-outs, CCIS's own inventory, notifications, chat, reports,
printing, users, settings and the activity log.

**Out of scope:** other departments, supplier management, payments and accounting, e-mail/SMS
notifications, a public API or mobile app, offline use.

## 5. Use cases

| # | Actor | Use case |
|---|---|---|
| UC1 | Both | Sign in / sign out |
| UC2 | CCIS | Submit Purchase Request |
| UC3 | CCIS | Propose Activity Design (with PDF) |
| UC4 | Admin | Approve / disapprove Purchase Request |
| UC5 | Admin | Approve / reject Activity Design |
| UC6 | Both | Chat about a Purchase Request |
| UC7 | CCIS | Raise / edit Purchase Order |
| UC8 | Admin | Approve / reject PO, update cost, mark processing, deliver, cancel |
| UC9 | CCIS | Inspect delivery (accept / reject) |
| UC10 | Admin | Redeliver a rejected delivery |
| UC11 | CCIS | Request issue (RIS) |
| UC12 | Admin | Issue / deny RIS |
| UC13 | CCIS | Confirm receipt |
| UC14 | Admin | Manage inventory, record stock-outs |
| UC15 | Admin | Reports, printing, CSV export |
| UC16 | Admin | Manage users and settings |
| UC17 | Admin | View / export activity log |
| UC18 | Both | View notifications, profile, change password |

```mermaid
flowchart LR
    CCIS([CCIS])
    Admin([Admin / Supply Office])
    CCIS --- UC2[Submit Purchase Request]
    CCIS --- UC3[Propose Activity Design]
    CCIS --- UC7[Raise PO]
    CCIS --- UC9[Inspect delivery]
    CCIS --- UC11[Request issue - RIS]
    CCIS --- UC13[Confirm receipt]
    UC6[Chat] --- Admin
    CCIS --- UC6
    UC4[Approve / disapprove PR] --- Admin
    UC5[Review Activity Design] --- Admin
    UC8[Approve, process, deliver PO] --- Admin
    UC10[Redeliver] --- Admin
    UC12[Issue / deny RIS] --- Admin
    UC14[Inventory and stock-outs] --- Admin
    UC15[Reports and printing] --- Admin
    UC16[Users and settings] --- Admin
    UC17[Activity log] --- Admin
```

## 6. Database (ERD)

Main tables only. Every table also has `created_at`/`updated_at`.

```mermaid
erDiagram
    users ||--o{ item_requests : "requests"
    users ||--o{ activities : "creates"
    users ||--o{ purchase_orders : "creates"
    users ||--o{ ris : "requests"
    users ||--o{ notifications : "receives"
    users ||--o{ request_messages : "sends"
    users ||--o{ activity_logs : "performs"
    users ||--o{ login_attempts : "signs in"
    departments ||--o{ item_requests : ""
    departments ||--o{ activities : ""
    departments ||--o{ ris : ""
    departments ||--o{ transactions : ""
    departments ||--o{ department_inventories : "holds"
    activities ||--o{ item_requests : "groups"
    inventory_items ||--o{ item_requests : "requested"
    inventory_items ||--o{ ris : "issued"
    inventory_items ||--o{ transactions : "stock-out"
    inventory_items ||--o{ department_inventories : ""
    item_requests ||--o{ request_messages : "chat"
    item_requests ||--o{ purchase_orders : "ordered by"
    purchase_orders ||--o| iars : "delivered as"
    iars ||--o{ ris : "issued by"
    item_requests ||--o{ ris : ""

    users {
        bigint id PK
        string name "username"
        string email
        string password "hashed"
        enum role "admin | ccis"
        enum status "active | inactive"
    }
    inventory_items {
        bigint id PK
        string name
        string category
        string unit
        int quantity
        int reorder_level
        decimal unit_price
    }
    item_requests {
        bigint id PK "PR number"
        bigint requester_id FK
        bigint inventory_item_id FK
        bigint activity_id FK
        string item_description
        int quantity_requested
        decimal unit_cost
        enum status
        bool po_generated
        timestamp confirmed_received_at
    }
    activities {
        bigint id PK
        bigint department_id FK
        bigint created_by FK
        string name
        date activity_date
        string attachment_path "private PDF"
        enum status
    }
    purchase_orders {
        bigint id PK "PO number"
        bigint item_request_id FK
        int quantity
        decimal unit_cost
        decimal total_cost
        enum status
        timestamp delivered_at
    }
    iars {
        bigint id PK "IAR number"
        bigint purchase_order_id FK
        int quantity_delivered
        int quantity_accepted
        enum status
        text rejection_reason
        int redelivery_count
    }
    ris {
        bigint id PK "RIS number"
        bigint inventory_item_id FK
        bigint item_request_id FK
        bigint iar_id FK
        int quantity_requested
        int quantity_issued
        enum status
        timestamp received_at
    }
    transactions {
        bigint id PK
        bigint inventory_item_id FK
        int quantity
        string recipient
        string remarks
    }
    department_inventories {
        bigint id PK
        bigint department_id FK
        bigint inventory_item_id FK
        int quantity
    }
    departments {
        bigint id PK
        string name
    }
    request_messages {
        bigint id PK
        bigint item_request_id FK
        bigint sender_id FK
        text message
        bool is_read
    }
    notifications {
        bigint id PK
        bigint user_id FK
        string title
        text message
        string link
        bool is_read
    }
    activity_logs {
        bigint id PK
        bigint user_id FK
        string action
        string status
        string subject
        text description
        string ip_address
    }
    login_attempts {
        bigint id PK
        string username
        bigint user_id FK
        string ip_address
        bool successful
        bool locked_out
    }
```

Other tables: `settings` (key/value system settings) and Laravel's own `sessions`, `cache`, `jobs`,
`migrations` and `password_reset_tokens`.

In phpMyAdmin, **Designer → Open page** has two saved layouts: "Supply Office (app tables)", with the
procurement chain across the top (activities → item_requests → purchase_orders → iars → ris) and the
accounts, messages, inventory and audit tables grouped below, and "Laravel system tables".

**Document numbers** are formatted from the id: `PR-0027`, `PO-0020`, `IAR-0010`, `RIS-0012`,
`TXN-018`.

## 7. Data flow

### Level 0 (context)

```mermaid
flowchart LR
    CCIS([CCIS user]) -- "PR, Activity Design + PDF, PO, inspection result, RIS, receipt, messages" --> SYS[[Supply Office System]]
    SYS -- "status, notifications, forms, My Inventory" --> CCIS
    ADMIN([Supply Office]) -- "approvals, costs, delivery, redelivery, issue, inventory, users, settings" --> SYS
    SYS -- "requests to review, reports, printouts, activity log" --> ADMIN
```

### Level 1

```mermaid
flowchart TB
    CCIS([CCIS]) --> P1[1. Purchase Requests]
    P1 <--> D1[(item_requests, request_messages)]
    ADMIN([Supply Office]) --> P1
    P1 --> P2[2. Purchase Orders]
    P2 <--> D2[(purchase_orders)]
    ADMIN --> P2
    P2 --> P3[3. Inspection - IAR]
    CCIS --> P3
    P3 <--> D3[(iars)]
    P3 -- accepted qty --> D4[(inventory_items)]
    CCIS --> P4[4. Requisition - RIS]
    ADMIN --> P4
    P4 <--> D5[(ris, transactions)]
    P4 -- issued qty --> D4
    P4 -- confirmed receipt --> D6[(department_inventories)]
    ADMIN --> P5[5. Inventory and reports]
    P5 <--> D4
    P1 & P2 & P3 & P4 --> P6[6. Notifications and activity log]
    P6 <--> D7[(notifications, activity_logs)]
```

## 8. Flowcharts

### Purchase Request to receipt

```mermaid
flowchart TD
    A([CCIS submits Purchase Request]) --> B{Supply Office reviews}
    B -- Disapprove --> X([Request closed])
    B -- Approve + estimated cost --> C[CCIS raises Purchase Order]
    C --> D{Supply Office reviews PO}
    D -- Reject --> C
    D -- Approve + actual cost --> E[Processing with supplier]
    E --> F[Supply Office marks delivered<br/>IAR created]
    F --> G{CCIS inspects}
    G -- Reject with reason --> H[Supply Office redelivers] --> G
    G -- Accept --> I[Accepted qty added to Supply Office stock]
    I --> J[CCIS requests issue - RIS]
    J --> K{Supply Office}
    K -- Deny --> J
    K -- Issue --> L[Stock deducted, stock-out recorded]
    L --> M[CCIS confirms receipt]
    M --> N([Items in My Inventory, PR completed])
```

### Sign-in

```mermaid
flowchart TD
    A([Username + password]) --> B{Too many attempts from this IP / username?}
    B -- Yes --> L([Wait message])
    B -- No --> C{Correct?}
    C -- No --> D[Count the failure; lock out after 5, longer each time] --> L2([Error message])
    C -- Yes --> E{Account active?}
    E -- No --> F([Deactivated message])
    E -- Yes --> G[Sign in, log it, open the role's dashboard]
```

## 9. Key logic

- **Where a request is** — `ItemRequest::procurementProgress()` returns the stage (PR review, raise
  PO, PO review, delivery, inspection, redelivery, request RIS, RIS review, confirm receipt,
  received) and whose turn it is. Both portals show the same progress tracker
  (`resources/views/partials/pr-progress.blade.php`).
- **Doing things once** — status changes go through `Controller::transition()`, a single conditional
  UPDATE; stock changes lock the rows (`lockForUpdate`) inside a transaction and re-check the status.
- **Deletion guards** — inventory items and users with history can't be deleted (the database would
  cascade the delete); they are set to 0 stock / inactive instead.
- **Activity log** — `LogActivity` middleware records every POST/PUT/DELETE that ends with a success
  or refusal message, plus sign-in and sign-out.
- **Rate limits** (`AppServiceProvider`) — sign-in 10/min per IP and per username; signed-in
  page loads 300/min and actions 60/min per user; chat 20/min; uploads 10/min.
- **Settings** — `Setting::values()` (system name, institution, low-stock threshold, rows per page).
- **Stock ledger** — every change to an item's quantity writes a row to `transactions` through
  `Transaction::record()`: `stock_in` or `stock_out`, with a `source` (`initial` beginning balance,
  `iar` delivery accepted, `ris` RIS issued, `adjustment` edited quantity with a reason, `manual`
  stock-out, `legacy` old flow) and a `reference` (IAR or RIS number). The stock card
  (`InventoryController::stockCard`) works back from today's quantity to show the running balance.
  "Total Issued", the dashboard chart and the IUR count only issued stock (`Transaction::issued()`).
- **Live updates** — `livePoll()` in `public/js/confirm-dialog.js` runs every live check: the
  notification bell every 5 s and an open chat every 3 s. Pages marked `data-live-refresh`
  (dashboards, Procurement, Inventory, My Inventory, Transactions, Notifications, Activity Log)
  reload their content in the background every 10 s, and at once when the bell finds something new;
  `live-forms.js` fetches the page with an `X-Live-Refresh` header and updates only what changed
  (idiomorph), keeping scroll position, search boxes and filters. A refresh waits while a window is
  open, a form has unsent input or is being sent, a field is focused, or a message banner shows.
  Checks run only in the tab being viewed and pause after 15 minutes without mouse or keyboard use,
  so the session can still time out. `appUrl()` builds every script address from the app's
  location, so the system also works in a subfolder.

## 10. Tests

`php artisan test` runs the feature tests in `tests/Feature` on an in-memory SQLite database:
the full procurement chain, permissions, safeguards (double submits, deletion guards), security
(headers, rate limits, private files, CSV, passwords) and the activity log, notifications, error
pages and privacy notice. `SecurityAuditTest` covers the security-audit items: every route except
the public ones needs a login, breached passwords are refused, a password change signs out other
sessions, users can't change their own role, PHP code renamed to `.pdf` is refused, the HTTPS
redirect, `sessions:revoke`, and seeding without default passwords in production. The
breached-password service is faked in tests, so they never use the internet.

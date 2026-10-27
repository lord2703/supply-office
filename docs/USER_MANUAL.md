# User Manual

Supply Office – CCIS Procurement and Inventory System.

- [Part A — CCIS users](#part-a--ccis-users)
- [Part B — Supply Office (Admin guide)](#part-b--supply-office-admin-guide)
- [Common questions](#common-questions)

---

## Getting started

1. Open the system's address in Chrome, Edge or Firefox.
2. Enter your **username** and **password**, then **Sign In**.
3. After five wrong passwords the sign-in pauses for a short time (longer each time). Wait for the
   countdown, then try again.
4. To sign out, use **Log Out** in the sidebar or the menu under your name (top right).

**Change your password** on **Profile → Change Password**: at least 8 characters, with letters and
numbers.

**Notifications:** the bell (top right) shows the latest notifications and a red count of unread
ones. Click one to open it, **Mark all read** to clear the count, or **View all notifications** for
the full list.

Actions such as Approve, Issue or Confirm Receipt run without reloading the page. A small message
appears at the bottom right when they finish. Most ask you to confirm first.

---

## Part A — CCIS users

The **Procurement** page has four tabs: **Purchase Request**, **Purchase Order**,
**Inspection (IAR)** and **Requisition (RIS)**. Each Purchase Request shows a progress bar
(PR → PO → Delivered → IAR → RIS → Received) and says whose turn it is; when it's yours, the
button for the next step is right there.

### 1. Submit a Purchase Request

1. **Procurement → Purchase Request → New Purchase Request**.
2. Search for an item and click it to add it. If the item isn't in the list, type its name and
   choose **Add "…" as a new item**, then enter its unit (and category).
3. Enter the quantity for each item, the purpose, and (optionally) the date needed and remarks.
4. To file the request under an Activity Design, choose it from the list. Only Food, Tokens,
   Tarpaulins and Venue/Accommodation items are allowed then.
5. **Submit Purchase Request**. The Supply Office is notified.

Use **Chat** on a request to message the Supply Office about it.

### 2. Propose an Activity Design

1. **New Activity Design**, enter the name and date, and attach the PDF if you have it
   (PDF only, up to 10 MB).
2. **Submit Activity Design**. You can attach or replace the PDF later with **Attach PDF**.
3. The Supply Office approves or rejects it (with a reason).

### 3. Raise the Purchase Order

When the Supply Office approves your request, click **Raise PO** on it (or
**Purchase Order → New Purchase Order** and choose the request). The item and quantity come from the
request; add delivery terms or remarks and **Submit for Review**. While the PO is still pending you
can **Edit** it.

The PO's progress shows on the Purchase Order tab: Submitted → Approved → Processing → Delivered →
Inspected. If the Supply Office rejects it, the reason is shown and you can raise a new PO.

### 4. Inspect the delivery (IAR)

When the Supply Office marks the PO delivered, the **Inspection (IAR)** tab shows it under
**Delivered to You — Please Inspect**.

- **Accept:** check the items, enter the quantity you accept (lower it if items are missing — that
  records a partial delivery) and any remarks.
- **Reject:** for wrong or damaged items, optionally write what's wrong. The Supply Office is told
  to redeliver; the IAR comes back to you to inspect again.

### 5. Request the issue (RIS) and confirm receipt

1. After accepting, click **Request Issue (RIS)**.
2. When the Supply Office issues the items, **Confirm Receipt** (on the Purchase Request or the
   Requisition tab) once you have them. They are added to **My Inventory** and the request is
   completed.

To request items the Supply Office already has in stock, use
**Requisition → New Requisition**.

### 6. My Inventory and Reports

- **My Inventory:** the items your department has received.
- **Reports:** your requests, filtered by date, status or Activity Design, with print.

---

## Part B — Supply Office (Admin guide)

### 1. Review Purchase Requests

**Procurement → Purchase Request.**

- **Approve:** confirm or enter the estimated unit cost. CCIS is then asked to raise the PO.
- **Disapprove:** optionally give a reason.
- **Chat:** reply to CCIS. A red number shows unread messages.

### 2. Review Activity Designs

**Procurement → Activity Design.** **View PDF**, then **Approve**, or **Reject** with a reason
(required).

### 3. Handle Purchase Orders

**Procurement → Purchase Order.**

1. **Approve & set cost** (actual unit cost; the total is calculated), or **Reject** with a reason.
2. **Start Processing** when ordered from the supplier. While approved or processing you can
   **Edit cost**.
3. **Mark as Delivered** when the items arrive at CCIS; enter who received them. An IAR is created
   for CCIS to inspect.
4. **Cancel** a PO that won't be delivered; the request can then be ordered again.
5. **Print PO** at any time.

### 4. Inspection results and redelivery

**Procurement → Inspection (IAR)** shows each delivery and CCIS's decision. When CCIS rejects one,
the reason is shown. Bring the correct item, then **Redeliver** (optionally with a note); CCIS
inspects it again.

### 5. Issue requisitions

**Procurement → Requisition (RIS).** **Issue Items** (enter the quantity; stock is deducted and a
stock-out is recorded) or **Deny**. The row then shows **Awaiting CCIS receipt** until CCIS
confirms receipt. **Print RIS** for the paper copy.

### 6. Inventory and transactions

- **Inventory:** add or edit items (name, category, unit, quantity, reorder level, unit price).
  Status shows In Stock, Low Stock (at or below the reorder level) or Out of Stock. An item with
  history can't be deleted — set its quantity to 0 instead.
- **Changing a quantity:** when you edit an item and change its quantity, choose a reason
  (physical count correction, damaged, lost or missing, expired, returned to stock, encoding error,
  or other with details). The change is recorded as a stock-in or stock-out.
- **Stock card:** the green button beside an item opens its stock card: every stock-in and
  stock-out with the running balance, ready to print and sign.
- **Transactions:** every stock movement, In or Out, and where it came from (beginning balance,
  delivery accepted, RIS issued, adjustment or manual stock-out). Record a manual stock-out with
  **Record**; print or export the list. Each row's button opens the document behind it: **Open RIS**,
  **Open IAR**, or the item's **Stock card**. Only manual stock-outs can be deleted; the others were
  recorded by the system, so correct those by editing the item.

### 7. Reports

**Reports → Inventory Report** or **Issue Utilization Report (IUR)** (filter by date).
**Print** or **Export** (CSV, opens in Excel).

### 8. Users and settings

**Settings:**

- **System settings:** system name (sidebar and printouts), institution, low-stock threshold (the
  default reorder level for new items) and rows per page.
- **Users:** add or edit accounts (username, e-mail, role, active/inactive, password). You can't
  change your own role or deactivate yourself, and the last active admin can't be removed. To stop
  someone using the system, set the account to **Inactive** (accounts with records can't be
  deleted).

### 9. Activity log

**Activity Log** lists every action: date and time, user, action, record (e.g. PO-0020), details,
result (Done / Refused) and IP address. Filter by user, result, dates or text, and **Export** to
CSV.

---

## Common questions

| Question | Answer |
|---|---|
| A button says "already processed" | Someone (or another tab) already did it. The page shows the current state. |
| "Too many requests" | Wait a minute — the system limits very fast repeated actions. |
| "Page expired" | You stayed on the page too long. Go back, refresh and try again. |
| I forgot my password | Ask the Supply Office to set a new one in Settings → Users. |
| A notification won't clear | Open it, or use **Mark all read**. |

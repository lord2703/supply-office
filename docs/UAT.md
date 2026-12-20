# User Acceptance Test (UAT) Script

For the Supply Office and CCIS testers. Do the scenarios in order on a test copy of the system
(or with test records). Mark each step **P** (pass) or **F** (fail) and note anything unexpected.

**Testers:** Supply Office: ______________________  CCIS: ______________________
**Date:** ____________  **Browser / device:** ______________________

---

## A. Sign-in and accounts

| # | Who | Steps | Expected | P/F | Remarks |
|---|---|---|---|---|---|
| A1 | Both | Sign in with your username and password | A short welcome animation plays, then your dashboard opens | | |
| A2 | Both | Sign in with a wrong password 5 times | A wait message with a countdown appears | | |
| A2b | Both | Sign in with a wrong password once | An error message appears; no welcome animation | | |
| A3 | Both | Profile → Change Password (letters + numbers, 8+ characters) | "Password changed"; the new password works | | |
| A3b | Both | Try `Password123` as the new password | Refused: it appeared in a data leak | | |
| A3c | Both | Sign in on two browsers, change the password in one, then click in the other | The other browser goes back to the sign-in page | | |
| A4 | Admin | Settings → add a CCIS user, then set it Inactive | The inactive user can't sign in | | |
| A5 | CCIS | Open an Admin address (e.g. `/admin/dashboard`) | "Access denied" page | | |

## B. Purchase Request to receipt (main flow)

| # | Who | Steps | Expected | P/F | Remarks |
|---|---|---|---|---|---|
| B0a | CCIS | Procurement → **PPMP** → New PPMP; Add Item twice; Submit | The form shows both items and the total; Admin gets a notification | | |
| B0b | Admin | PPMP → **Return to CCIS** with a remark; CCIS corrects and submits again; **Approve** | CCIS sees the remark, then Approved | | |
| B0c | Both | Print the PPMP | One sideways page that matches the paper form | | |
| B1 | CCIS | Procurement → New Purchase Request: add 2 items, the requester's name, purpose, submit | Request listed as Pending; Admin gets a notification | | |
| B2 | Both | Open **Chat** on the request and send a message each way | Messages appear; the other side sees an unread count | | |
| B3 | Admin | Approve the request with an estimated unit cost | Status Approved; CCIS notified to raise the PO | | |
| B4 | CCIS | **Raise PO** → Submit for Review | PO listed as Pending | | |
| B5 | Admin | Approve the PO with the actual unit cost | Total cost calculated; CCIS notified | | |
| B6 | Admin | Start Processing, then Mark as Delivered (enter who received it) | PO Delivered; an IAR appears for CCIS | | |
| B7 | CCIS | Inspection → **Reject** with a reason | Admin notified with the reason | | |
| B8 | Admin | Inspection → **Redeliver** | The IAR is back with CCIS for inspection | | |
| B9 | CCIS | **Accept** the full quantity | Accepted; Supply Office stock goes up | | |
| B10 | CCIS | **Request Issue (RIS)** | RIS listed as Pending | | |
| B11 | Admin | Requisition → **Issue Items** | Stock goes down; a transaction is recorded | | |
| B12 | CCIS | **Confirm Receipt** | Items appear in My Inventory; the request shows Completed | | |
| B13 | Admin | Print the PR, PO, IAR and RIS | Printouts show both logos, the requester's name and the officials, and fit one page | | |

## C. Other procurement cases

| # | Who | Steps | Expected | P/F | Remarks |
|---|---|---|---|---|---|
| C1 | Admin | Disapprove a new request with a reason | CCIS sees Disapproved and the reason | | |
| C2 | Admin | Reject a PO with a reason | CCIS can raise a new PO for the request | | |
| C3 | CCIS | New Activity Design with a PDF; add a request under it with a non-allowed item (e.g. Stationery) | The request is refused with a message | | |
| C4 | Admin | Approve the Activity Design; open its PDF | PDF opens | | |
| C5 | CCIS | Requisition → New Requisition for an item in stock | Admin can issue it | | |
| C6 | Both | Click an action button twice quickly | It happens only once | | |

## D. Inventory, reports and administration

| # | Who | Steps | Expected | P/F | Remarks |
|---|---|---|---|---|---|
| D1 | Admin | Inventory → add an item; edit its quantity below the reorder level | Shows Low Stock | | |
| D2 | Admin | Try to delete an item that has transactions | Refused with an explanation | | |
| D3 | Admin | Transactions → Record a stock-out; Export | Stock goes down; CSV opens in Excel | | |
| D3b | Admin | Inventory → edit an item and change its quantity | A reason is required; the change appears in Transactions | | |
| D3c | Admin | Inventory → open an item's **stock card** | Every movement is listed and the last balance matches the quantity | | |
| D4 | Admin | Reports → Inventory and IUR (with dates) → Print / Export | Correct totals | | |
| D5 | Admin | Settings → change rows per page and the system name | Tables and the sidebar update | | |
| D6 | Admin | Activity Log → filter by user and date; Export | The actions from section B are listed | | |
| D7 | Both | Bell → View all notifications → Mark all read | Count clears | | |

## E. Devices and browsers

| # | Steps | Expected | P/F | Remarks |
|---|---|---|---|---|
| E1 | Repeat B1, B3 and B12 in Chrome | Works | | |
| E2 | Repeat them in Edge | Works | | |
| E3 | Repeat them in Firefox | Works | | |
| E4 | Open the system on a phone; use the menu button, a table and a form | Readable, no sideways scrolling | | |
| E5 | Use only the keyboard (Tab, Enter, Esc) to open and close a dialog | Focus is visible; Esc closes it | | |

---

## Sign-off

Issues found: ____________________________________________________________

| Name | Role | Accepted (Yes/No) | Signature | Date |
|---|---|---|---|---|
| | Supply Office | | | |
| | CCIS | | | |
| | Panel / Adviser | | | |

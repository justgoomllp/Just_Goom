# Agent Area — Step-by-Step Guide

**Site:** [https://latest.justgoom.com/](https://latest.justgoom.com/)  
**Login:** [https://latest.justgoom.com/login](https://latest.justgoom.com/login)  
**Agent portal:** `/agent` (after login as an agent)

This guide explains how an **Agent** logs in, refers customers, completes profiles, uses **Assign profiles** / **Switch login**, and tracks earnings.

---

## 1. How Agents Fit Into Just Goom

```mermaid
flowchart TD
  Admin[Admin creates Agent user] --> Code[Agent gets Referral / Agent ID]
  Code --> Share[Agent shares code with customers]
  Share --> Reg[Customer registers with referral code]
  Reg --> Work[Agent completes customer profile]
  Work --> Earn[Commission to agent wallet]
  Admin2[Admin Assign Users] --> Assign[Customer assigned to agent]
  Assign --> Work
  Open[Open / released profiles] --> AssignProfiles[Assign profiles menu]
  AssignProfiles --> Switch[Switch login into customer]
  Switch --> Work
```

Agents help customers fill business profiles and earn commission when rules are met.

---

## 2. Login as Agent

1. Open the public site or go directly to Login.

![Just Goom home](images/home.png)

2. Open **Login** (`/login`).
3. Enter **Email or Agent ID** and **Password**.
4. Click **Login**.

![Login — email or Agent ID](images/login.png)

You are redirected to the **Agent portal** (`/agent`), not the customer dashboard.

---

## 3. Agent Menu Overview

| Menu | What it does |
|------|----------------|
| **Dashboard** | Wallet, counts, referral code, tracking table |
| **Customers** | Your assigned / referred customers — **Details** only |
| **Assign profiles** | Open / unassigned pool — **Switch login** here |
| **Earnings** | Commission history |
| **Change Password** | Update agent password |

---

## 4. Dashboard

1. Open **Dashboard**.
2. Note the intro rule: complete referred profiles to **Green** within the exclusive window (e.g. **48 hours**). After that (or if declined), the listing can become **Open** for other agents.
3. Review stat cards:
   - **Wallet balance**
   - **This month** earnings
   - **Customers** count
   - **Assign profiles** (open pool count)
4. Copy your **Referral / Agent ID** and share it with businesses so they enter it on **Register**.
5. Use the tracking table (India / Global × Silver / Gold / Platinum × registration / profile events) to drill into earnings detail.

![Registration page where customers enter your code](images/register.png)

---

## 5. Customers List

1. Open **Customers**.
2. Review each row:
   - Customer / company name  
   - Email  
   - Plan  
   - **Profile %**  
   - **Task** status (exclusive timer, locked, open, etc.)  
   - **Earned** amount  
3. Click **Details** to open that customer’s summary (profile %, plan, commission lines).
4. There is **no Switch login** on this list — only **Details**.

```mermaid
flowchart LR
  C[Customers menu] --> L[List of your customers]
  L --> D[Details page]
  D --> Info[Profile % / Plan / Commission]
```

---

## 6. Assign Profiles (Open Pool)

**Purpose:** Work on **unassigned** customers or profiles **released** to the open pool.

1. Open **Assign profiles**.
2. Each row shows:
   - Customer name & email  
   - Original agent (or **Unassigned**)  
   - Registered date  
   - Profile % + **Open** badge  
3. Click **Switch login** on a row you can take.
4. You are logged into that **customer’s panel** as if you were the customer.
5. Complete **My Profile** and other allowed fields for them.
6. When finished, click **↩ Back to agent** in the customer sidebar footer to return to the agent portal.

> While Switch login is active, **Change Password** is disabled on the customer side so you cannot change the customer’s password.

```mermaid
flowchart TD
  AP[Assign profiles] --> Row[Open customer row]
  Row --> SL[Switch login]
  SL --> CP[Customer panel]
  CP --> Fill[Fill My Profile / content]
  Fill --> Back[Back to agent]
  Back --> Earn[Commission if rules met]
```

---

## 7. Working Inside a Customer Account (Switch Login)

1. After **Switch login**, use the normal customer menus:
   - **My Profile** (raise completion toward 80%+)
   - Subscription guidance if needed  
   - Business sections if the plan allows  
2. Do **not** expect to change the customer password — it stays locked during impersonation.
3. Always exit with **Back to agent** (not a full Logout) if you want to continue as the agent.

---

## 8. Earnings

1. Open **Earnings**.
2. Review commission entries by date, type, plan, and amount.
3. From the dashboard tracking table, open region/plan/event drill-downs when available.

Commission typically ties to events such as **registration** and **profile completion**, by region and plan (configured in Admin → Commission).

---

## 9. Change Password (Agent)

1. Open **Change Password** in the agent sidebar.
2. Enter current and new password.
3. Save. This changes the **agent** account only.

---

## 10. How Admin Assignment Affects Agents

Admins use **Assign Users** and **Report Center**:

| Topic | Effect on agent |
|-------|------------------|
| Admin assigns a customer to you | Customer appears under your **Customers** |
| Profile **≥ 80%** | Admin cannot reassign (locked) — counts as **Filled** |
| Profile **&lt; 80%** and **5 days** with no fill | Admin may see **Reassign due** and move the customer |
| Exclusive window ends / declined | Profile may appear under **Assign profiles** for others |

---

## 11. Logout

1. Use **Logout** in the agent sidebar footer.
2. To use the marketing site without logging out of work mid-session, use **View Public Site**.

---

## Note — Star vs Verified (what you improve for the customer)

When you **Switch login** into a customer:

- Raise the **star** by adding About sections (Team, Services, Products, Projects, Documents, Videos, Blog, Offers). **Green (6+)** = featured-level completeness.
- Move toward **Verified** by uploading company documents on **My Profile** — **Admin** still must approve them.
- Star and Verified are separate badges on Featured Business Profiles.

Full notes: [featured-star-verified-notes.md](featured-star-verified-notes.md)

---

## Quick checklist for agents

- [ ] Login with email or **Agent ID**
- [ ] Copy referral code from **Dashboard** and share it
- [ ] Track referred users under **Customers** → **Details**
- [ ] Pick open work from **Assign profiles** → **Switch login**
- [ ] Complete customer **My Profile** + About sections (aim for **green star**)
- [ ] Upload documents so admin can mark **Verified**
- [ ] Return with **Back to agent**
- [ ] Check **Earnings** / wallet on Dashboard

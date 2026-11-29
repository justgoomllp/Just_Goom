# Admin Area — Step-by-Step Guide

**Site:** [https://latest.justgoom.com/](https://latest.justgoom.com/)  
**Admin login:** [https://latest.justgoom.com/admin/login](https://latest.justgoom.com/admin/login)

This guide explains how the **Admin** panel works: login, catalog, users, agent assignment, and reports.

---

## 1. Open the Admin Login

1. Go to `https://latest.justgoom.com/admin/login`.
2. Enter your **admin email** and **password**.
3. Optional: tick **Remember me**.
4. Click **Sign In**.

![Admin login screen](images/admin-login.png)

After login you land on the **Dashboard**.

---

## 2. Admin Menu Overview

The left sidebar is grouped as follows:

| Section | Menu items |
|--------|------------|
| **Main** | Dashboard |
| **Catalog** | Categories, Sub Categories, Advertisements |
| **Operations** | Users, Assign Users, Report Center, Commission, Notifications, Settings |

```mermaid
flowchart TD
  A[Admin Login] --> B[Dashboard]
  B --> C[Catalog]
  B --> D[Operations]
  C --> C1[Categories]
  C --> C2[Sub Categories]
  C --> C3[Advertisements]
  D --> D1[Users]
  D --> D2[Assign Users]
  D --> D3[Report Center]
  D --> D4[Commission]
  D --> D5[Notifications]
  D --> D6[Settings]
```

---

## 3. Dashboard

1. Open **Dashboard** from the sidebar.
2. Review high-level counts and recent activity for the platform.
3. Use this as the home base before managing catalog or users.

---

## 4. Catalog — Categories & Sub Categories

### Categories

1. Go to **Categories**.
2. Click **Add** (or Create) to add a new business category.
3. Enter name, icon/image (if required), and status.
4. Save. Categories appear on the public site and during customer registration.

### Sub Categories

1. Go to **Sub Categories**.
2. Create or edit a sub category under a parent **Category**.
3. Save. Customers pick both Category and Sub Category when registering.

---

## 5. Advertisements

1. Open **Advertisements**.
2. Create banners/ads with image, link, placement, and status.
3. Active ads can show on the public website (home and listing areas).

---

## 6. Users

1. Open **Users**.
2. Filter by status (Active / Inactive / Blocked) or role as needed.
3. Create or edit users (customers and agents).
4. For agents, ensure referral / Agent ID is set so they can log in and earn commission.
5. Use status controls to activate, deactivate, or block accounts.

---

## 7. Assign Users (Customers → Agents)

**Purpose:** Manually assign (or reassign) customers to agents.

![Public home for context](images/home.png)

### Rules (important)

| Rule | Behaviour |
|------|-----------|
| **Assign lock** | If customer profile fill is **≥ 80%**, Assign is **disabled** (locked). |
| **Reassign due** | If profile is **below 80%** and there was **no profile fill for 5 days** after assignment, the row shows **Reassign due** and Assign becomes available again. |
| **Bulk assign** | Select multiple unlocked customers → **Assign Selected to Agent**. |

### Step-by-step

1. Open **Assign Users**.
2. Use filters:
   - **Status** — Active / Inactive / Blocked  
   - **Assignment** — Unassigned / Assigned  
   - **Agent** — filter by current agent  
   - **Category** — filter by business category  
3. Click **Search** / apply filters.
4. **Single assign**
   - Click **Assign** on a row (only if not locked).
   - Pick an agent from the list.
   - Confirm.
5. **Bulk assign**
   - Tick checkboxes for customers that are not locked.
   - Click **Assign Selected to Agent**.
   - Choose one agent for all selected customers.
   - Confirm.
6. Locked rows (≥ 80% filled) show a disabled Assign button and cannot be selected for bulk.

```mermaid
flowchart LR
  U[Customer] --> P{Profile %}
  P -->|Below 80%| A[Can Assign / Reassign]
  P -->|80% or more| L[Assignment Locked]
  A --> Idle{5 days with no fill?}
  Idle -->|Yes| R[Reassign due badge]
  Idle -->|No| Keep[Keep current agent]
```

---

## 8. Report Center

**Purpose:** See how many assigned customers are **profile filled (≥ 80%)** vs **pending (below 80%)**, by period and agent.

### Step-by-step

1. Open **Report Center**.
2. Review the three summary cards:
   - **Total assigned**
   - **Profile filled** (profile ≥ 80%)
   - **Profile pending** (profile below 80%)
3. Set filters:
   - **Period** — Today / Yesterday / This month / This year  
   - **Agent** — All agents or one agent  
4. Click **Apply**.
5. Read the **Agent-wise summary** table (Assigned / Filled / Pending per agent).
6. Scroll the detail list for each assigned customer in the period.
7. Export:
   - **Export PDF** — printable report  
   - **Export Excel** — CSV/Excel download for analysis  

```mermaid
flowchart TD
  RC[Report Center] --> F[Choose Period + Agent]
  F --> S[Summary cards]
  F --> T[Agent-wise table]
  F --> D[Customer detail list]
  RC --> PDF[Export PDF]
  RC --> XLS[Export Excel]
```

---

## 9. Commission

1. Open **Commission**.
2. Configure or review commission rates by region / plan / event (as set up for agents).
3. Changes here affect what agents earn when referred customers register or complete profiles.

---

## 10. Notifications

1. Open **Notifications**.
2. Create and send platform notifications to users.
3. Users see them under **Notifications** in the customer panel.

---

## 11. Settings

1. Open **Settings**.
2. Update platform settings (site options, contact, and other global config).
3. Save before leaving the page.

---

## 12. Admin Profile & Logout

1. Use the top header profile menu to edit the **admin profile** if available.
2. Click **Logout** when finished.

---

## Note — Star vs Verified on Featured listings

Public home **Featured Business Profiles** show:

- **Star** (red / yellow / green) = About-section completeness (customer content).
- **Verified / Unverified** = company document approval (you approve under **Users → Edit**).

These are independent. Full notes: [featured-star-verified-notes.md](featured-star-verified-notes.md)

---

## Quick checklist

- [ ] Logged in at `/admin/login`
- [ ] Categories & sub categories ready for registration
- [ ] Agents created under Users
- [ ] Customers assigned via **Assign Users** (respect 80% lock / 5-day reassign)
- [ ] Progress checked in **Report Center** and exported if needed
- [ ] Company documents approved so listings can show **Verified**
- [ ] Commission & notifications configured

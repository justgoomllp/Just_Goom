# Customer Area — Step-by-Step Guide

**Site:** [https://latest.justgoom.com/](https://latest.justgoom.com/)  
**Register:** [https://latest.justgoom.com/register](https://latest.justgoom.com/register)  
**Login:** [https://latest.justgoom.com/login](https://latest.justgoom.com/login)

This guide explains how a **Customer (business user)** registers, logs in, completes a profile, buys a plan, and manages business content.

---

## 1. Visit the Public Website

1. Open [https://latest.justgoom.com/](https://latest.justgoom.com/).
2. Browse categories, offers, articles, and public business profiles.
3. Click **+ List Your Business Free** (or Register / Login from the menu) to start.

![Just Goom home page](images/home.png)

---

## 2. Create a Free Account (Register)

1. Go to **Register** (`/register`).
2. Fill the form:

| Field | Notes |
|-------|--------|
| **Company Name** | Required |
| **Company Slug** | Auto-generated from company name (used in public URL) |
| **Category** | Required — pick your business category |
| **Sub Category** | Required — enabled after category is selected |
| **First Name / Last Name** | Required |
| **Mobile Number** | 10-digit mobile |
| **Email Address** | Login email (cannot be changed later on My Profile) |
| **Password / Confirm** | Create a strong password |
| **Referral Code** | Optional — 8-character **agent code** if an agent referred you |
| **Terms** | Agree to Terms and Privacy Policy |

3. Click **Create Free Account**.
4. Verify email if the site asks you to (check inbox / spam).

![Customer registration form](images/register.png)

```mermaid
flowchart TD
  H[Home] --> R[Register]
  R --> F[Fill company + category + contact]
  F --> Ref{Has agent referral code?}
  Ref -->|Yes| Link[Linked to that agent]
  Ref -->|No| Open[Unassigned / open pool]
  Link --> Acc[Account created]
  Open --> Acc
  Acc --> Login[Login]
```

---

## 3. Login (Customer)

1. Go to **Login** (`/login`).
2. Enter **Email** and **Password**.
3. Optional: **Remember me**.
4. Click **Login**.
5. Use **Forgot password?** if you need a reset link.

![Customer / Agent login](images/login.png)

> Tip: Customers sign in with **email**. Agents can use email **or** Agent ID on the same login page.

---

## 4. Customer Panel Menu

After login you use the left sidebar:

### Account
- **My Profile**
- **Subscription**
- **Payment History**
- **Activity Log**
- **Change Password**

### Overview (needs an active plan)
- **Dashboard**
- **Business Activity**

### My Business (needs an active plan)
- **My Team**
- **Services & Products**
- **My Documents**
- **My Projects** / Listings / Products (label depends on category)

### Content & Marketing (needs an active plan)
- **My Articles**
- **My Videos**
- **My Offers**

### Engagement
- **My Inquiries** (needs plan)
- **Notifications**

```mermaid
flowchart LR
  Login --> Profile[My Profile]
  Profile --> Sub[Buy Subscription]
  Sub --> Dash[Dashboard unlocked]
  Dash --> Biz[Team / Services / Docs / Projects]
  Dash --> Mkt[Articles / Videos / Offers]
  Dash --> Eng[Inquiries]
```

---

## 5. Complete My Profile (Star + Verified)

1. Open **My Profile**.
2. Fill company details, address, contact, description, logo, and location.
3. Upload **company documents** (needed for Verified).
4. Watch the **star** and **Verified / Unverified** badges at the top of My Profile.
5. **Email** is shown but **not editable** (locked for security).
6. Save your changes.
7. Then add About content (Team, Services, Products, Projects, Documents, Videos, Articles, Offers) so the star rises.

### Note — Star rating (Featured Business Profiles)

| Star | Sections filled (of 8) | Meaning |
|------|-------------------------|---------|
| **Red** | 0–2 | Incomplete |
| **Yellow** | 3–5 | Improving |
| **Green** | 6–8 | Strong / **featured** on listings |

The 8 sections are: Team, Services, Products, Projects, Documents, Videos, Blog, Offers.

### Note — Verified vs Unverified

| Status | Meaning |
|--------|---------|
| **Unverified** | No documents uploaded yet |
| **Pending** | Documents uploaded — waiting for admin |
| **Verified** | Admin approved at least one document |

> Star and Verified are **separate**. Full notes: [featured-star-verified-notes.md](featured-star-verified-notes.md)

### Note — Admin assign lock (same completion %)

- Below **80%** completion — admin can still assign/reassign you to an agent.
- At **80% or more** — assignment is locked; Report Center counts you as **Filled**.

---

## 6. Buy a Subscription Plan

1. Open **Subscription**.
2. Choose a plan (e.g. Silver / Gold / Platinum) for India or Global as offered.
3. Pay with the payment gateway (Razorpay).
4. After success, plan features unlock in the sidebar (Dashboard, Team, Services, etc.).
5. Check **Payment History** for invoices and past payments.

Without an active plan, locked menu items redirect you to Subscription.

---

## 7. Use the Dashboard

1. Open **Dashboard** (after plan purchase).
2. Review overview stats for your business listing.
3. Jump to incomplete sections from shortcuts if shown.

---

## 8. Manage Your Business Content

### My Team
1. Open **My Team** → Add team members.
2. Edit or remove members as needed.

### Services & Products
1. Open **Services & Products** → Add items with name, description, images.
2. Edit or delete anytime.

### My Documents
1. Upload business documents.
2. Keep status updated (active/inactive).

### Projects / Listings / Products
1. Add projects or listings based on your category.
2. Toggle status when ready to show publicly.

### Articles, Videos, Offers
1. Create marketing content under each menu.
2. Publish and manage status from the listing screens.

---

## 9. Inquiries & Notifications

1. **My Inquiries** — view leads from public profile visitors; reply and update status.
2. **Notifications** — read platform messages; mark all read or open one by one.

---

## 10. Activity Log & Password

1. **Activity Log** — see important account actions.
2. **Change Password** — update your password (disabled if an agent is temporarily logged in as you).

---

## 11. Public Profile

1. Your company slug forms a public URL on Just Goom.
2. Visitors can view your listing and send inquiries.
3. From the sidebar footer, use **View Public Site** to return to the marketing site.

---

## 12. Logout

1. Scroll to the sidebar footer.
2. Click **Logout**.

---

## Quick checklist for a new customer

- [ ] Registered with company, category, email
- [ ] Logged in at `/login`
- [ ] Purchased a **Subscription**
- [ ] Filled My Profile + uploaded documents (aim for **Verified**)
- [ ] Added **6+** About sections for a **green star** (Featured)
- [ ] Added Team / Services / Documents / Projects
- [ ] Added Articles / Videos / Offers
- [ ] Appears correctly under home **Featured Business Profiles**
- [ ] Replied to **Inquiries**

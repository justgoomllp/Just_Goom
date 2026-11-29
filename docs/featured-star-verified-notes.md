# Featured Business Profiles — Star & Verified Notes

**Live page:** [https://latest.justgoom.com/](https://latest.justgoom.com/) → section **Featured Business Profiles**

![Featured Business Profiles on home](images/featured-profiles.png)

---

## Note — Two different badges (do not mix them)

On every company card you see **two separate signals**:

| Signal | What it means | Controlled by |
|--------|----------------|---------------|
| **Star** (red / yellow / green) | How complete the business “About” content is | Customer adds Team, Services, Products, Projects, Documents, Videos, Blog, Offers |
| **Verified / Unverified** | Whether company **documents** are approved | Customer uploads docs → **Admin** approves on Users edit |

> **Note:** A profile can be **Unverified** and still show a star. A profile can be **Verified** with a red star if content sections are empty. Star ≠ Verified.

---

## 1. Featured Business Profiles (home section)

1. Open the home page and scroll to **Featured Business Profiles**.
2. Cards show company name, category, city, star, Verified/Unverified badge, projects/services count, and **View Profile**.
3. Use search, grid/list toggle, and filters as needed.
4. Click **View All →** to open the full All Profiles page.

**Note — “Featured” star badge on the card**

- In code, a listing is marked **featured** when the star level is **complete** (green = 6 or more About sections).
- The small **star icon** on the card image is that completeness indicator (colour = red / yellow / green).
- Home still **lists active company profiles** even if they are Unverified or have a red star (as seen on latest.justgoom.com).

---

## 2. How the Star works (step by step)

Star is calculated from **8 About sections**. A section counts as filled when the customer has **at least one** item in that area:

1. Team  
2. Services  
3. Products  
4. Projects (or Listings / Products label by category)  
5. Documents  
6. Videos  
7. Blog (Articles)  
8. Offers (Ads)

### Star colours

| Sections filled | Approx % | Level | Star colour | Meaning |
|-----------------|----------|-------|-------------|---------|
| **0–2** | 0–40% | low | **Red** | Incomplete — add more content |
| **3–5** | 41–70% | medium | **Yellow** | Improving — keep adding sections |
| **6–8** | 71–100% | complete | **Green** | Strong profile — treated as **featured** |

### How a customer raises the star

1. Login → buy a **Subscription** (needed to unlock most content menus).  
2. Add items under Team, Services & Products, Documents, Projects, Videos, Articles, Offers.  
3. Open **My Profile** — the star and % update from those sections.  
4. On the public card / home, the star colour updates after the counts change.

```mermaid
flowchart LR
  A[Add About sections] --> B{How many of 8?}
  B -->|0 to 2| R[Red star]
  B -->|3 to 5| Y[Yellow star]
  B -->|6 to 8| G[Green star / Featured]
```

**Note:** Hover/tooltip on the star explains the % and colour rule (same text used on My Profile).

---

## 3. How Verified / Unverified works (step by step)

### Statuses

| Badge | When it shows |
|-------|----------------|
| **Unverified** | No company documents uploaded yet |
| **Pending** | Documents uploaded, waiting for admin review |
| **Unapproved** | Documents were reviewed and not approved |
| **Verified** | At least **one** document is **approved** by admin |

### Customer steps → Verified

1. Login as customer.  
2. Open **My Profile**.  
3. Upload **Individual** and/or **Business** documents (GST, registration, ID, etc.).  
4. Save. Status becomes **Pending** until review.  
5. Wait for admin approval.

### Admin steps → Verified

1. Login at `/admin/login`.  
2. Open **Users** → edit that customer.  
3. Approve (or unapprove) each company profile document.  
4. When any document is approved → public badge shows **Verified**.  
5. If all are unapproved / none exist → **Unverified** (or Unapproved).

```mermaid
flowchart TD
  U[Customer uploads documents] --> P[Pending]
  P --> Admin{Admin review}
  Admin -->|Approve at least one| V[Verified badge]
  Admin -->|Reject / unapprove| X[Unapproved]
  Empty[No documents] --> UV[Unverified badge]
```

**Note:** Verified is **document trust** for buyers. It does **not** automatically turn the star green.

---

## 4. What visitors see on Featured cards

From the live home cards:

- Grey **Unverified** chip with `?` when documents are not approved.  
- **Star** on the image (often red today when 0–2 sections are filled).  
- Counts like **0 Projects / 0 Services**.  
- **View Profile** opens the public company page (same Verified + progress there).

---

## 5. Quick notes for Admin / Agent / Customer

### Customer
- **Note:** Fill **6+ About sections** for a **green / featured** star.  
- **Note:** Upload documents and wait for approval to get **Verified**.  
- **Note:** Email on My Profile cannot be edited.

### Agent
- **Note:** Helping a customer add About sections raises their **star**.  
- **Note:** Helping upload docs moves them toward **Verified** (admin still approves).  
- **Note:** Green / complete profile is also used for agent commission milestones.

### Admin
- **Note:** Approve docs under **Users → Edit** to flip **Unverified → Verified**.  
- **Note:** Assign Users / Report Center “filled ≥ 80%” uses the **same profile completion %** as the star system (high completion ≈ green range).  
- **Note:** Star and Verified are independent; report both when checking listing quality.

---

## Checklist — make a strong Featured listing

- [ ] Company registered and active  
- [ ] Subscription active (to add content)  
- [ ] At least **6 of 8** About sections filled → **green star / featured**  
- [ ] Company documents uploaded  
- [ ] Admin approved ≥ 1 document → **Verified**  
- [ ] Public card on home / All Profiles looks correct  

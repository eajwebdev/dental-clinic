# MASTER PROMPT — Alipan Dental Clinic Booking System
### Laravel + React (Inertia) · Modern · Responsive · Online or Messenger booking

> Put this prompt **and `Alipan-Dental-Clinic-Branding.zip`** in the root of an empty project folder, then paste everything below this line into Claude Code (or your AI coding tool).

---

## 0. How to work (Superpowers workflow)

You are a senior full-stack engineer building a production-ready booking website for a real dental clinic. If the **Superpowers** plugin/skills are installed, use them throughout:

1. **brainstorming** — before writing code, restate the requirements below, list open questions and assumptions, and confirm the data model.
2. **writing-plans** — write `docs/PLAN.md` with small, ordered, testable tasks (migrations → models → booking engine → admin → public site → polish).
3. **using-git-worktrees / executing-plans** (or **subagent-driven-development**) — build task by task, committing after each one.
4. **test-driven-development** — write a failing Pest test first for every booking and capacity rule, then make it pass.
5. **systematic-debugging** — when something breaks, find the root cause before changing code.
6. **verification-before-completion** — before saying a task is done, run tests, lint, type-check and the build, and show the output.
7. **requesting-code-review** — at the end, review the whole diff for security, overbooking race conditions, and responsiveness.

If Superpowers isn't installed, follow the same steps manually. Never skip tests for the booking engine.

---

## 1. Project info (use this real clinic data — seed it)

| Field | Value |
|---|---|
| Clinic name | **Alipan Dental Clinic** |
| Dentist | **Dr. Aimee V. Alipan** — General Dentistry · Orthodontics |
| Second dentist | **Doc Feb** (shown on the clinic's schedule; full name editable in admin) |
| Regular hours | Monday–Saturday, 8:00 AM – 5:00 PM · Sunday closed |
| Phone (Globe) | 0955 664 7968 |
| Phone (Smart) | 0969 612 9979 |
| Email | docaimeealipan@gmail.com |
| Address | C7, Building C, Mabinay Central Business District, Poblacion, Mabinay, Negros Oriental, Philippines 6207 |
| Facebook / Messenger | "Alipan Dental Clinic" page (page username/ID set in admin settings) |
| Payments accepted | E-wallets (GCash, Maya), debit/credit/prepaid cards, QR Ph, bank transfer, Apple Pay, Google Pay — paid **at the clinic after treatment** (info only, no online payment) |
| Tagline | "Book your appointments now!" |
| Timezone | `Asia/Manila` everywhere (app, DB display, scheduler) |
| Currency / locale | PHP (₱), English UI, 12-hour time format |

The clinic sometimes has **half days** ("Morning only" / "Afternoon only"), days where **only one doctor** is in, and **closed dates** (holidays, Christmas, emergencies). The system must support all of these.

---

## 2. Brand: colors, logo, typography

Follow the clinic's existing look: calm, natural **sage green on warm cream**, minimal line-art tooth logo, elegant script accents. It should feel clean and premium, not like a generic template.

### Color palette (Tailwind theme tokens)
The hex values below were sampled from the clinic's cover photo. **Check them against the official logo files in `Alipan-Dental-Clinic-Branding.zip`.** Read the exact green from the SVG's `fill`/`stroke` values (or sample the PNG). If it differs, use the logo's value for `--color-sage-700` and adjust the other shades to match.

```css
--color-sage-900: #3F5440;   /* deep green – headings, footer bg */
--color-sage-700: #5E7B5B;   /* PRIMARY – logo green, buttons, links */
--color-sage-500: #7F9B78;   /* hover, accents, icons */
--color-sage-300: #C5CFB6;   /* borders, frames (cover-photo frame) */
--color-sage-100: #E6EADC;   /* soft section backgrounds */
--color-cream:    #F2F0E8;   /* page background (cover card) */
--color-paper:    #FAF9F5;   /* cards */
--color-ink:      #3B3B3B;   /* body text (charcoal) */
--color-muted:    #8A8A83;   /* secondary text, the dotted divider gray */
--color-gold:     #D9B84A;   /* small highlights only (gold logo sign on clinic wall) */

/* Availability status colors (keep accessible, pair with icons + text, never color alone) */
--status-available: #5E7B5B;  /* green  */
--status-limited:   #D9A441;  /* amber – "few slots left" */
--status-full:      #C0504D;  /* muted red – "Fully booked" */
--status-closed:    #A3A39B;  /* gray – "Closed" */
```

Primary buttons: sage-700 background, cream text, rounded-full. Use dotted vertical dividers and generous whitespace as design accents, like the cover photo.

### Logo: use the official files in `Alipan-Dental-Clinic-Branding.zip`
The official logo files come in **`Alipan-Dental-Clinic-Branding.zip`**, placed in the project root next to this prompt. **Always use these files. Never redraw, trace, recolor or approximate the logo.**

**Step 1 — Unpack and inventory (do this first, during brainstorming):**
1. Extract the zip to `branding/source/` (keep the zip untouched as the original).
2. List every file with its format, pixel size (or "vector" for SVG/PDF/AI/EPS), background (transparent or solid) and color variant (full color, white/reversed, single-color, black).
3. Write the inventory to `docs/BRANDING.md` with a short description of each file, and tell me which roles below have no matching file.
4. If the zip includes a brand guide (PDF/PNG with colors, fonts, clear space), **its values override the hex codes and fonts in this prompt**. Update the Tailwind tokens to match it and note the change in `docs/BRANDING.md`.

**Step 2 — Map the files to these roles** (copy them into `public/images/brand/` with these clean names, keeping the original format):

| Role | Target file | Used for |
|---|---|---|
| Primary logo (mark + wordmark, full color) | `logo.svg` / `logo.png` | Header, hero, emails, login page |
| Horizontal logo | `logo-horizontal.*` | Sticky header, report/PDF headers, invoices |
| Logo mark only (tooth + "A") | `logo-mark.*` | Favicon source, app icon, loading spinner, social avatar |
| White / reversed logo | `logo-white.*` | Footer (sage-900 background), dark sections, admin sidebar |
| Single-color / black logo | `logo-mono.*` | Printouts, faxed/photocopied reports |
| Favicon set | `favicon.ico`, `favicon-16x16.png`, `favicon-32x32.png`, `favicon.svg` | Browser tab |
| Apple touch icon | `apple-touch-icon.png` (180×180) | iPhone home screen |
| PWA / Android icons | `icon-192.png`, `icon-512.png`, `icon-maskable-512.png` | Web app manifest |
| Open Graph image | `og-image.png` (1200×630) | Facebook/Messenger link previews |
| Email logo | `logo-email.png` (≈ 400px wide, PNG) | Email templates (no SVG in email) |

**Step 3 — Fill gaps without changing the design:**
- If a size is missing, generate it **only by resizing or exporting an existing official file** (e.g. with `sharp` or `intervention/image`, or ImageMagick/Inkscape in a dev script `scripts/build-brand-assets`). Do not redraw anything.
- For square icons, center the official mark on a cream (`#F2F0E8`) or transparent square with even padding. For maskable icons, keep the mark inside the safe zone (center 80%).
- The Open Graph image is cream background + official primary logo + "Book your appointment online" + phone number, composed from the official files.
- If a role can't be made from what's in the zip (e.g. there's no white version and the logo can't be recolored cleanly), **stop and ask me** rather than inventing one. Use the closest official file in the meantime and log it in `docs/BRANDING.md`.

**Step 4 — Wire them into the app:**
- React component `<Logo variant="primary" | "horizontal" | "mark" | "white" | "mono" size="sm" | "md" | "lg" />` that renders the right file from `public/images/brand/`, with `alt="Alipan Dental Clinic"` and width/height set to avoid layout shift.
- `<head>` in `resources/views/app.blade.php`: favicon links, `apple-touch-icon`, `site.webmanifest` (name "Alipan Dental Clinic", short name "Alipan Dental", theme color `#5E7B5B`, background `#F2F0E8`), Open Graph and Twitter card tags.
- Use the horizontal or primary logo in **report and PDF headers** (booking slips, daily schedule printouts, CSV/PDF exports, "Export month schedule as image"), the mono version for print stylesheets, and `logo-email.png` in all Mailables.
- Admin panel: the white logo on the sage sidebar and the mark when the sidebar is collapsed.
- Loading/splash: the logo mark with a subtle fade/pulse.

**Logo usage rules:** keep clear space around the logo at least the height of the "A" in the mark; never stretch, rotate, recolor, add shadows, or place the full-color logo on busy photos (use the white version on dark or photo backgrounds); minimum display width 120px for the full logo and 24px for the mark.

### Typography (Google Fonts, self-hosted via `@fontsource`)
- Headings: **Cormorant Garamond** (or Playfair Display), weight 600
- Script accents ("Dr. Aimee V. Alipan", "Book your appointment now!"): **Caveat** or **Dancing Script**, used sparingly
- Body / UI: **Inter** or **Poppins**

---

## 3. Tech stack

- **Laravel** (latest stable, 12+), PHP 8.3+
- **React 19 + TypeScript** through **Inertia.js 2** (one Laravel app, React pages, no separate API project)
- **Vite** via `laravel-vite-plugin` (the modern replacement for Laravel Mix; only use Laravel Mix if I explicitly say so)
- **Tailwind CSS v4** + **shadcn/ui** (Radix) components, **lucide-react** icons, **Framer Motion** for subtle animation
- **TanStack Query** is optional; prefer Inertia props, partial reloads, and `router.reload({ only: [...] })`
- Forms: Inertia `useForm` + server-side Laravel Form Requests (the server is the source of truth)
- Dates: `date-fns` + `date-fns-tz` on the frontend, Carbon on the backend
- Auth: Laravel Breeze / starter kit (React + Inertia) for admin login only. Patients do NOT need an account.
- DB: MySQL 8 (SQLite for tests)
- Queue + scheduler for emails/reminders (database queue driver is fine)
- Testing: **Pest** (feature + unit), Laravel Dusk or Playwright for one end-to-end booking flow
- Code quality: Laravel Pint, ESLint + Prettier, `tsc --noEmit`, Larastan level 6+

---

## 4. Core feature: booking engine

### 4.1 Settings the admin controls (`settings` table or `spatie/laravel-settings`)
- **Booking mode** (radio):
  - `online` — customers book on the website
  - `messenger` — the "Book Now" button opens Facebook Messenger with the clinic page
  - `both` — show both "Book Online" and "Message us on Messenger"
- **Messenger page username/ID** → builds `https://m.me/{page}` with a pre-filled message when the platform supports it (e.g. `?text=` / `?ref=`). If pre-fill isn't supported, copy the message to the clipboard and show a toast: "Message copied — paste it in Messenger."
  - Pre-filled message example: `Hi Alipan Dental Clinic! I'd like to book on Tue, Dec 15, 2026 at 10:00 AM for Cleaning. Name: ___`
- **Default max bookings per day** (e.g. 15)
- **Slot length** (e.g. 30 or 60 minutes) and **max patients per slot** (e.g. 2)
- **Weekly hours** per weekday: open/closed, start time, end time, lunch break (default Mon–Sat 8:00–17:00, 12:00–13:00 break, Sun closed)
- **Booking window**: how many days ahead customers can book (e.g. 30) and minimum lead time (e.g. 2 hours before the slot)
- **"Few slots left" threshold** (e.g. ≤ 3 remaining → amber)
- **Require admin confirmation?** (on: bookings start as `pending`; off: auto `confirmed`)
- Clinic info fields (name, phones, email, address, map embed, Facebook link, announcement banner text)

### 4.2 Per-date overrides (`schedule_overrides` table)
For any specific date the admin can set:
- **Closed** (with a reason, e.g. "Christmas Day") → shown as Closed
- **Morning only** / **Afternoon only** / custom start–end
- **Custom max bookings** for that day (overrides the default)
- **Which doctor(s) are in** (Doc Aimee, Doc Feb, or both)
- A note shown to customers (e.g. "Doc Feb only today")

Add a **bulk monthly schedule editor**: a month calendar where the admin can click days to set them closed, half-day, or doctor in/out. This reproduces the clinic's monthly "Clinic Schedule" posts (like "December 2026 Clinic Schedule"), and an **"Export schedule as image"** button generates a branded PNG of the month to post on Facebook.

### 4.3 Availability rules (single service class: `App\Services\AvailabilityService`)
- `capacityFor(date)` = override max ?? default max (0 if closed)
- `bookedCount(date)` = bookings with status `pending` or `confirmed` (online **and** manually entered Messenger/walk-in bookings)
- Day status: `closed` | `full` (booked ≥ capacity) | `limited` (remaining ≤ threshold) | `available` | `past` / `out_of_window`
- Time slots: generated from that day's hours minus breaks; each slot has `remaining = perSlotMax - bookedInSlot`; a slot is hidden or disabled when full, in the past, or inside the lead time
- A day is also `full` if every slot is full, even if the daily max isn't reached
- **Overbooking prevention:** create bookings inside a DB transaction with `lockForUpdate()` on a per-date row (e.g. `daily_capacities`), re-check capacity, then insert. Add a test that simulates two simultaneous requests for the last slot; only one may succeed.

### 4.4 Messenger and walk-in bookings still count
When booking mode is `messenger`, the admin records those bookings in the admin panel ("Add booking" with source = `messenger` / `walk_in` / `phone`), so the public calendar stays accurate and customers still see when a day is **Fully Booked**.

---

## 5. Public website (landing page + booking)

Single-page landing, mobile-first, with these sections:

1. **Sticky header**: logo, nav (Services, Schedule, About, Contact), "Book Now" button (behavior depends on booking mode)
2. **Hero**: cream background, line-art tooth illustration, "Dr. Aimee V. Alipan" in script, "General Dentistry | Orthodontics", headline like *"Healthy smiles start here in Mabinay"*, buttons **Book Online** / **Message us**, and a quick "Open today 8 AM–5 PM / Closed now" badge computed from the schedule
3. **Availability calendar (the key feature)**:
   - Month view (swipeable week strip on mobile) showing **every day's status** with color + icon + label: *Available · X slots left*, *Few slots left*, *Fully booked*, *Closed*, *Morning only*, *Afternoon only*, plus which doctor is in
   - Clicking an available day opens the **time slot picker** showing each time and how many spots remain; full slots are visible but disabled ("Full")
   - Legend below the calendar
   - Data comes from `GET /availability?month=2026-12` (JSON, cached ~60 s, cache busted when a booking changes)
4. **Services**: cards (Consultation, Cleaning/Oral Prophylaxis, Fillings, Extraction, Root Canal, Crowns/Bridges, Dentures, Braces/Orthodontics, Whitening). Admin-editable: name, description, duration, "starting at" price (optional), active toggle
5. **About the dentist**: photo, short bio, credentials (admin-editable)
6. **Clinic gallery**: clinic photos (green wall, dental chair), admin uploads
7. **Payments accepted**: icons for GCash, Maya, cards, QR Ph, bank transfer, Apple Pay, Google Pay; "Cash or cashless — pay after your treatment"
8. **Contact & location**: address, both phone numbers (tap-to-call), email, embedded Google Map, Facebook/Messenger buttons, weekly hours table
9. **Footer**: sage-900 background, logo in cream, quick links, © year

### 5.1 Online booking flow (when mode = `online` or `both`)
Multi-step dialog/drawer (full-screen sheet on mobile):
1. Choose **service** (optional "Not sure / Consultation")
2. Choose **date** (calendar with statuses) → **time slot**
3. Optional: preferred doctor (only those available that day)
4. Patient details: full name, mobile number (PH format `09XXXXXXXXX`, validated), email (optional but needed for email confirmation), new or returning patient, notes/concern
5. **Data Privacy Act (RA 10173) consent checkbox** (required) + clinic policies (arrive 10 min early, cancellation policy)
6. Review → Confirm

After submitting:
- Success screen with a **booking reference** (e.g. `ADC-20261215-0007`), date, time, and an "Add to Google Calendar / .ics" button
- Email confirmation (queued) if an email was given
- A **manage link** (signed URL) where the customer can view or **cancel** the booking (and optionally reschedule) up to X hours before
- Protection: honeypot + rate limiting (e.g. 5 bookings/hour per IP and phone), duplicate check (same phone + same date → warn)

### 5.2 Messenger flow (when mode = `messenger`)
- "Book Now" and slot clicks still show the availability calendar, but the final button says **"Continue in Messenger"** and opens `m.me/{page}` with the chosen date/time/service pre-filled
- Show a note: "Your booking is confirmed once the clinic replies in Messenger."

---

## 6. Admin panel (`/admin`, auth required)

Same brand styling, sidebar layout, fully responsive (collapsible sidebar, mobile bottom nav).

- **Dashboard**: today's bookings timeline, counts (today / this week / pending), today's capacity meter ("12 of 15 booked"), next 7 days availability strip, quick "Add booking"
- **Bookings**: table with filters (date range, status, source, doctor, service), search by name/phone/reference; actions: confirm, reschedule, cancel (with reason), mark **completed** / **no-show**; status badges; CSV export
- **Calendar view**: day/week/month of bookings; drag to reschedule (re-runs capacity checks)
- **Add booking manually**: source = Messenger / Walk-in / Phone; counts toward capacity; admin may override a full day with a confirmation warning
- **Schedule**: weekly hours editor + per-date overrides + bulk monthly schedule editor + "Export month schedule as image"
- **Doctors**: name, title, photo, default working days
- **Services**: CRUD, sort order, active toggle
- **Patients**: auto-built from bookings (name, phone, email, visit history, notes)
- **Settings**: booking mode, Messenger page, capacity defaults, slot length, per-slot max, booking window, confirmation requirement, clinic info, announcement banner, notification email
- **Users**: admin and staff roles (staff can manage bookings, only admin can change settings), using policies/gates
- **Activity log** of booking changes (who changed what)

---

## 7. Notifications

- Customer: booking received / confirmed / rescheduled / cancelled emails, plus a reminder the day before (scheduled command at 6 PM Manila time)
- Clinic: email to the clinic address for each new online booking
- Branded email templates (sage/cream, logo)
- Build an `SmsChannel` interface with a no-op driver, ready for a PH SMS provider (e.g. Semaphore) later, configured via `.env`

---

## 8. Data model (suggested; refine during brainstorming)

- `users` (admin/staff, role)
- `doctors` (name, title, photo, is_active)
- `services` (name, slug, description, duration_minutes, price_from, sort, is_active)
- `bookings` (reference, service_id, doctor_id nullable, date, start_time, end_time, status enum[pending, confirmed, completed, cancelled, no_show], source enum[online, messenger, walk_in, phone], patient_name, patient_phone, patient_email, is_new_patient, notes, admin_notes, consent_at, cancel_token, cancelled_reason, timestamps, soft deletes)
- `weekly_hours` (weekday, is_open, start, end, break_start, break_end)
- `schedule_overrides` (date unique, type enum[closed, custom_hours, morning_only, afternoon_only], start, end, max_bookings nullable, note)
- `schedule_override_doctor` (pivot: which doctors are in that date)
- `daily_capacities` (date unique, booked_count) — locking row for race-safe booking
- `settings` (key/value or spatie settings)
- `activity_log`

Index `bookings (date, status)` and `bookings (patient_phone, date)`.

---

## 9. UX, responsiveness and quality bar

- **Mobile-first**: most patients will open it from Facebook on a phone. Test at 360px, 768px, 1024px and 1440px. Tap targets ≥ 44px, no horizontal scroll.
- Smooth but light animation (Framer Motion fades/slides, `prefers-reduced-motion` respected)
- Skeleton loaders on the calendar, optimistic UI where safe, toasts for feedback
- **Accessibility**: WCAG AA contrast with the sage palette, keyboard navigable calendar, aria labels, status never shown by color alone
- **Performance**: Lighthouse ≥ 90 on mobile, lazy-loaded images (WebP), code-split admin vs public bundles
- **SEO**: title/meta, Open Graph image, `LocalBusiness`/`Dentist` JSON-LD schema with address, hours and phone; sitemap
- **Security**: CSRF, Form Request validation, rate limiting, signed manage URLs, policies on admin routes, no patient data in URLs or logs, `.env` secrets only
- Everything shown in Asia/Manila time with 12-hour format ("Tue, Dec 15 · 10:00 AM")

---

## 10. Seed data and deliverables

Seeders:
- Admin user (credentials from `.env`: `ADMIN_EMAIL`, `ADMIN_PASSWORD`)
- Doctors: Dr. Aimee V. Alipan, Doc Feb
- Services list above
- Weekly hours Mon–Sat 8–5, Sunday closed
- **December 2026 overrides**, matching the clinic's posted schedule: closed on Dec 24, 25, 26 and 31 (plus Sundays); Dec 4 and Dec 13 Doc Aimee morning only; Dec 7 and Dec 14 Doc Aimee afternoon only; Dec 17–30 Doc Feb only on open days
- A handful of demo bookings so some days show "Few slots left" and one shows "Fully booked"

Deliverables:
- Working app with `README.md`: setup (`composer install`, `npm install`, `php artisan migrate --seed`, `npm run dev`), env variables, deployment notes (shared hosting/VPS, queue worker + scheduler cron)
- `docs/PLAN.md` (plan), `docs/DECISIONS.md` (key decisions) and `docs/BRANDING.md` (logo inventory, role mapping, generated sizes, final color tokens)
- All brand assets in `public/images/brand/` generated from the official zip, plus the `scripts/build-brand-assets` script so they can be regenerated if the clinic sends updated logos
- Passing test suite, with focus on: capacity limits, per-slot limits, closed/half-day overrides, booking mode switching, cancellation window, and the concurrency test
- Clean, typed, componentized React code (`resources/js/Components/booking/*`, `resources/js/Pages/Public/*`, `resources/js/Pages/Admin/*`)

Start with **brainstorming**: unzip `Alipan-Dental-Clinic-Branding.zip` and show me the logo inventory and role mapping, summarize your understanding, list questions and assumptions, then write the plan. Wait for my "go" before coding.

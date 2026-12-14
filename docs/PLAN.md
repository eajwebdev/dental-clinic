# Build plan: Alipan Dental Clinic booking system

Source of requirements: the master prompt in the project root. Choices made where it was
silent or contradictory are in [DECISIONS.md](DECISIONS.md). Logo mapping is in
[BRANDING.md](BRANDING.md).

Each task ends with passing checks and one commit. Booking-rule tasks start with a failing
Pest test. Work pauses for review after every milestone.

**Milestone checks:** `composer test`, `vendor/bin/pint --test`, `npm run lint`,
`npm run types`, `npm run build`.

## M1: Database, models, seeders, availability engine

| # | Task | Done when |
|---|---|---|
| 1.1 | Scaffold Laravel 12, Inertia 2, React 19, TypeScript, Tailwind 4, shadcn/ui. Remove public registration. | All milestone checks run clean |
| 1.2 | Asia/Manila timezone, MySQL `db_clinic`, SQLite for tests | Timezone test passes |
| 1.3 | Migrations, enums, models, factories | Migrates on MySQL and SQLite |
| 1.4 | Typed clinic settings with defaults | Defaults and updates tested |
| 1.5 | Day schedule: weekly hours, breaks, closed, half and custom days, doctors in | Each override type tested |
| 1.6 | `AvailabilityService`: capacity, slots, remaining, day status, window, lead time | Every status and boundary tested |
| 1.7 | `BookingService`: locked create, reference numbers, booking mode, staff override | Daily, slot and mode limits tested |
| 1.8 | Concurrency test: separate PHP processes race for the last spot on MySQL | Exactly one succeeds; test fails with the lock removed |
| 1.9 | Seeders, including the December 2026 schedule and development-only demo bookings | Each listed December date tested |

## M2: Public landing page and calendar

| # | Task | Done when |
|---|---|---|
| 2.1 | Brand asset script, color tokens, self-hosted fonts, `<Logo>` component | Every role file generated |
| 2.2 | `GET /availability?month=` with a 60-second cache, cleared on any booking or schedule change | JSON shape and cache clearing tested |
| 2.3 | Page shell: sticky header, footer, announcement banner | Correct at 360, 768, 1024 and 1440px |
| 2.4 | Hero with "Open today / Closed now" badge | Badge states tested |
| 2.5 | Month calendar, mobile week strip, legend, skeletons | Keyboard usable; status never color alone |
| 2.6 | Time slot picker | Full slots visible but disabled |
| 2.7 | Services, dentist, gallery, payments, contact and map | Content comes from the database |

## M3: Booking flow, Messenger, emails, manage link

| # | Task | Done when |
|---|---|---|
| 3.1 | Booking endpoint: validation, consent, honeypot, rate limits, duplicate warning | Each rejection tested |
| 3.2 | Multi-step booking dialog, full-screen on mobile | Works end to end |
| 3.3 | Success screen, Google Calendar link, .ics file | Times correct in Manila time |
| 3.4 | Messenger handoff with clipboard fallback | All three modes tested |
| 3.5 | Queued, branded emails to patient and clinic; day-before reminder at 6 PM | Mail and scheduler tested |
| 3.6 | Signed manage link with cancellation cutoff | Cutoff and tampered links tested |
| 3.7 | `SmsChannel` interface with a no-op driver | Configured through `.env` |
| 3.8 | One browser end-to-end booking test | Passes |

## M4: Admin panel

| # | Task | Done when |
|---|---|---|
| 4.1 | Admin shell, roles, policies | Staff blocked from settings, tested |
| 4.2 | Dashboard | Figures match seeded data |
| 4.3 | Bookings: filters, search, status actions, CSV export | Each action tested |
| 4.4 | Manual booking with over-capacity warning | Override and logging tested |
| 4.5 | Reschedule and calendar view with drag | Capacity re-checked on move |
| 4.6 | Weekly hours, date overrides, bulk month editor, month image export | Affected bookings listed before saving |
| 4.7 | Doctors, services, patients, users, gallery | Tested |
| 4.8 | Settings and activity log | Every booking change logged |

## M5: Polish and release

| # | Task | Done when |
|---|---|---|
| 5.1 | Favicons, manifest, link preview image, report and PDF headers | Checked in a browser and a PDF |
| 5.2 | Meta tags, `Dentist` JSON-LD, sitemap | Structured data valid |
| 5.3 | Accessibility pass | WCAG AA contrast and keyboard checks |
| 5.4 | Performance pass | Lighthouse mobile at 90 or above |
| 5.5 | Security and overbooking review of the whole codebase | Findings fixed |
| 5.6 | README and deployment guide | Fresh install works from the README |

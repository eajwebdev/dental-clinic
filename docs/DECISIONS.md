# Decisions

| Topic | Decision | Why |
|---|---|---|
| Framework | Laravel 12, Inertia 2, React 19, on PHP 8.2 | PHP 8.2 was requested (the XAMPP version). Laravel 13 needs a newer PHP, so this uses Laravel 12 |
| Database | MySQL driver, database `db_clinic`. The development server is MariaDB 10.4 (XAMPP) | Owner's choice. No MySQL 8-only features are used |
| Test database | SQLite in memory, plus `db_clinic_test` for the concurrency test | SQLite has no row locks, so it can't prove overbooking is prevented |
| Half days | A half day closes the whole clinic for the other half | The spec stores one set of hours per date |
| Sunday, Dec 13, 2026 | Special morning opening with Doc Aimee | Listed in the posted schedule although Sundays are normally closed |
| Override type `regular` | Added to the spec's list | Changes only the doctors, max or note and keeps normal hours, as on Dec 17-30 |
| What counts toward capacity | Every booking except cancelled ones | Marking morning patients completed must not reopen spots that afternoon |
| Service duration | Informational; each booking takes one slot | Simplest start. Long treatments can overlap the next patient |
| Patients per slot | Does not change with the number of doctors in | A date can have its own daily max |
| `daily_capacities` | Locking row and reference counter; no stored booking count | A stored count can drift from the real bookings |
| "X slots left" | Lower of the daily remainder and the open spots in bookable slots | Never promises more than can be booked |
| Staff bookings | Can pass a full day or slot after a warning, but not a closed day or a time outside hours | Closing a day should be reliable |
| Reference number | `ADC-` + appointment date + daily sequence; unchanged if rescheduled | Matches the spec's example |
| Cancellation cutoff | 24 hours, editable | The spec leaves it as "X hours" |

## Added while building

| Topic | Decision | Reason |
|---|---|---|
| Online booking limit | 5 an hour for each phone number and each connection | Stops one person from filling a day |
| Rescheduling | Staff only; patients cancel or call | The spec gives patients only a cancel link |
| Schedule changes | Never cancel bookings; staff see the affected patients first | Someone must call those patients |
| Schedule edits and bookings | Both take the same date lock (`DateLock`) | A day cannot close while someone is booking it |
| Cancelled bookings | Cannot be reopened; add a new one | Another patient may have the spot |
| SVG favicon | Built but not linked | The thin gold tooth is hard to see on a light browser tab |
| Page URLs in the browser | Ziggy removed | It listed every admin address in the public page |
| Payments | Staff record what was paid at the clinic, in whole pesos; nothing is charged online | Added on request. The spec rules out online payment |
| Wrong payments | An admin voids them; they are never deleted | The day's money can always be explained |
| Sales page | Admins only; staff can still record payments | Income is the owner's business |
| Employees | Their own list, separate from logins | Assistants who clock in may have no account |
| Face recognition | Runs in the browser (face-api, models in `public/models/face`); the server compares the 128-number fingerprint | Works on any tablet or phone with no paid service; enrolled fingerprints never leave the server |
| Clock in or out | The first scan of the day is "in", the next "out", and so on; a second scan within a minute is ignored | One button, no menu for staff to get wrong |
| Proof of a clock-in | A small photo is kept with every scan, on the private disk; admins see it on the time sheet | A printed photo can fool face matching, so an admin can check |
| Location check | Off by default; when on, scans farther than the set distance from the clinic are refused | Requested as a setting. Phone GPS can be 10 to 50 m off, so the default is 150 m |
| Attendance access | Any account can use the time clock; only admins see the time sheet, faces and photos | Like Sales |
| Wrong clock-ins | Voided, never deleted; admins add missed times with a reason | The time sheet can always be explained |
| Expenses | Admins only, whole pesos, optional receipt photo or PDF kept privately | Same as sales; net = sales minus expenses |
| Inventory | Staff record stock used or received; admins add items. The count changes only through movements, each with a reason | Shows who used what; no silent edits |

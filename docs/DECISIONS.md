# Decisions

| Topic | Decision | Why |
|---|---|---|
| Framework | Laravel 13, Inertia 2, React 19, on PHP 8.4 | Matches the spec; Laravel 13 needs PHP 8.3+ |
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

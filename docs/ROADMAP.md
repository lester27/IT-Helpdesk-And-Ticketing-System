# Roadmap (4 weeks)

Start: **Sat Nov 14, 2026** · Code freeze: **Fri Dec 11** · Deadline: **~Sun Dec 13** (2-day buffer)

```mermaid
flowchart LR
    W1["Week 1<br/>Nov 14–20<br/>Foundation"] --> W2["Week 2<br/>Nov 21–27<br/>Core CRUD"]
    W2 --> W3["Week 3<br/>Nov 28–Dec 4<br/>Workflow + Reports"]
    W3 --> W4["Week 4<br/>Dec 5–11<br/>Test + Polish"]
    W4 --> D["Dec 12–13<br/>Buffer + Submit"]
```

## Week 1: Foundation (Nov 14–20)
**Goal:** everyone can run the app locally and log in.

- [x] Everyone: install XAMPP, clone, import SQL, open the site (**by Nov 15**)
- [x] DB: review `01_schema.sql` against the paper, test trigger + view in phpMyAdmin
- [x] Auth: working login/logout, `attempt_login()`, role redirects
- [x] UI: navbar and layout finalized, dashboard skeleton per role
- [x] Each owner: read your stub files, ask questions early

**Milestone M1:** all 3 roles can log in and see their own navbar.

## Week 2: Core CRUD (Nov 21–27)
**Goal:** all read/create screens work.

- [x] Tickets: list (filtered by role), create, detail view with timeline
- [x] Equipment: list, create/edit, detail
- [x] Users: list, create/edit, activate/deactivate; departments page
- [x] Skills: technician skills page
- [x] DB: R1–R5 queries verified with seed data, screenshots for paper

**Milestone M2:** an employee can file a ticket and an admin can see it.

## Week 3: Workflow + Reports (Nov 28–Dec 4)
**Goal:** business rules BR16–BR19 enforced, reports done.

- [x] Tickets: comments, status changes (BR16, BR18), assignment (BR17)
- [x] Equipment: retired rules (BR19)
- [x] Reports page (SLA, workload, recurring, slow tickets)
- [x] Dashboards filled with real numbers
- [x] DB (optional DBA extras): limited-privilege app user, backup/restore script

**Milestone M3:** feature complete. Full ticket life cycle works end to end.

## Week 4: Test + Polish (Dec 5–11)
- [ ] Everyone tests someone else's module using [PAGES.md](PAGES.md) as a checklist
- [ ] Try to break the rules (reopen a resolved ticket, assign an unqualified tech, etc.)
- [x] UI consistency pass (badges, spacing, empty states)
- [ ] Screenshots + system chapter for the paper
- [ ] Demo script and rehearsal

**Milestone M4 (Dec 11):** code freeze, tag `v1.0`.

## Weekly rhythm
- **Monday:** 15-min sync (what's done, what's blocked)
- **Thursday:** PRs for the week should be open
- **Sunday:** lead merges, everyone pulls `main`


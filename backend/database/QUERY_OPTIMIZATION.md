# Task 3 — Database Design & Query Optimization

Covers the schema behind the Task Manager, the queries the app actually runs, and the indexing decisions behind them, with real `EXPLAIN` evidence (MariaDB 10.4, via `backend/database/migrations`).

## 1. Schema

```mermaid
erDiagram
    tbl_users ||--o{ tbl_tasks : owns
    tbl_users ||--o{ tbl_password_resets : requests
    tbl_users ||--o{ tbl_logs : "performs (as admin)"
    tbl_users {
        bigint id PK
        varchar name
        varchar email UK
        varchar phone
        varchar password
        enum user_type "admin | user"
        enum status "active | inactive"
        bigint created_by FK
        bigint updated_by FK
    }
    tbl_tasks {
        bigint id PK
        varchar task_title
        text task_description
        enum status "todo | in-progress | done"
        enum priority "low | medium | high"
        date due_date
        bigint owner_id FK
        bigint created_by FK
        bigint updated_by FK
    }
    tbl_password_resets {
        bigint id PK
        bigint user_id FK
        char token_hash "sha256, 64 chars"
        timestamp expires_at
    }
    tbl_logs {
        bigint id PK
        bigint admin_id FK
        varchar action_type
        varchar target_table
        bigint target_id
        json json_dump
    }
```

Full DDL lives in `backend/database/migrations/` (one file per table, run via `php migrate.php up`). Key relational decisions:

- **`tbl_tasks.owner_id`** is `NOT NULL` with `ON DELETE CASCADE` — a task can't exist without an owner, and deleting a user cleans up their tasks rather than leaving orphans.
- **`created_by` / `updated_by`** on `tbl_users` and `tbl_tasks` are nullable, self-referencing FKs (`ON DELETE SET NULL`) — they record which admin created/edited a record (audit trail) without blocking user deletion.
- **`tbl_password_resets.user_id`** cascades on delete — stale reset tokens shouldn't outlive the account.
- **`tbl_logs.admin_id`** is `SET NULL` on delete — log history is kept even if the admin account is later removed.
- Enums (`status`, `priority`, `user_type`) are used instead of free-text or a lookup table — the assessment's fixed, small value sets (2–3 options each) don't justify a normalized `roles`/`statuses` table; enums give the same integrity guarantee (invalid values rejected at the DB layer) with no extra joins.

## 2. Queries the app actually uses

These are the exact queries issued by `Task.php` / `User.php` (see `backend/src/Models/`), not hypothetical ones.

### Query A — a user's own tasks, filtered by status (paginated)

```sql
SELECT * FROM tbl_tasks
WHERE owner_id = ? AND status = ?
ORDER BY id DESC
LIMIT ? OFFSET ?;
```
Used by `GET /api/tasks` for a regular user. Backed by `idx_tasks_owner_status (owner_id, status)`.

**EXPLAIN** (`owner_id = 8`, `status = 'todo'`, against a seeded 6,000-row / 40-user dataset — see §4):
```
id  select_type  table      type  possible_keys           key                     key_len  ref           rows  Extra
1   SIMPLE       tbl_tasks  ref   idx_tasks_owner_status   idx_tasks_owner_status  9        const,const   51    Using where
```
`type: ref` on the composite index — MySQL jumps straight to the matching `(owner_id, status)` slice instead of scanning the table. This is the highest-traffic query in the app (every task list view for non-admins), so it's the one most worth a dedicated composite index.

### Query B — admin's view of all tasks by status, with owner info (paginated)

```sql
SELECT t.*, u.name AS owner_name, u.email AS owner_email
FROM tbl_tasks t
INNER JOIN tbl_users u ON u.id = t.owner_id
WHERE t.status = ?
ORDER BY t.id DESC
LIMIT ? OFFSET ?;
```
Used by `GET /api/tasks` for an admin. This one is more interesting: `idx_tasks_owner_status` has `owner_id` as its *leading* column, and this query has no `owner_id` predicate — under the leftmost-prefix rule, a composite `(owner_id, status)` index cannot be used to filter on `status` alone. See §4 for the before/after evidence and what was done about it.

### Query C — task counts per user (admin user list)

```sql
SELECT u.id, u.name, u.email, u.phone, u.user_type, u.status,
       u.created_at, u.updated_at, COUNT(t.id) AS task_count
FROM tbl_users u
LEFT JOIN tbl_tasks t ON t.owner_id = u.id
GROUP BY u.id, u.name, u.email, u.phone, u.user_type, u.status, u.created_at, u.updated_at
ORDER BY u.id DESC
LIMIT ? OFFSET ?;
```
Used by `GET /api/users` (admin-only).

**EXPLAIN**:
```
id  select_type  table      type  possible_keys  key                     key_len  ref                     rows  Extra
1   SIMPLE       u          ALL   NULL           NULL                    NULL     NULL                    47    Using temporary; Using filesort
1   SIMPLE       t          ref   idx_tasks_owner_status  idx_tasks_owner_status  8   task_manager.u.id    1     Using index
```
`u` is scanned fully (it's the driving table for a `GROUP BY` over *all* users — there's no `WHERE` to narrow it, so a full scan is correct, not a missed index), and for each user the join into `t` uses `idx_tasks_owner_status` on `owner_id` (`type: ref`, 1 row estimate) — the composite index's leading column already covers this join efficiently. `Using temporary; Using filesort` here is inherent to `GROUP BY` + `ORDER BY` on non-indexed aggregate output, not something a task index can remove.

## 3. Indexes and why

| Index | Table | Columns | Used by |
|---|---|---|---|
| `PRIMARY` | `tbl_users` | `id` | joins, lookups |
| `uq_users_email` | `tbl_users` | `email` (unique) | login (`findByEmail`), register's duplicate-email check |
| `idx_users_type` | `tbl_users` | `user_type` | role-based UI/reporting |
| `idx_tasks_owner_status` | `tbl_tasks` | `owner_id, status` (composite) | Query A directly; Query B/C via join on `owner_id` (leftmost prefix) |
| `idx_tasks_due_date` | `tbl_tasks` | `due_date` | sorting/filtering by deadline (planned; not yet exposed via API) |
| `idx_tasks_status` | `tbl_tasks` | `status` | Query B — added after EXPLAIN showed the composite index doesn't cover a status-only filter (see §4) |
| `idx_password_resets_token` | `tbl_password_resets` | `token_hash` | reset-password lookup |
| `idx_logs_admin`, `idx_logs_action`, `idx_logs_target` | `tbl_logs` | — | admin audit queries |

`owner_id` and `admin_id` FK columns don't get their own separate index — InnoDB requires an index on the FK column, but they're already covered as the leading column of an existing composite index (`idx_tasks_owner_status`) or a dedicated single-column index (`idx_logs_admin`), so no redundant index was added.

## 4. Finding and fixing a real gap: Query B

To get a plan worth analyzing, `tbl_tasks`/`tbl_users` were temporarily bulk-seeded to 6,000 tasks / 47 users (`backend/database/seeders/seed_demo_data.php seed`, cleaned up afterward with `... clean` — the app's real data was untouched throughout; see git history for before/after row counts).

**Before adding any new index**, `EXPLAIN` on Query B:
```
id  select_type  table  type  possible_keys  key                     key_len  ref                    rows  Extra
1   SIMPLE       u      ALL   PRIMARY        NULL                    NULL     NULL                   47    Using temporary; Using filesort
1   SIMPLE       t      ref   idx_tasks_owner_status  idx_tasks_owner_status  9   task_manager.u.id,const  1  Using index condition
```
MariaDB's optimizer flipped the join order: it drives from `tbl_users` (only 47 rows, cheap to scan fully) and, for each user, probes `tbl_tasks` via `idx_tasks_owner_status` using `(owner_id = <that user>, status = 'todo')` — which *is* a good use of the existing composite index, just not in the join order the SQL suggests. This plan is only cheap because the user count is small; it degrades as the user table grows, since the driving scan is `O(users)` regardless of how selective the status filter is.

Added `idx_tasks_status (status)` (migration `2026_08_02_000002_add_status_index_to_tasks_table.php`) and re-checked. Left to its own cost-based judgement, the optimizer *still* preferred the users-driven plan above (reasonable at this scale — 47 nested-loop probes beats scanning ~1,962 status-matching rows). Forcing the planner to use the new index instead (`FORCE INDEX (idx_tasks_status)`) shows what it buys once the table is large enough for the optimizer to prefer it on its own:
```
id  select_type  table  type   possible_keys      key              key_len  ref    rows  Extra
1   SIMPLE       t      ref    idx_tasks_status    idx_tasks_status 1        const  1962  Using where
1   SIMPLE       u      eq_ref PRIMARY             PRIMARY          8        t.owner_id   1
```
No `Using temporary; Using filesort` at all. InnoDB secondary indexes implicitly append the primary key to every entry, so `idx_tasks_status` is physically ordered `(status, id)` — filtering `status = 'todo'` already returns rows in `id` order, so `ORDER BY t.id DESC LIMIT 10` can read the tail of that index range directly instead of materializing all 1,962 matches into a temp table and sorting them.

**Decision:** keep `idx_tasks_status` in the schema (cheap to maintain, correctness-neutral) so the index is *available* the moment the table grows past the point where the optimizer's own cost model switches to using it — verified above that it does eliminate the temp table/filesort when used. At the current, small data volume the existing users-driven plan is already fine, so no `FORCE INDEX` hint was added to `Task.php`; that's a lever to pull later if `EXPLAIN` on production data shows the optimizer still isn't picking it up once the table is meaningfully large.

## 5. Reproducing this

```bash
cd backend
php database/seeders/seed_demo_data.php seed    # 40 users, 6,000 tasks
mysql -u root task_manager -e "EXPLAIN <query>;"
php database/seeders/seed_demo_data.php clean    # removes only the demo.*@demo.test rows
```

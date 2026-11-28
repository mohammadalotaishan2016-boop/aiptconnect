# acc_transactions: mark workflow fully approved (`role_ranks`)

Table: `acc_transactions`  
Column updated: `role_ranks` (JSON text)

A transaction is fully approved only when every step has `"status": "T"`.

Example value:

```json
[{"role_id":2,"rank":1,"status":"F"},{"role_id":18,"rank":2,"status":"T"}]
```

These scripts change remaining `"F"` values to `"T"` on **live transactions only**. They do not change action types (`actions_type_transactions`).

MariaDB 10.4 has no `JSON_TABLE`, so the update uses `REPLACE` on the JSON text.

Always run the **preview SELECT** first, then the **UPDATE** inside `START TRANSACTION`. Use `ROLLBACK` if the result looks wrong.

---

## Query 1 — billed and has an invoice number

### Problem

Some older rows already have:

- `has_bills = 1`
- a real invoice number in `InvoiceNo`

but `role_ranks` still contains `"status": "F"`. They stay pending in approval queues and reports even though they were billed and invoiced.

Empty `InvoiceNo` and the placeholder `0` are **not** invoices and are excluded.

### Preview

```sql
SELECT id, InvoiceNo, bill_status, role_ranks
FROM acc_transactions
WHERE has_bills = 1
  AND InvoiceNo IS NOT NULL
  AND TRIM(InvoiceNo) <> ''
  AND TRIM(InvoiceNo) NOT IN ('0', 'null', 'NULL');
```

### Update

```sql
START TRANSACTION;

UPDATE acc_transactions
SET role_ranks = REPLACE(
      REPLACE(role_ranks, '"status": "F"', '"status":"T"'),
      '"status":"F"',
      '"status":"T"'
    )
WHERE has_bills = 1
  AND InvoiceNo IS NOT NULL
  AND TRIM(InvoiceNo) <> ''
  AND TRIM(InvoiceNo) NOT IN ('0', 'null', 'NULL')
  AND role_ranks IS NOT NULL
  AND role_ranks <> ''
  AND (
       role_ranks LIKE '%"status":"F"%'
    OR role_ranks LIKE '%"status": "F"%'
  );

SELECT id, InvoiceNo, role_ranks
FROM acc_transactions
WHERE has_bills = 1
  AND InvoiceNo IS NOT NULL
  AND TRIM(InvoiceNo) <> ''
  AND TRIM(InvoiceNo) NOT IN ('0', 'null', 'NULL');

COMMIT;
-- ROLLBACK;
```

---

## Query 2 — `approval_date` is not null

### Problem

`approval_date` is set when TM/Litigation already signed off. Some of those rows still have `"status": "F"` in `role_ranks` (a later workflow role was added, or a View-Only step is still `F`).

Approval queues still treat them as pending even though `approval_date` is filled.

This script sets every `role_ranks` step to `"T"` when `approval_date IS NOT NULL`.

### Preview

```sql
SELECT id, approval_date, InvoiceNo, role_ranks
FROM acc_transactions
WHERE approval_date IS NOT NULL
  AND role_ranks IS NOT NULL
  AND role_ranks <> ''
  AND (
       role_ranks LIKE '%"status":"F"%'
    OR role_ranks LIKE '%"status": "F"%'
  );
```

### Update

```sql
START TRANSACTION;

UPDATE acc_transactions
SET role_ranks = REPLACE(
      REPLACE(role_ranks, '"status": "F"', '"status":"T"'),
      '"status":"F"',
      '"status":"T"'
    )
WHERE approval_date IS NOT NULL
  AND role_ranks IS NOT NULL
  AND role_ranks <> ''
  AND (
       role_ranks LIKE '%"status":"F"%'
    OR role_ranks LIKE '%"status": "F"%'
  );

SELECT id, approval_date, role_ranks
FROM acc_transactions
WHERE approval_date IS NOT NULL
  AND (
       role_ranks LIKE '%"status":"F"%'
    OR role_ranks LIKE '%"status": "F"%'
  );
-- After a successful update this SELECT should return no rows.

COMMIT;
-- ROLLBACK;
```

---

## Notes

- Every remaining `"status":"F"` on matched rows becomes `"T"`. A missing `status` key is not added.
- `0000-00-00` is not `NULL`; if it appears in the Query 2 preview, exclude it.
- To also approve billed rows with a blank invoice number, drop the `InvoiceNo` conditions from Query 1.

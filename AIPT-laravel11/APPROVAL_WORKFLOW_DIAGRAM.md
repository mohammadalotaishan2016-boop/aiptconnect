# Visual Approval Workflow Diagrams

## 1. Complete Transaction Lifecycle

```
┌─────────────────────────────────────────────────────────────────────────┐
│                     TRANSACTION CREATION PHASE                          │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  User initiates transaction from:                                      │
│  ┌─────────────┐   ┌─────────────┐   ┌─────────────┐                 │
│  │ Trademark   │   │ Litigation  │   │   Patent    │                 │
│  │   Module    │   │    Module   │   │   Module    │                 │
│  └──────┬──────┘   └──────┬──────┘   └──────┬──────┘                 │
│         │                  │                  │                        │
│         └──────────────────┼──────────────────┘                        │
│                            ▼                                           │
│              AccTransactionController::create()                         │
│                            │                                           │
│                            ├─► Detect source via HTTP referer          │
│                            ├─► Load related data                       │
│                            ├─► Check GCC country rules                 │
│                            └─► Check transaction limits                │
│                            ▼                                           │
│                   Show creation form                                   │
│                            │                                           │
│                    User fills form                                     │
│                            │                                           │
│                            ▼                                           │
│              AccTransactionController::store()                          │
│                            │                                           │
│                            ├─► Get ActionsTypeTransaction template     │
│                            │    (defines approval chain)               │
│                            │                                           │
│                            ├─► Initialize role_ranks:                  │
│                            │    [                                      │
│                            │      {role_id: 2, rank: 1, status: 'F'}, │
│                            │      {role_id: 4, rank: 2, status: 'F'}, │
│                            │      {role_id: 5, rank: 3, status: 'F'}  │
│                            │    ]                                      │
│                            │                                           │
│                            ├─► Create AccTransaction record            │
│                            ├─► Create initial comments                 │
│                            └─► Redirect to source module               │
└─────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────┐
│                       APPROVAL WORKFLOW PHASE                           │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  Step 1: Finance Manager (Role ID 2)                                   │
│  ┌───────────────────────────────────────────────────────────┐         │
│  │ User logs in with role_id = 2                             │         │
│  │          ▼                                                 │         │
│  │ getPendingTransactionsForRole()                           │         │
│  │          │                                                 │         │
│  │          ├─► Filter: role_id 2 in approval chain?  ✅     │         │
│  │          ├─► Previous roles approved? N/A (first role) ✅ │         │
│  │          ├─► Current role approved? NO ✅                 │         │
│  │          └─► SHOW TRANSACTION                             │         │
│  │                                                            │         │
│  │ User clicks "Approve"                                     │         │
│  │          ▼                                                 │         │
│  │ update() method called                                    │         │
│  │          │                                                 │         │
│  │          ├─► Find role_id 2 in role_ranks                 │         │
│  │          ├─► Set status = 'T' (approved)                  │         │
│  │          ├─► Update transaction                           │         │
│  │          ├─► Create approval comment                      │         │
│  │          └─► Send notifications (if enabled)              │         │
│  └───────────────────────────────────────────────────────────┘         │
│                                                                         │
│  Role_ranks now: [                                                     │
│    {role_id: 2, rank: 1, status: 'T'}, ✅ APPROVED                    │
│    {role_id: 4, rank: 2, status: 'F'},                                │
│    {role_id: 5, rank: 3, status: 'F'}                                 │
│  ]                                                                     │
│                                                                         │
│  Step 2: Department Head (Role ID 4)                                   │
│  ┌───────────────────────────────────────────────────────────┐         │
│  │ User logs in with role_id = 4                             │         │
│  │          ▼                                                 │         │
│  │ getPendingTransactionsForRole()                           │         │
│  │          │                                                 │         │
│  │          ├─► Filter: role_id 4 in approval chain?  ✅     │         │
│  │          ├─► Previous roles approved?                     │         │
│  │          │    - Role 2: status = 'T' ✅                   │         │
│  │          ├─► Current role approved? NO ✅                 │         │
│  │          └─► SHOW TRANSACTION                             │         │
│  │                                                            │         │
│  │ User approves                                             │         │
│  │          ▼                                                 │         │
│  │ Role_ranks updated:                                       │         │
│  │ [                                                          │         │
│  │   {role_id: 2, rank: 1, status: 'T'}, ✅                 │         │
│  │   {role_id: 4, rank: 2, status: 'T'}, ✅ APPROVED        │         │
│  │   {role_id: 5, rank: 3, status: 'F'}                     │         │
│  │ ]                                                          │         │
│  └───────────────────────────────────────────────────────────┘         │
│                                                                         │
│  Step 3: CFO (Role ID 5) - FINAL APPROVAL                             │
│  ┌───────────────────────────────────────────────────────────┐         │
│  │ User logs in with role_id = 5                             │         │
│  │          ▼                                                 │         │
│  │ getPendingTransactionsForRole()                           │         │
│  │          │                                                 │         │
│  │          ├─► Filter: role_id 5 in approval chain?  ✅     │         │
│  │          ├─► Previous roles approved?                     │         │
│  │          │    - Role 2: status = 'T' ✅                   │         │
│  │          │    - Role 4: status = 'T' ✅                   │         │
│  │          ├─► Current role approved? NO ✅                 │         │
│  │          └─► SHOW TRANSACTION                             │         │
│  │                                                            │         │
│  │ User approves (final approval!)                           │         │
│  │          ▼                                                 │         │
│  │ Role_ranks updated:                                       │         │
│  │ [                                                          │         │
│  │   {role_id: 2, rank: 1, status: 'T'}, ✅                 │         │
│  │   {role_id: 4, rank: 2, status: 'T'}, ✅                 │         │
│  │   {role_id: 5, rank: 3, status: 'T'}  ✅ FULLY APPROVED  │         │
│  │ ]                                                          │         │
│  └───────────────────────────────────────────────────────────┘         │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────┐
│                          BILLING PHASE                                  │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  Accounting team processes invoice                                      │
│           ▼                                                             │
│  toggleHasBill(transaction_id, has_bills: true)                        │
│           │                                                             │
│           ├─► Update has_bills = TRUE                                  │
│           ├─► Set InvoiceNo = "INV-2025-001234"                        │
│           ├─► Create audit comment                                     │
│           └─► Log action                                               │
│                                                                         │
│  Transaction now complete! ✅                                           │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

## 2. User Role View Logic

```
┌────────────────────────────────────────────────────────────────────────┐
│                    WHAT DOES EACH USER SEE?                            │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│  Transaction State:                                                    │
│  [Role 2: ✅ Approved] → [Role 4: ⏳ Pending] → [Role 5: ⏸️ Not Yet] │
│                                                                        │
│  ┌──────────────────────────────────────────────────────────┐         │
│  │ User with Role 2 (Finance Manager) - ALREADY APPROVED    │         │
│  ├──────────────────────────────────────────────────────────┤         │
│  │ Pending for Role:    0 transactions                      │         │
│  │ (Can't see this transaction - already approved)          │         │
│  │                                                           │         │
│  │ Waiting for Others:  1 transaction ✅                    │         │
│  │ Shows: "Waiting for Department Head approval"            │         │
│  │ Status: Read-only view, can add comments                 │         │
│  └──────────────────────────────────────────────────────────┘         │
│                                                                        │
│  ┌──────────────────────────────────────────────────────────┐         │
│  │ User with Role 4 (Department Head) - CURRENT APPROVER    │         │
│  ├──────────────────────────────────────────────────────────┤         │
│  │ Pending for Role:    1 transaction ✅                    │         │
│  │ Shows: "Your approval is required"                       │         │
│  │ Actions: [Approve] [Reject] buttons enabled              │         │
│  │                                                           │         │
│  │ Waiting for Others:  0 transactions                      │         │
│  └──────────────────────────────────────────────────────────┘         │
│                                                                        │
│  ┌──────────────────────────────────────────────────────────┐         │
│  │ User with Role 5 (CFO) - WAITING FOR PREVIOUS            │         │
│  ├──────────────────────────────────────────────────────────┤         │
│  │ Pending for Role:    0 transactions                      │         │
│  │ (Can't see - previous role hasn't approved yet)          │         │
│  │                                                           │         │
│  │ Waiting for Others:  0 transactions                      │         │
│  │ (Not visible until Role 4 approves)                      │         │
│  └──────────────────────────────────────────────────────────┘         │
│                                                                        │
│  ┌──────────────────────────────────────────────────────────┐         │
│  │ User with Role 6 (Other Department) - NOT IN CHAIN       │         │
│  ├──────────────────────────────────────────────────────────┤         │
│  │ Pending for Role:    0 transactions                      │         │
│  │ (Not in approval chain for this transaction)             │         │
│  │                                                           │         │
│  │ Waiting for Others:  1 transaction ✅                    │         │
│  │ Shows: "This transaction is being processed"             │         │
│  │ Status: Read-only view only                              │         │
│  └──────────────────────────────────────────────────────────┘         │
│                                                                        │
└────────────────────────────────────────────────────────────────────────┘
```

## 3. GCC Country Business Rules Flow

```
┌─────────────────────────────────────────────────────────────────────────┐
│                      GCC COUNTRY RULES ENGINE                           │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  User creates transaction for Trademark ID 12345                       │
│                    ▼                                                    │
│         Load trademark data                                             │
│                    │                                                    │
│         ┌──────────▼──────────┐                                         │
│         │ Check country_name  │                                         │
│         └──────────┬──────────┘                                         │
│                    │                                                    │
│      ┌─────────────┴─────────────┐                                     │
│      │                           │                                     │
│      ▼ GCC Country                ▼ Non-GCC Country                    │
│  (Saudi Arabia,              (Egypt, USA, UK,                          │
│   Bahrain, UAE)              Jordan, etc.)                             │
│      │                           │                                     │
│      ├─► Rule 1: Transaction Limit                                     │
│      │   Max: 3 transactions     │   Max: 1 transaction                │
│      │                           │                                     │
│      ├─► Check existing count    ├─► Check existing count              │
│      │   SELECT COUNT(*)         │   SELECT COUNT(*)                   │
│      │   WHERE related_id=12345  │   WHERE related_id=12345            │
│      │                           │                                     │
│      ├─► Existing: 1             ├─► Existing: 0                       │
│      │   1 < 3 ✅ ALLOW          │   0 < 1 ✅ ALLOW                    │
│      │                           │                                     │
│      │                           ├─► Existing: 1                       │
│      │                           │   1 >= 1 ❌ BLOCK                   │
│      │                           │   Error: "Transaction already       │
│      │                           │           exists"                   │
│      │                           │                                     │
│      ├─► Rule 2: Invoice Values                                        │
│      │   OPTIONAL ✅             │   REQUIRED ❌                        │
│      │                           │                                     │
│      │   Can submit without:     │   Must provide:                     │
│      │   - value                 │   - value ✅ required               │
│      │   - value_usd             │   - value_usd ✅ required           │
│      │   - exchange_rate         │   - exchange_rate ✅ required       │
│      │   - currency_code         │   - currency_code ✅ required       │
│      │                           │                                     │
│      │   (Values can be added    │   If any missing:                   │
│      │    later during approval) │   Error: "Non-GCC countries must   │
│      │                           │          provide all values"        │
│      │                           │                                     │
│      └─► Create transaction      └─► Create transaction (if valid)     │
│                                                                         │
│  Why GCC countries are different?                                      │
│  ────────────────────────────────                                      │
│  • Multi-stage filing process:                                         │
│    Transaction 1: Filing fee                                           │
│    Transaction 2: Examination fee                                      │
│    Transaction 3: Registration fee                                     │
│                                                                         │
│  • Fees determined at each stage (not known upfront)                   │
│  • Government fee structures change frequently                         │
│  • Different fee schedules for nationals vs foreigners                 │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

## 4. Data Flow Diagram

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         DATA FLOW ARCHITECTURE                          │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  User Request                                                           │
│       │                                                                 │
│       ▼                                                                 │
│  ┌─────────────────────────────────────┐                               │
│  │   AccTransactionController          │                               │
│  │   (3,794 lines - orchestrator)      │                               │
│  └────────────┬────────────────────────┘                               │
│               │                                                         │
│     ┌─────────┼─────────┐                                              │
│     │         │         │                                              │
│     ▼         ▼         ▼                                              │
│  ┌──────┐ ┌──────┐ ┌──────┐                                           │
│  │ TM   │ │ Li   │ │ PT   │  Related Modules                           │
│  │Module│ │Module│ │Module│  (polymorphic)                             │
│  └──┬───┘ └──┬───┘ └──┬───┘                                           │
│     │        │        │                                                │
│     └────────┼────────┘                                                │
│              ▼                                                          │
│  ┌─────────────────────────────────┐                                   │
│  │  AccTransaction Model           │                                   │
│  │  + role_ranks (JSON)            │◄─────┐                            │
│  │  + related_table                │      │                            │
│  │  + related_id                   │      │                            │
│  └────────┬────────────────────────┘      │                            │
│           │                                │                            │
│           ▼                                │                            │
│  ┌─────────────────────────────────┐      │                            │
│  │  Database (MySQL)               │      │                            │
│  │  ├─ acc_transactions            │      │                            │
│  │  ├─ actions_type_transactions   │──────┘ Template                   │
│  │  ├─ acc_transactions_comments   │                                   │
│  │  ├─ trade_mark_tickets          │◄───┐                              │
│  │  ├─ li_cases                    │◄───┤ Polymorphic                  │
│  │  └─ pt_patent_tkts              │◄───┘ Relations                    │
│  └─────────────────────────────────┘                                   │
│                                                                         │
│  Report Generation Flow:                                               │
│  ──────────────────────                                                │
│                                                                         │
│  User applies filters                                                  │
│       │                                                                 │
│       ▼                                                                 │
│  generateReport()                                                       │
│       │                                                                 │
│       ├─► Apply 18 filter types                                        │
│       │                                                                 │
│       ├─► Get paginated transactions (25 per page)                     │
│       │                                                                 │
│       ├─► Batch pre-fetch related data                                 │
│       │   ┌────────────────────────────┐                               │
│       │   │ Single Query Strategy:     │                               │
│       │   │ • Get ALL related IDs      │                               │
│       │   │ • whereIn(ids) queries     │                               │
│       │   │ • keyBy('id') for O(1)     │                               │
│       │   │ • 10-15 queries total      │                               │
│       │   └────────────────────────────┘                               │
│       │                                                                 │
│       ├─► Transform & attach data                                      │
│       │                                                                 │
│       ├─► Calculate summary (30+ metrics)                              │
│       │                                                                 │
│       └─► Return view with data                                        │
│                                                                         │
│  Export Flow:                                                          │
│  ────────────                                                          │
│                                                                         │
│  User clicks "Export"                                                  │
│       │                                                                 │
│       ▼                                                                 │
│  exportReport()                                                         │
│       │                                                                 │
│       ├─► Get filtered transactions (no pagination)                    │
│       │                                                                 │
│       ├─► Create Spreadsheet                                           │
│       │   ├─ Set RTL for Arabic                                        │
│       │   ├─ Set font: Arial Unicode MS                                │
│       │   └─ Set column widths                                         │
│       │                                                                 │
│       ├─► Loop through transactions                                    │
│       │   ├─ Load related data                                         │
│       │   ├─ Clean Arabic text                                         │
│       │   ├─ Apply RTL formatting                                      │
│       │   ├─ Add images (try 7 paths)                                  │
│       │   └─ Write row                                                 │
│       │                                                                 │
│       ├─► Save to temp file                                            │
│       │                                                                 │
│       └─► Stream download & delete temp                                │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

## 5. Permission Matrix

```
┌────────────────────────────────────────────────────────────────────────┐
│                          PERMISSION MATRIX                             │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│                     │View Own│Pending│Waiting│Edit│Approve│Delete│   │
│                     │Trans   │For Me │For    │    │       │      │   │
│                     │        │       │Others │    │       │      │   │
│  ──────────────────────────────────────────────────────────────────   │
│  Creator            │   ✅   │  ❌   │  ✅   │ ✅ │  ❌   │  ❌  │   │
│  (created_by)       │        │       │       │    │       │      │   │
│  ──────────────────────────────────────────────────────────────────   │
│  Role in Chain      │   ✅   │  ✅   │  ✅   │ ✅ │  ✅*  │  ❌  │   │
│  (role in           │        │(their │(after │    │(their │      │   │
│   role_ranks)       │        │turn)  │turn)  │    │turn)  │      │   │
│  ──────────────────────────────────────────────────────────────────   │
│  Role NOT in Chain  │   ❌   │  ❌   │  ✅   │ ✅ │  ❌   │  ❌  │   │
│  (observer)         │        │       │       │(RO)│       │      │   │
│  ──────────────────────────────────────────────────────────────────   │
│  Superadmin         │   ✅   │  ✅   │  ✅   │ ✅ │  ✅   │  ✅  │   │
│  (user_id = 1)      │        │       │       │    │       │      │   │
│  ──────────────────────────────────────────────────────────────────   │
│                                                                        │
│  * Approve: Only when ALL previous roles have approved AND current    │
│            role hasn't approved yet                                   │
│                                                                        │
│  Legend:                                                              │
│  ✅ = Allowed                                                         │
│  ❌ = Denied                                                          │
│  ✅* = Conditional                                                    │
│  (RO) = Read-only                                                     │
│                                                                        │
└────────────────────────────────────────────────────────────────────────┘
```

## 6. State Machine Diagram

```
┌────────────────────────────────────────────────────────────────────────┐
│                    TRANSACTION STATE MACHINE                           │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│                          ┌──────────┐                                 │
│                          │  START   │                                 │
│                          └────┬─────┘                                 │
│                               │                                       │
│                               │ create()                              │
│                               ▼                                       │
│                          ┌──────────┐                                 │
│                          │ CREATED  │                                 │
│                          │          │                                 │
│                          │ role_ranks:                                │
│                          │ [all 'F'] │                                │
│                          └────┬─────┘                                 │
│                               │                                       │
│                               │ First role approves                   │
│                               ▼                                       │
│                      ┌────────────────┐                               │
│                      │ IN_APPROVAL_1  │                               │
│                      │                │                               │
│                      │ role_ranks:    │                               │
│                      │ ['T','F','F']  │                               │
│                      └────────┬───────┘                               │
│                               │                                       │
│                               │ Second role approves                  │
│                               ▼                                       │
│                      ┌────────────────┐                               │
│                      │ IN_APPROVAL_2  │                               │
│                      │                │                               │
│                      │ role_ranks:    │                               │
│                      │ ['T','T','F']  │                               │
│                      └────────┬───────┘                               │
│                               │                                       │
│                               │ Final role approves                   │
│                               ▼                                       │
│                      ┌────────────────┐                               │
│                      │FULLY_APPROVED  │                               │
│                      │                │                               │
│                      │ role_ranks:    │                               │
│                      │ ['T','T','T']  │                               │
│                      └────────┬───────┘                               │
│                               │                                       │
│                               │ toggleHasBill(true)                   │
│                               ▼                                       │
│                          ┌──────────┐                                 │
│                          │INVOICED  │                                 │
│                          │          │                                 │
│                          │has_bills:│                                 │
│                          │  true    │                                 │
│                          └──────────┘                                 │
│                                                                        │
│  Alternate Path (Rejection - not fully implemented):                  │
│                                                                        │
│  ┌──────────┐     Any role rejects      ┌──────────┐                 │
│  │  ANY     │─────────────────────────► │ REJECTED │                 │
│  │  STATE   │                            │          │                 │
│  └──────────┘                            └──────────┘                 │
│                                                                        │
│  State Transitions:                                                   │
│  ──────────────────                                                   │
│  • CREATED → IN_APPROVAL_N: Role approves (update())                  │
│  • IN_APPROVAL_N → FULLY_APPROVED: Last role approves                 │
│  • FULLY_APPROVED → INVOICED: Bill issued (toggleHasBill())           │
│  • ANY_STATE → REJECTED: Role rejects (not implemented)               │
│  • ANY_STATE → DELETED: Superadmin deletes (destroy())                │
│                                                                        │
└────────────────────────────────────────────────────────────────────────┘
```

## 7. Module Integration Map

```
┌────────────────────────────────────────────────────────────────────────┐
│                     MODULE INTEGRATION MAP                             │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│  ┌──────────────────────────────────────────────────────────────┐    │
│  │             TRADEMARK MODULE (Department ID: 2)              │    │
│  ├──────────────────────────────────────────────────────────────┤    │
│  │ Tables:                                                       │    │
│  │  • trade_mark_tickets                                        │    │
│  │  • countries                                                 │    │
│  │  • procedures                                                │    │
│  │  • applicants                                                │    │
│  │  • clients                                                   │    │
│  │  • associates                                                │    │
│  │  • methodes                                                  │    │
│  │                                                               │    │
│  │ Detection:                                                   │    │
│  │  • URL: trademarkstkts/show/{id}                            │    │
│  │  • Param: from_trademark=true                               │    │
│  │                                                               │    │
│  │ Transaction Table Prefix: (none)                             │    │
│  │  • type = 'clients' or 'associates'                         │    │
│  │                                                               │    │
│  │ Special Rules:                                               │    │
│  │  • GCC countries: max 3 transactions                         │    │
│  │  • Non-GCC: max 1 transaction                                │    │
│  │  • Non-GCC: all invoice values required                      │    │
│  └──────────────────────────────────────────────────────────────┘    │
│                              │                                        │
│                              ├─► Creates acc_transaction              │
│                              │    with related_table='trade_mark_     │
│                              │    tickets'                            │
│                              ▼                                        │
│  ┌──────────────────────────────────────────────────────────────┐    │
│  │            LITIGATION MODULE (Department ID: 8)              │    │
│  ├──────────────────────────────────────────────────────────────┤    │
│  │ Tables:                                                       │    │
│  │  • li_cases                                                  │    │
│  │  • li_countries                                              │    │
│  │  • li_procedures                                             │    │
│  │  • li_clients                                                │    │
│  │  • li_associates                                             │    │
│  │  • li_methodes                                               │    │
│  │  • li_cases_ids (links to trademarks)                       │    │
│  │                                                               │    │
│  │ Detection:                                                   │    │
│  │  • URL: litigation/cases/edit/{id}                          │    │
│  │  • Param: from_litigation=true                              │    │
│  │                                                               │    │
│  │ Transaction Table Prefix: li_                                │    │
│  │  • type = 'li_clients' or 'li_associates'                   │    │
│  │                                                               │    │
│  │ Special Rules:                                               │    │
│  │  • Same GCC rules as trademarks                              │    │
│  │  • May link to existing trademark via li_cases_ids          │    │
│  └──────────────────────────────────────────────────────────────┘    │
│                              │                                        │
│                              ├─► Creates acc_transaction              │
│                              │    with related_table='li_cases'       │
│                              ▼                                        │
│  ┌──────────────────────────────────────────────────────────────┐    │
│  │              PATENT MODULE (Department ID: 2)                │    │
│  ├──────────────────────────────────────────────────────────────┤    │
│  │ Tables:                                                       │    │
│  │  • pt_patent_tkts                                            │    │
│  │  • countries (shared with trademarks)                        │    │
│  │  • pt_procedures                                             │    │
│  │  • clients (shared with trademarks)                          │    │
│  │  • associates (shared with trademarks)                       │    │
│  │                                                               │    │
│  │ Detection:                                                   │    │
│  │  • URL: patents/applications/edit/{id}                      │    │
│  │  • Param: from_patent=true                                  │    │
│  │                                                               │    │
│  │ Transaction Table Prefix: pt_                                │    │
│  │  • type = 'pt_clients' or 'pt_associates'                   │    │
│  │                                                               │    │
│  │ Special Rules:                                               │    │
│  │  • Same GCC rules as trademarks                              │    │
│  └──────────────────────────────────────────────────────────────┘    │
│                              │                                        │
│                              └─► Creates acc_transaction              │
│                                   with related_table='pt_patent_tkts' │
│                                                                        │
│                              ▼                                        │
│  ┌──────────────────────────────────────────────────────────────┐    │
│  │          ACCOUNTING TRANSACTIONS (Central Hub)               │    │
│  ├──────────────────────────────────────────────────────────────┤    │
│  │ Table: acc_transactions                                       │    │
│  │                                                               │    │
│  │ Polymorphic Fields:                                          │    │
│  │  • related_table: Which module?                              │    │
│  │  • related_id: Which record in that module?                  │    │
│  │                                                               │    │
│  │ Approval Workflow:                                           │    │
│  │  • role_ranks: Sequential approval chain                     │    │
│  │  • Defined by actions_type_transactions                      │    │
│  │                                                               │    │
│  │ Views:                                                        │    │
│  │  • index: Polymorphic listing                                │    │
│  │  • related-transactions: Module-specific                     │    │
│  │  • role-dashboard: Role-based approvals                      │    │
│  │  • transactions: Advanced reporting                          │    │
│  └──────────────────────────────────────────────────────────────┘    │
│                                                                        │
└────────────────────────────────────────────────────────────────────────┘
```

---

**Document**: Visual Workflow Diagrams  
**Version**: 1.0  
**Diagrams**: 7 comprehensive visualizations  
**Purpose**: Visual representation of system architecture and workflows


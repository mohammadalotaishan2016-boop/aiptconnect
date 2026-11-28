# 🏗️ Patent Module - System Architecture Diagram

## 📊 **High-Level Architecture**

```
┌─────────────────────────────────────────────────────────────────────────┐
│                           PATENT MODULE SYSTEM                           │
│                         (Modular Laravel System)                         │
└─────────────────────────────────────────────────────────────────────────┘
                                     │
        ┌────────────────────────────┼────────────────────────────┐
        │                            │                            │
        ▼                            ▼                            ▼
┌──────────────┐            ┌──────────────┐            ┌──────────────┐
│  Web Layer   │            │ API Layer    │            │  Service     │
│  (Routes)    │            │  (AJAX)      │            │  Layer       │
└──────────────┘            └──────────────┘            └──────────────┘
        │                            │                            │
        └────────────────────────────┼────────────────────────────┘
                                     ▼
                        ┌─────────────────────────┐
                        │   Controller Layer      │
                        │  (22 Controllers)       │
                        └─────────────────────────┘
                                     │
                ┌────────────────────┼────────────────────┐
                ▼                    ▼                    ▼
        ┌──────────────┐    ┌──────────────┐    ┌──────────────┐
        │   Business   │    │   Model      │    │   View       │
        │   Services   │    │   Layer      │    │   Layer      │
        │   (3 Svc)    │    │  (17 Models) │    │  (Blade)     │
        └──────────────┘    └──────────────┘    └──────────────┘
                                     │
                                     ▼
                        ┌─────────────────────────┐
                        │   Database Layer        │
                        │   (38 Tables)           │
                        └─────────────────────────┘
```

---

## 🗂️ **Database Entity Relationship Diagram**

### **Core Entities**

```
┌──────────────────────────────────────────────────────────────────────────┐
│                          MAIN TICKET ENTITIES                            │
└──────────────────────────────────────────────────────────────────────────┘

    ┌─────────────────┐      ┌─────────────────┐      ┌─────────────────┐
    │ pt_patent_tkts  │      │ pt_design_tkts  │      │pt_copyright_tkts│
    │─────────────────│      │─────────────────│      │─────────────────│
    │ id              │      │ id              │      │ id              │
    │ aipt_ref (UQ)   │      │ aipt_ref (UQ)   │      │ aipt_ref (UQ)   │
    │ application_    │      │ application_    │      │ application_    │
    │   status        │      │   status        │      │   status        │
    │ service_type_id │      │ service_type_id │      │ service_type_id │
    │ client_ref      │      │ client_ref      │      │ client_ref      │
    │ application_    │      │ application_    │      │ application_    │
    │   title         │      │   title         │      │   title         │
    │ pct_no          │      │ pct_no          │      │ pct_no          │
    │ pct_date        │      │ pct_date        │      │ pct_date        │
    │ associate_id    │      │ associate_id    │      │ associate_id    │
    │ procedure_id    │      │ procedure_id    │      │ procedure_id    │
    │ methode_id      │      │ methode_id      │      │ methode_id      │
    │ attachment(JSON)│      │ attachment(JSON)│      │ attachment(JSON)│
    │ added_by        │      │ added_by        │      │ added_by        │
    │ annual_fees*    │      │                 │      │                 │
    │ next_annual_*   │      │                 │      │                 │
    │ annual_fee_*    │      │                 │      │                 │
    └─────────────────┘      └─────────────────┘      └─────────────────┘
            │                         │                         │
            └─────────────────────────┴─────────────────────────┘
                                      │
                          ┌───────────▼────────────┐
                          │ pt_utility_model_tkts  │
                          │────────────────────────│
                          │ (Similar structure)    │
                          └────────────────────────┘
```

### **Polymorphic Relationships**

```
┌────────────────────────────────────────────────────────────────────────┐
│              POLYMORPHIC RELATIONSHIP TABLES                           │
│              (table_id + table_type pattern)                           │
└────────────────────────────────────────────────────────────────────────┘

                            ANY TICKET TYPE
                    (pt_patent_tkts, pt_design_tkts, etc.)
                                    │
                ┌───────────────────┼───────────────────┐
                │                   │                   │
                ▼                   ▼                   ▼
    ┌───────────────────┐  ┌──────────────────┐  ┌──────────────────┐
    │  pt_clients_fks   │  │pt_applicants_fks │  │ pt_country_fks   │
    │───────────────────│  │──────────────────│  │──────────────────│
    │ pt_client_id      │  │pt_applicant_id   │  │ country_id       │
    │ table_id          │  │ table_id         │  │ table_id         │
    │ table_type        │  │ table_type       │  │ table_type       │
    │ added_by          │  │ added_by         │  │ added_by         │
    └───────────────────┘  └──────────────────┘  └──────────────────┘
                │                   │                   │
                ▼                   ▼                   ▼
    ┌───────────────────┐  ┌──────────────────┐  ┌──────────────────┐
    │   pt_clients      │  │  pt_applicants   │  │  pt_countries    │
    │───────────────────│  │──────────────────│  │──────────────────│
    │ id                │  │ id               │  │ id               │
    │ client_name       │  │ name             │  │ name             │
    │ email             │  │ email            │  │ code             │
    │ phone             │  │ phone            │  │ flag_icon        │
    │ address           │  │ address          │  │ region           │
    │ ...               │  │ ...              │  │ ...              │
    └───────────────────┘  └──────────────────┘  └──────────────────┘

    ┌────────────────────┐  ┌──────────────────┐  ┌──────────────────┐
    │pt_associates_fks   │  │pt_service_types_ │  │pt_assigneds_fks  │
    │────────────────────│  │      fks         │  │──────────────────│
    │ associate_id       │  │pt_service_type_id│  │ user_id          │
    │ table_id           │  │ table_id         │  │ table_id         │
    │ table_type         │  │ table_type       │  │ table_type       │
    │ added_by           │  │ added_by         │  │ added_by         │
    └────────────────────┘  └──────────────────┘  └──────────────────┘
                │                   │                   │
                ▼                   ▼                   ▼
    ┌────────────────────┐  ┌──────────────────┐  ┌──────────────────┐
    │  pt_associates     │  │ pt_service_types │  │     users        │
    │────────────────────│  │──────────────────│  │──────────────────│
    │ id                 │  │ id               │  │ id               │
    │ name               │  │ service_name     │  │ username         │
    │ email              │  │ description      │  │ email            │
    │ country_id         │  │ ...              │  │ role_id          │
    │ ...                │  │                  │  │ ...              │
    └────────────────────┘  └──────────────────┘  └──────────────────┘
```

### **Country-Specific Details**

```
┌────────────────────────────────────────────────────────────────────────┐
│               COUNTRY-SPECIFIC FILING DETAILS                          │
└────────────────────────────────────────────────────────────────────────┘

          ANY TICKET TYPE (table_id + table_type)
                          │
                          ▼
          ┌───────────────────────────────┐
          │  pt_country_details_tkts      │◄──────────┐
          │───────────────────────────────│           │
          │ id                            │           │
          │ table_id (FK to ticket)       │           │
          │ table_type                    │           │
          │ route (Validation/PCT/etc.)   │           │
          │ filing_no                     │           │
          │ filing_date                   │           │
          │ priority_no                   │           │
          │ priority_date                 │           │
          │ associate_id ─────────────────┼───────────┤
          │ methode_id ───────────────────┼──────┐    │
          │ assigned_to (user_id)         │      │    │
          │ country_id ───────────────────┼──┐   │    │
          │ attachment (JSON)             │  │   │    │
          │ added_by                      │  │   │    │
          └───────────────────────────────┘  │   │    │
                          │                  │   │    │
                          ▼                  │   │    │
          ┌───────────────────────────────┐  │   │    │
          │   pt_method_deadline_fks      │  │   │    │
          │───────────────────────────────│  │   │    │
          │ id                            │  │   │    │
          │ table_id (FK to country_det)  │  │   │    │
          │ method_id ────────────────────┼──┼───┘    │
          │ country_id ───────────────────┼──┤        │
          │ date (filing/priority date)   │  │        │
          │ date_type                     │  │        │
          │ deadline_add (custom date)    │  │        │
          │ is_done                       │  │        │
          │ done_by                       │  │        │
          └───────────────────────────────┘  │        │
                          │                  │        │
                          ▼                  │        │
          ┌───────────────────────────────┐  │        │
          │   pt_country_deadlines        │  │        │
          │───────────────────────────────│  │        │
          │ id                            │  │        │
          │ country_id ───────────────────┼──┤        │
          │ methode_id                    │  │        │
          │ deadline_value (e.g. "30days")│  │        │
          │ description                   │  │        │
          └───────────────────────────────┘  │        │
                                             │        │
                          ┌──────────────────┘        │
                          ▼                           │
          ┌───────────────────────────────┐           │
          │     pt_countries              │           │
          │───────────────────────────────│           │
          │ id                            │           │
          │ name                          │           │
          │ code                          │           │
          │ flag_icon                     │           │
          └───────────────────────────────┘           │
                                                      │
                          ┌───────────────────────────┘
                          ▼
          ┌───────────────────────────────┐
          │     pt_methodes               │
          │───────────────────────────────│
          │ id                            │
          │ methode_name                  │
          │ table_type                    │
          │ description                   │
          └───────────────────────────────┘
```

---

## 💰 **Financial Transaction System**

```
┌────────────────────────────────────────────────────────────────────────┐
│                      TRANSACTION SYSTEM                                │
└────────────────────────────────────────────────────────────────────────┘

                    ┌─────────────────┐
                    │ pt_patent_tkts  │
                    │─────────────────│
                    │ id              │
                    │ aipt_ref        │
                    │ ...             │
                    └─────────────────┘
                            │
                            │ 1:N
                            ▼
            ┌───────────────────────────────┐
            │    pt_transactions            │
            │───────────────────────────────│
            │ id                            │
            │ reference_no (UQ)             │◄──── Auto-generated: PT-TXN-XXXXXX
            │ patent_id ────────────────────┼──► FK to patent/design/etc.
            │ transaction_type_id ──────────┼──┐
            │ target_type (clients/assoc.)  │  │
            │ target_id ────────────────────┼──┼──┐
            │ country                       │  │  │
            │ amount                        │  │  │
            │ amount_usd ◄──────────────────┼──┼──┼─ amount * exchange_rate
            │ currency (USD/EUR/GBP/etc.)   │  │  │
            │ exchange_rate                 │  │  │
            │ transaction_date              │  │  │
            │ deadline                      │  │  │
            │ bill_deadline                 │  │  │
            │ description                   │  │  │
            │ payment_method                │  │  │
            │ transaction_reference         │  │  │
            │ invoice_no                    │  │  │
            │ status (pending/approved/etc.)│  │  │
            │ bill_status (not_billed/etc.) │  │  │
            │ has_bills                     │  │  │
            │ stages (JSON)                 │  │  │
            │ role_ranks (JSON)             │  │  │
            │ created_by ───────────────────┼──┼──┼──┐
            │ approved_by ──────────────────┼──┼──┼──┼──┐
            │ approved_at                   │  │  │  │  │
            └───────────────────────────────┘  │  │  │  │
                            │                  │  │  │  │
                            │ 1:N              │  │  │  │
                            ▼                  │  │  │  │
            ┌───────────────────────────────┐  │  │  │  │
            │ pt_transaction_comments       │  │  │  │  │
            │───────────────────────────────│  │  │  │  │
            │ id                            │  │  │  │  │
            │ transaction_id                │  │  │  │  │
            │ comment                       │  │  │  │  │
            │ user_id                       │  │  │  │  │
            │ created_at                    │  │  │  │  │
            └───────────────────────────────┘  │  │  │  │
                                               │  │  │  │
            ┌──────────────────────────────────┘  │  │  │
            ▼                                     │  │  │
┌─────────────────────────────┐                  │  │  │
│ actions_type_transactions   │                  │  │  │
│─────────────────────────────│                  │  │  │
│ id                          │                  │  │  │
│ name (Filing/Maintenance/   │                  │  │  │
│       Legal/etc.)           │                  │  │  │
│ description                 │                  │  │  │
└─────────────────────────────┘                  │  │  │
                                                 │  │  │
┌────────────────────────────────────────────────┘  │  │
│                                                    │  │
│  Target can be:                                   │  │
│  ┌─────────────────┐    ┌──────────────────┐     │  │
│  │  pt_clients     │ OR │  pt_associates   │     │  │
│  │─────────────────│    │──────────────────│     │  │
│  │ id              │    │ id               │     │  │
│  │ client_name     │    │ name             │     │  │
│  └─────────────────┘    └──────────────────┘     │  │
│                                                    │  │
└────────────────────────────────────────────────────┘  │
                                                        │
┌───────────────────────────────────────────────────────┘
│
│  Created By / Approved By:
│  ┌─────────────────┐
│  │     users       │
│  │─────────────────│
│  │ id              │
│  │ username        │
│  │ role_id         │
│  └─────────────────┘
│
└───────────────────────
```

### **Transaction Workflow States**

```
┌────────────────────────────────────────────────────────────────────┐
│                    TRANSACTION STATUS FLOW                         │
└────────────────────────────────────────────────────────────────────┘

    ┌─────────┐
    │ PENDING │ ◄──── Initial state when created
    └────┬────┘
         │
         ├───────────────► ┌──────────┐
         │                 │ APPROVED │ ◄──── Role-based approval
         │                 └────┬─────┘
         │                      │
         │                      ▼
         │                 ┌──────────┐
         │                 │   PAID   │ ◄──── Payment recorded
         │                 └──────────┘
         │
         ├───────────────► ┌──────────┐
         │                 │ REJECTED │ ◄──── Declined by approver
         │                 └──────────┘
         │
         └───────────────► ┌──────────┐
                           │CANCELLED │ ◄──── Cancelled by user
                           └──────────┘

┌────────────────────────────────────────────────────────────────────┐
│                     BILL STATUS FLOW                               │
└────────────────────────────────────────────────────────────────────┘

    ┌──────────────┐
    │  NOT_BILLED  │ ◄──── Initial state
    └───────┬──────┘
            │
            ▼
    ┌──────────────┐
    │    BILLED    │ ◄──── Invoice generated
    └───────┬──────┘
            │
            ▼
    ┌──────────────┐
    │     PAID     │ ◄──── Payment received
    └──────────────┘
```

---

## 📅 **Annual Fees System**

```
┌────────────────────────────────────────────────────────────────────────┐
│                      ANNUAL FEES ARCHITECTURE                          │
└────────────────────────────────────────────────────────────────────────┘

                    ┌─────────────────┐
                    │ pt_patent_tkts  │
                    │─────────────────│
                    │ id              │
                    │ filing_date     │◄──── Base date for calculations
                    │ annual_fees     │
                    │ next_annual_    │
                    │   fee_date      │
                    │ annual_fee_year │
                    │ annual_fee_     │
                    │   status        │
                    │ total_annual_   │
                    │   fees_paid     │
                    └─────────────────┘
                            │
                            │ 1:N
                            ▼
            ┌───────────────────────────────┐
            │  pt_annual_fee_deadlines      │
            │───────────────────────────────│
            │ id                            │
            │ patent_id ────────────────────┼──► FK to patent
            │ country_id ───────────────────┼──┐
            │ year (3rd, 4th, 5th, etc.)    │  │
            │ due_date ◄────────────────────┼──┼─ filing_date + rules
            │ base_amount                   │  │
            │ late_fees                     │  │
            │ total_amount                  │  │
            │ currency                      │  │
            │ status (pending/paid/waived)  │  │
            │ priority (critical/high/med)  │  │
            │ confirmation_status           │  │
            │ confirmation_date             │  │
            │ confirmation_notes            │  │
            │ paid_date                     │  │
            │ payment_reference             │  │
            │ waiver_id ────────────────────┼──┼──┐
            │ notes                         │  │  │
            └───────────────────────────────┘  │  │
                            │                  │  │
                            │ 1:N              │  │
                            ▼                  │  │
            ┌───────────────────────────────┐  │  │
            │  pt_annual_fee_payments       │  │  │
            │───────────────────────────────│  │  │
            │ id                            │  │  │
            │ deadline_id                   │  │  │
            │ amount                        │  │  │
            │ payment_date                  │  │  │
            │ payment_method                │  │  │
            │ payment_reference             │  │  │
            │ notes                         │  │  │
            └───────────────────────────────┘  │  │
                                               │  │
            ┌──────────────────────────────────┘  │
            ▼                                     │
┌─────────────────────────────────┐              │
│   pt_annual_fee_rules           │              │
│─────────────────────────────────│              │
│ id                              │              │
│ country_id ─────────────────────┼──────────────┤
│ patent_type                     │              │
│ year_range (e.g. "3-5")         │              │
│ fee_amount                      │              │
│ currency                        │              │
│ grace_period_days               │              │
│ late_fee_percentage             │              │
│ configuration (JSON)            │◄─── Complex rules
│   {                             │
│     "progressive_fees": [       │
│       {"days": 30, "pct": 10},  │
│       {"days": 60, "pct": 25},  │
│       {"days": 90, "pct": 50},  │
│       {"days": 120, "pct": 100} │
│     ]                           │
│   }                             │
└─────────────────────────────────┘              │
                                                 │
            ┌────────────────────────────────────┘
            ▼
┌─────────────────────────────────┐
│     pt_fee_waivers              │
│─────────────────────────────────│
│ id                              │
│ deadline_id                     │
│ requested_by                    │
│ request_date                    │
│ reason                          │
│ status (pending/approved/       │
│        rejected)                │
│ approved_by                     │
│ approved_date                   │
│ notes                           │
└─────────────────────────────────┘

┌─────────────────────────────────┐
│   pt_fee_installments           │
│─────────────────────────────────│
│ id                              │
│ deadline_id                     │
│ installment_number              │
│ amount                          │
│ due_date                        │
│ status (pending/paid)           │
│ paid_date                       │
│ payment_reference               │
└─────────────────────────────────┘

┌─────────────────────────────────┐
│   pt_fee_notifications          │
│─────────────────────────────────│
│ id                              │
│ deadline_id                     │
│ notification_type (email/sms/   │
│                   system/postal)│
│ days_before (30/15/7/3/1)       │
│ sent_date                       │
│ status (sent/delivered/read/    │
│        failed)                  │
│ content                         │
└─────────────────────────────────┘
```

### **Fee Calculation Logic**

```
┌────────────────────────────────────────────────────────────────────┐
│                    FEE CALCULATION FLOW                            │
└────────────────────────────────────────────────────────────────────┘

                    Patent Filing Date
                           │
                           ▼
            Get Country-Specific Fee Rules
                    (pt_annual_fee_rules)
                           │
                           ▼
              Calculate Due Date for Each Year
                (filing_date + year * 365 days)
                           │
                           ▼
                  Check if Overdue
                           │
         ┌─────────────────┴─────────────────┐
         │                                   │
         ▼                                   ▼
    NOT OVERDUE                          OVERDUE
    ───────────                         ────────
    base_amount                         base_amount
    late_fees = 0                            +
    total = base_amount                 Calculate Late Fees:
                                        ├─ 0-30 days: +10%
                                        ├─ 31-60 days: +25%
                                        ├─ 61-90 days: +50%
                                        └─ 90+ days: +100%
                                        
                                        total = base + late_fees

                           │
                           ▼
                  Set Priority Level:
                  ├─ Due in < 7 days: CRITICAL
                  ├─ Due in < 30 days: HIGH
                  ├─ Due in < 90 days: MEDIUM
                  └─ Due in 90+ days: LOW
                           │
                           ▼
               Generate Deadline Record
            (pt_annual_fee_deadlines)
                           │
                           ▼
            Schedule Notifications:
            ├─ 30 days before
            ├─ 15 days before
            ├─ 7 days before
            ├─ 3 days before
            └─ 1 day before
```

---

## 🔄 **Change Tracking System**

```
┌────────────────────────────────────────────────────────────────────────┐
│                      CHANGE DETECTION SYSTEM                           │
└────────────────────────────────────────────────────────────────────────┘

                    ANY APPLICATION UPDATE
                            │
                            ▼
            ┌───────────────────────────────┐
            │  ApplicationChangeService     │
            │───────────────────────────────│
            │  trackUpdate($application,    │
            │              $oldData,        │
            │              $newData)        │
            └───────────────────────────────┘
                            │
                            ▼
                   Detect Changes:
            ├─ Field changes (old → new)
            ├─ Relationship changes
            ├─ Status changes
            ├─ File uploads
            └─ Calculate severity
                            │
                            ▼
            ┌───────────────────────────────┐
            │  pt_application_changes       │
            │───────────────────────────────│
            │ id                            │
            │ application_id                │
            │ application_type              │
            │ change_type (field/relation/  │
            │             status/file)      │
            │ section (Basic/Contact/etc.)  │
            │ field_name                    │
            │ old_value                     │
            │ new_value                     │
            │ severity (low/med/high/crit)  │
            │ user_id                       │
            │ user_type (user/system)       │
            │ ip_address                    │
            │ user_agent                    │
            │ created_at                    │
            └───────────────────────────────┘
                            │
                            ▼
                  ┌─────────────────┐
                  │  Analytics      │
                  ├─────────────────┤
                  │ - Total changes │
                  │ - By severity   │
                  │ - By type       │
                  │ - By section    │
                  │ - By user       │
                  │ - By time       │
                  │ - Most active   │
                  │   applications  │
                  └─────────────────┘
```

---

## 👥 **Team & Access Control**

```
┌────────────────────────────────────────────────────────────────────────┐
│                      TEAM-BASED ACCESS CONTROL                         │
└────────────────────────────────────────────────────────────────────────┘

                        ┌─────────────┐
                        │    users    │
                        │─────────────│
                        │ id          │
                        │ username    │
                        │ role_id     │◄─── 1=Admin, 8=Manager, 9=Team User
                        └─────────────┘
                              │
                              │ N:1
                              ▼
                    ┌───────────────────┐
                    │  pt_team_users    │
                    │───────────────────│
                    │ user_id           │
                    │ team_id ──────────┼──┐
                    └───────────────────┘  │
                                           │ N:1
                                           ▼
                              ┌─────────────────────┐
                              │    pt_teams         │
                              │─────────────────────│
                              │ id                  │
                              │ name                │
                              │ description         │
                              └─────────────────────┘
                                        │
                                        │ 1:N
                                        ▼
                              ┌─────────────────────┐
                              │  pt_team_filters    │
                              │─────────────────────│
                              │ team_id             │
                              │ method_id ──────────┼──► pt_methodes
                              │ country_id ─────────┼──► pt_countries
                              └─────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                     ACCESS FILTERING LOGIC                         │
└────────────────────────────────────────────────────────────────────┘

User Login → Check role_id
    │
    ├─ role_id = 1 or 8 (Admin/Manager)
    │  └─► Show ALL applications
    │      Show ALL deadlines
    │      Full dashboard access
    │
    └─ role_id = 9 (Team User)
       └─► Get team_id from pt_team_users
           Get filters from pt_team_filters
           │
           ├─ Has method filters?
           │  └─► Filter applications by methode_id
           │
           ├─ Has country filters?
           │  └─► Filter applications by country_id
           │
           ├─ Has both?
           │  └─► Filter applications WHERE
           │      (methode_id IN team_methods)
           │      AND (country_id IN team_countries)
           │
           └─ Has neither?
              └─► Redirect to "no-team" page
```

---

## 📊 **Controller Layer Architecture**

```
┌────────────────────────────────────────────────────────────────────────┐
│                         CONTROLLER HIERARCHY                           │
└────────────────────────────────────────────────────────────────────────┘

                    ┌─────────────────────┐
                    │   Base Controller   │
                    └─────────────────────┘
                              │
              ┌───────────────┴───────────────┐
              │                               │
        ┌─────▼──────┐              ┌────────▼────────┐
        │   CRUD     │              │   Dashboard     │
        │ Controllers│              │   Controllers   │
        └────────────┘              └─────────────────┘
              │                               │
    ┌─────────┼─────────┐                    │
    │         │         │                    │
    ▼         ▼         ▼                    ▼
┌──────┐  ┌──────┐  ┌──────┐        ┌──────────────┐
│Patent│  │Design│  │Copy  │        │  Dashboard   │
│      │  │      │  │right │        │  Controller  │
└──────┘  └──────┘  └──────┘        └──────────────┘
                                            │
        ┌───────────────────────────────────┤
        │                                   │
        ▼                                   ▼
┌────────────────┐              ┌────────────────────┐
│   Supporting   │              │   Financial        │
│   Controllers  │              │   Controllers      │
└────────────────┘              └────────────────────┘
        │                                   │
    ┌───┼───┐                      ┌────────┼────────┐
    │   │   │                      │        │        │
    ▼   ▼   ▼                      ▼        ▼        ▼
┌──────────────┐            ┌────────┐ ┌────────┐ ┌────────┐
│ - Client     │            │Trans-  │ │Annual  │ │Report  │
│ - Applicant  │            │action  │ │Fees    │ │        │
│ - Associate  │            └────────┘ └────────┘ └────────┘
│ - Procedure  │
│ - Service    │
│ - Team       │
│ - Deadline   │
└──────────────┘
```

---

## 🚀 **Request Flow Diagram**

```
┌────────────────────────────────────────────────────────────────────────┐
│                        USER REQUEST FLOW                               │
└────────────────────────────────────────────────────────────────────────┘

User Browser
    │
    │ HTTP Request
    ▼
Laravel Router (routes/web.php)
    │
    │ Route Match: /patents/applications
    ▼
Middleware Stack
    ├─ web middleware
    ├─ auth middleware
    └─ [permission middleware - optional]
    │
    ▼
ApplicationController@index
    │
    │ Check User Role
    ▼
Query Builder
    ├─ Build base query
    ├─ Apply team filters (if team user)
    ├─ Join related tables
    ├─ Apply search filters
    └─ Paginate results
    │
    ▼
Database (MySQL)
    │
    │ Execute Query
    ▼
Results Collection
    │
    ▼
View (applications/index.blade.php)
    ├─ Render HTML
    ├─ Include DataTables
    ├─ AJAX endpoints configured
    └─ JavaScript event handlers
    │
    ▼
HTTP Response (HTML)
    │
    ▼
User Browser (Rendered Page)
    │
    │ User Interaction (filter, sort, search)
    ▼
AJAX Request (/patents/applications/ajax)
    │
    ▼
ApplicationController@ajax
    │
    │ Process filters
    ▼
Database Query
    │
    ▼
JSON Response
    │
    ▼
DataTable Update (client-side)
```

---

## 📁 **File Storage Architecture**

```
┌────────────────────────────────────────────────────────────────────────┐
│                        FILE STORAGE SYSTEM                             │
└────────────────────────────────────────────────────────────────────────┘

User Uploads File
    │
    ▼
Controller (fileUploadPost)
    │
    │ Validate file
    │ Generate unique filename
    │ {uniqid}_{ticket_id}_{user_id}.{ext}
    ▼
Move to public/PT_files/
    │
    ├─ 68ff3434f2cad_256_1.pdf
    ├─ 68f357c7cb156_841_1.xlsx
    └─ ...
    │
    ▼
Save to Database:
    ├─ pt_histories table
    │  └─ file_path: "68ff3434f2cad_256_1.pdf"
    │     comment: "User comment"
    │     table_id: 256
    │     table_type: "pt_patent_tkts"
    │     added_by: 1
    │
    └─ pt_patent_tkts.attachment (JSON)
       {
         "poa": 0,
         "doa": 0,
         "correct_Translation": 0,
         "priority_Document": 0
       }

Access File:
    URL: http://127.0.0.1:8000/PT_files/68ff3434f2cad_256_1.pdf
    │
    ▼
Apache/Nginx serves from public/PT_files/

⚠️ PRODUCTION CONSIDERATION:
   - Ensure public/PT_files/ directory exists
   - Set permissions: 755
   - Add .gitkeep to track in git
   - Exclude actual files: /public/PT_files/*
```

---

## 🔌 **Service Layer**

```
┌────────────────────────────────────────────────────────────────────────┐
│                         SERVICE ARCHITECTURE                           │
└────────────────────────────────────────────────────────────────────────┘

                    ┌─────────────────────┐
                    │    Controllers      │
                    └─────────────────────┘
                              │
              ┌───────────────┼───────────────┐
              │               │               │
              ▼               ▼               ▼
  ┌──────────────────┐  ┌────────────────┐  ┌─────────────────────┐
  │  AnnualFee       │  │ Application    │  │ Comprehensive       │
  │  Service         │  │ ChangeService  │  │ AnnualFeeService    │
  ├──────────────────┤  ├────────────────┤  ├─────────────────────┤
  │ - calculate      │  │ - trackUpdate  │  │ - advanced          │
  │   Fees           │  │ - trackCreate  │  │   calculations      │
  │ - generate       │  │ - trackDelete  │  │ - multi-year        │
  │   Deadlines      │  │ - trackFile    │  │   planning          │
  │ - calculate      │  │   Upload       │  │ - installment       │
  │   LateFees       │  │ - getChanges   │  │   plans             │
  │ - sendReminders  │  │ - getAnalytics │  │ - waiver            │
  │ - processWaiver  │  │ - compare      │  │   processing        │
  │ - createInstall  │  │   Versions     │  │ - notification      │
  │   ments          │  │ - severity     │  │   scheduling        │
  │                  │  │   Assessment   │  │                     │
  └──────────────────┘  └────────────────┘  └─────────────────────┘
              │               │                       │
              └───────────────┼───────────────────────┘
                              │
                              ▼
                      ┌────────────────┐
                      │  Database      │
                      │  (Eloquent)    │
                      └────────────────┘
```

---

**Document Version:** 1.0  
**Last Updated:** October 27, 2025  
**Related Document:** PATENT_MODULE_COMPREHENSIVE_ANALYSIS.md


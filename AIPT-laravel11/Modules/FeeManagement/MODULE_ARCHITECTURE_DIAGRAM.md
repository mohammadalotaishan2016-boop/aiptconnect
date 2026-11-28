# FeeManagement Module - Architecture Diagram

## 🏗️ High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                    AIPT SYSTEM                                   │
│  ┌───────────────────────────────────────────────────────────┐  │
│  │                                                             │  │
│  │              FeeManagement Module (v1.0.0)                 │  │
│  │                                                             │  │
│  └───────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 📊 Module Layer Architecture

```
┌──────────────────────────────────────────────────────────────────┐
│                         PRESENTATION LAYER                        │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  26+ Blade Views                                            │  │
│  │  • Dashboard  • Categories  • Fee Types                     │  │
│  │  • Official Fees  • Attorney Fees  • Schedules             │  │
│  │  • Reports  • Approvals  • Search                          │  │
│  │                                                              │  │
│  │  UI Components:                                             │  │
│  │  • Bootstrap 5  • Select2  • SweetAlert2                   │  │
│  │  • Gradient Design  • Responsive Tables                    │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘
                              ↕
┌──────────────────────────────────────────────────────────────────┐
│                        ROUTING LAYER                              │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  Routes (80+)                                               │  │
│  │  • Web Routes (70+)    • API Routes (10+)                  │  │
│  │  • Middleware: auth, permission                            │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘
                              ↕
┌──────────────────────────────────────────────────────────────────┐
│                        CONTROLLER LAYER                           │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  9 Controllers                                              │  │
│  │  ┌──────────────────┐  ┌──────────────────┐                │  │
│  │  │ FeeManagement    │  │ FeeCategory      │                │  │
│  │  │ Controller       │  │ Controller       │                │  │
│  │  └──────────────────┘  └──────────────────┘                │  │
│  │  ┌──────────────────┐  ┌──────────────────┐                │  │
│  │  │ FeeType          │  │ OfficialFee      │                │  │
│  │  │ Controller       │  │ Controller       │                │  │
│  │  └──────────────────┘  └──────────────────┘                │  │
│  │  ┌──────────────────┐  ┌──────────────────┐                │  │
│  │  │ AttorneyFee      │  │ FeeSchedule      │                │  │
│  │  │ Controller       │  │ Controller       │                │  │
│  │  └──────────────────┘  └──────────────────┘                │  │
│  │  ┌──────────────────┐  ┌──────────────────┐                │  │
│  │  │ FeeReport        │  │ History          │                │  │
│  │  │ Controller       │  │ Controller       │                │  │
│  │  └──────────────────┘  └──────────────────┘                │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘
                              ↕
┌──────────────────────────────────────────────────────────────────┐
│                    VALIDATION LAYER                               │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  5 Request Classes                                          │  │
│  │  • FeeCategoryRequest    • FeeTypeRequest                  │  │
│  │  • OfficialFeeRequest    • AttorneyFeeRequest              │  │
│  │  • FeeScheduleRequest                                      │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘
                              ↕
┌──────────────────────────────────────────────────────────────────┐
│                      SERVICE LAYER                                │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  FeeHistoryService                                          │  │
│  │  • logCreated()    • logUpdated()    • logDeleted()        │  │
│  │  • logApproved()   • logSuperseded()                       │  │
│  │                                                              │  │
│  │  Import/Export Services                                     │  │
│  │  • OfficialFeesImport  • AttorneyFeesImport                │  │
│  │  • 5 Export Classes                                        │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘
                              ↕
┌──────────────────────────────────────────────────────────────────┐
│                        MODEL LAYER                                │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  8 Eloquent Models                                          │  │
│  │  ┌──────────────────┐  ┌──────────────────┐                │  │
│  │  │ FeeCategory      │  │ FeeType          │                │  │
│  │  │ • name           │  │ • name           │                │  │
│  │  │ • code           │  │ • code           │                │  │
│  │  │ • classification │  │ • classification │                │  │
│  │  └──────────────────┘  └──────────────────┘                │  │
│  │  ┌──────────────────┐  ┌──────────────────┐                │  │
│  │  │ OfficialFee      │  │ AttorneyFee      │                │  │
│  │  │ • base_amount    │  │ • base_amount    │                │  │
│  │  │ • currency       │  │ • pricing_model  │                │  │
│  │  │ • official_body  │  │ • service_tier   │                │  │
│  │  └──────────────────┘  └──────────────────┘                │  │
│  │  ┌──────────────────┐  ┌──────────────────┐                │  │
│  │  │ FeeSchedule      │  │ FeeScheduleItem  │                │  │
│  │  │ • name           │  │ • override_amount│                │  │
│  │  │ • type           │  │ • discount_%     │                │  │
│  │  └──────────────────┘  └──────────────────┘                │  │
│  │  ┌──────────────────┐  ┌──────────────────┐                │  │
│  │  │ FeeHistory       │  │ FeeApplication   │                │  │
│  │  │ • action         │  │ • related_type   │                │  │
│  │  │ • old_values     │  │ • quantity       │                │  │
│  │  │ • new_values     │  │ • total_amount   │                │  │
│  │  └──────────────────┘  └──────────────────┘                │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘
                              ↕
┌──────────────────────────────────────────────────────────────────┐
│                      DATABASE LAYER                               │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  MySQL Database (aipt4)                                     │  │
│  │  8 Tables with Relationships                                │  │
│  │  • Indexes  • Foreign Keys  • Soft Deletes                 │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘
```

---

## 🔄 Database Relationships

```
┌─────────────────┐
│  FeeCategory    │
│  • id           │
│  • name         │
│  • code         │
└────────┬────────┘
         │ 1:N
         ↓
┌─────────────────┐       ┌─────────────────┐
│  FeeType        │←──N:1─┤  pt_countries   │
│  • id           │       │  (Patent Module)│
│  • fee_cat_id   │       │  • id           │
│  • classification│       │  • name         │
│  • code         │       └─────────────────┘
└────────┬────────┘
         │ 1:N
    ┌────┴────┐
    ↓         ↓
┌───────────────┐  ┌───────────────┐
│ OfficialFee   │  │ AttorneyFee   │
│ • id          │  │ • id          │
│ • fee_type_id │  │ • fee_type_id │
│ • country_id  │  │ • country_id  │
│ • base_amount │  │ • base_amount │
│ • currency    │  │ • pricing_model│
│ • exchange_rate│ │ • service_tier│
│ • status      │  │ • status      │
└───┬───────┬───┘  └───┬───────┬───┘
    │       │          │       │
    │       │          │       │
    │   ┌───┴──────────┴───┐   │
    │   │  FeeScheduleItem │   │
    │   │  • id            │   │
    │   │  • schedule_id   │   │
    │   │  • official_fee_id│  │
    │   │  • attorney_fee_id│  │
    │   │  • override_amt  │   │
    │   └────────┬─────────┘   │
    │            │ N:1          │
    │            ↓              │
    │   ┌───────────────┐      │
    │   │ FeeSchedule   │      │
    │   │ • id          │      │
    │   │ • name        │      │
    │   │ • type        │      │
    │   │ • client_id   │      │
    │   │ • priority    │      │
    │   └───────────────┘      │
    │                          │
    └──────────────────────────┘
    │                          │
    ↓                          ↓
┌────────────────┐  ┌────────────────┐
│ FeeApplication │  │ FeeHistory     │
│ • id           │  │ • id           │
│ • related_type │  │ • model_type   │
│ • related_id   │  │ • model_id     │
│ • official_fee │  │ • action       │
│ • attorney_fee │  │ • old_values   │
│ • quantity     │  │ • new_values   │
│ • total_amount │  │ • user_id      │
└────────────────┘  └────────────────┘
```

---

## 🔐 Permission Structure

```
┌─────────────────────────────────────────────────────────────────┐
│                     Permission Hierarchy                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  feemanagement-admin (Super Permission)                         │
│         │                                                        │
│         ├── feemanagement-dashboard-view                        │
│         │                                                        │
│         ├── CATEGORIES                                          │
│         │   ├── feemanagement-category-list                     │
│         │   ├── feemanagement-category-create                   │
│         │   ├── feemanagement-category-edit                     │
│         │   ├── feemanagement-category-delete                   │
│         │   └── feemanagement-category-view                     │
│         │                                                        │
│         ├── FEE TYPES                                           │
│         │   ├── feemanagement-feetype-list                      │
│         │   ├── feemanagement-feetype-create                    │
│         │   ├── feemanagement-feetype-edit                      │
│         │   ├── feemanagement-feetype-delete                    │
│         │   └── feemanagement-feetype-view                      │
│         │                                                        │
│         ├── OFFICIAL FEES                                       │
│         │   ├── feemanagement-official-list                     │
│         │   ├── feemanagement-official-create                   │
│         │   ├── feemanagement-official-edit                     │
│         │   ├── feemanagement-official-delete                   │
│         │   ├── feemanagement-official-view                     │
│         │   ├── feemanagement-official-approve                  │
│         │   └── feemanagement-official-supersede                │
│         │                                                        │
│         ├── ATTORNEY FEES                                       │
│         │   ├── feemanagement-attorney-list                     │
│         │   ├── feemanagement-attorney-create                   │
│         │   ├── feemanagement-attorney-edit                     │
│         │   ├── feemanagement-attorney-delete                   │
│         │   ├── feemanagement-attorney-view                     │
│         │   └── feemanagement-attorney-approve                  │
│         │                                                        │
│         ├── SCHEDULES                                           │
│         │   ├── feemanagement-schedule-list                     │
│         │   ├── feemanagement-schedule-create                   │
│         │   ├── feemanagement-schedule-edit                     │
│         │   ├── feemanagement-schedule-delete                   │
│         │   └── feemanagement-schedule-view                     │
│         │                                                        │
│         └── REPORTS                                             │
│             ├── feemanagement-reports-view                      │
│             └── feemanagement-reports-export                    │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘

Predefined Roles:
┌────────────────────────┐  ┌────────────────────────┐
│ Fee Management Admin   │  │ Fee Management Manager │
│ • ALL permissions      │  │ • ALL except approve   │
└────────────────────────┘  └────────────────────────┘
┌────────────────────────┐  ┌────────────────────────┐
│ Fee Management Viewer  │  │ Accounting             │
│ • View permissions only│  │ • View + use in invoices│
└────────────────────────┘  └────────────────────────┘
```

---

## 🔄 Data Flow Diagrams

### Creating a Fee (Official or Attorney)

```
┌──────────┐
│  User    │
└─────┬────┘
      │ 1. Navigate to Create Page
      ↓
┌─────────────────┐
│  Controller     │
│  • show create  │
│  • load dropdowns│
└─────┬───────────┘
      │ 2. Display Form
      ↓
┌──────────────────┐
│  Blade View      │
│  • Fee Type      │ ← Select2 (searchable)
│  • Country       │ ← Select2 (searchable)
│  • Currency      │ ← API loaded (160+)
│  • Amount        │
│  • Dates         │
└─────┬────────────┘
      │ 3. Submit Form
      ↓
┌──────────────────┐
│  Request Class   │
│  • Validate      │
│  • Sanitize      │
└─────┬────────────┘
      │ 4. If Valid
      ↓
┌──────────────────┐
│  Controller      │
│  • Create Model  │
│  • Calculate SAR │
└─────┬────────────┘
      │ 5. Save
      ↓
┌──────────────────┐
│  Database        │
│  • Insert Record │
└─────┬────────────┘
      │ 6. After Save
      ↓
┌──────────────────┐
│ FeeHistoryService│
│  • Log Action    │
└─────┬────────────┘
      │ 7. Success
      ↓
┌──────────────────┐
│  SweetAlert2     │
│  • Show Toast    │
│  • Auto-dismiss  │
└──────────────────┘
```

### Approval Workflow

```
┌──────────┐
│  Creator │
└─────┬────┘
      │ 1. Create Fee (status: draft)
      ↓
┌─────────────────┐
│  Database       │
│  status: draft  │
└─────┬───────────┘
      │ 2. Fee appears in Pending Approvals
      ↓
┌──────────────────┐
│  Approver        │
└─────┬────────────┘
      │ 3. Reviews Fee
      │
      ├── Approve
      │   ↓
      │   ┌──────────────────┐
      │   │  Controller      │
      │   │  • Set status    │
      │   │  • Set approver  │
      │   │  • Set timestamp │
      │   └─────┬────────────┘
      │         │
      │         ↓
      │   ┌──────────────────┐
      │   │  Database        │
      │   │  status: active  │
      │   │  approved_by: X  │
      │   │  approved_at: now│
      │   └─────┬────────────┘
      │         │
      │         ↓
      │   ┌──────────────────┐
      │   │ FeeHistoryService│
      │   │  action: approved│
      │   └──────────────────┘
      │
      └── Reject (remains draft or delete)
```

### Import Process

```
┌──────────┐
│  User    │
└─────┬────┘
      │ 1. Upload Excel File
      ↓
┌─────────────────┐
│  Controller     │
│  • Validate file│
│  • Size/Type    │
└─────┬───────────┘
      │ 2. Process
      ↓
┌──────────────────┐
│  Import Class    │
│  • ChunkReader   │
│  • BatchProcessor│
└─────┬────────────┘
      │ 3. For Each Row
      ↓
┌──────────────────┐
│  Validation      │
│  • Required      │
│  • Format        │
│  • Business Rules│
└─────┬────────────┘
      │ 4. Valid?
      ├─ Yes ─→ Insert to Database
      │         ↓
      │         Log History
      │
      └─ No ──→ Collect Error
                ↓
            Continue Next Row

After All Rows:
┌──────────────────┐
│  Summary Page    │
│  • Imported: X   │
│  • Failed: Y     │
│  • Errors: [...]│
└──────────────────┘
```

### Report Generation

```
┌──────────┐
│  User    │
└─────┬────┘
      │ 1. Select Report Type
      │    (Official/Attorney/Combined)
      ↓
┌─────────────────┐
│  Report Page    │
│  • Apply Filters│
│    - Country    │
│    - Category   │
│    - Fee Type   │
│    - Status     │
│    - Date Range │
└─────┬───────────┘
      │ 2. Generate Report
      ↓
┌──────────────────┐
│  Controller      │
│  • Build Query   │
│  • Apply Filters │
│  • Eager Load    │
└─────┬────────────┘
      │ 3. Fetch Data
      ↓
┌──────────────────┐
│  Database        │
│  • Optimized SQL │
│  • Pagination    │
└─────┬────────────┘
      │ 4. Calculate Stats
      ↓
┌──────────────────┐
│  Controller      │
│  • Count         │
│  • Sum           │
│  • Avg           │
│  • Min/Max       │
└─────┬────────────┘
      │ 5. Render View
      ↓
┌──────────────────┐
│  Blade View      │
│  • Stats Cards   │
│  • Data Table    │
│  • Export Buttons│
└─────┬────────────┘
      │ 6. User clicks Export
      ↓
┌──────────────────┐
│  Export Class    │
│  • Format Data   │
│  • Style Cells   │
└─────┬────────────┘
      │ 7. Download
      ↓
┌──────────────────┐
│  Excel/PDF File  │
└──────────────────┘
```

---

## 🌐 Integration Points

```
┌──────────────────────────────────────────────────────────────────┐
│                         AIPT System                               │
│                                                                   │
│  ┌──────────────┐                                                │
│  │   Patent     │────────────────────┐                          │
│  │   Module     │                    │                          │
│  │              │                    │ Country Model            │
│  │  pt_countries│                    │ (195+ countries)         │
│  └──────────────┘                    │                          │
│                                      ↓                          │
│                           ┌──────────────────┐                  │
│                           │ FeeManagement    │                  │
│  ┌──────────────┐         │ Module           │                  │
│  │     User     │←────────┤                  │                  │
│  │   Module     │  Auth   │  • Official Fees │                  │
│  │              │  Perms  │  • Attorney Fees │                  │
│  │  users       │←────────┤  • Categories    │                  │
│  │  roles       │         │  • Schedules     │                  │
│  │  permissions │         │  • Reports       │                  │
│  └──────────────┘         └──────┬───────────┘                  │
│                                  │                               │
│                                  │ Fees Ready                    │
│                                  │ for Use                       │
│                                  ↓                               │
│  ┌──────────────┐         ┌─────────────────┐                  │
│  │  Accounting  │←────────│ FeeApplication  │                  │
│  │   Module     │  Apply  │ Model           │                  │
│  │              │  Fees   │                 │                  │
│  │  invoices    │←────────┤ Polymorphic     │                  │
│  │  transactions│         │ Relationship    │                  │
│  └──────────────┘         └─────────────────┘                  │
│                                  ↑                               │
│  ┌──────────────┐                │                               │
│  │  Trademark   │────────────────┘                               │
│  │   Module     │  Apply Fees                                   │
│  │              │  to Applications                              │
│  │  applications│                                               │
│  └──────────────┘                                               │
│                                                                   │
└──────────────────────────────────────────────────────────────────┘
```

---

## 📊 State Machine Diagram

### Fee Lifecycle States

```
                    ┌────────────┐
                    │   START    │
                    └─────┬──────┘
                          │ Create
                          ↓
                    ┌────────────┐
           ┌────────┤   DRAFT    │◄───────┐
           │        └─────┬──────┘        │
           │              │ Approve       │ Edit
           │ Delete       ↓               │ (before approve)
           │        ┌────────────┐        │
           │        │   ACTIVE   ├────────┘
           │        └─────┬──────┘
           │              │
           │              ├──────┐ Supersede
           │              │      ↓
           │              │ ┌────────────┐
           │              │ │ SUPERSEDED │
           │              │ └────────────┘
           │              │
           │              ├──────┐ Archive
           │              │      ↓
           │              │ ┌────────────┐
           │              │ │  ARCHIVED  │
           │              │ └────────────┘
           │              │
           │              └──────┐ Expire
           │                     ↓
           │                ┌────────────┐
           │                │  EXPIRED   │
           │                └────────────┘
           ↓
      ┌────────────┐
      │  DELETED   │
      │ (soft)     │
      └────────────┘
```

---

## 🎯 Feature Interaction Map

```
┌─────────────────────────────────────────────────────────────────┐
│                        User Actions                              │
└─────────────────────────────────────────────────────────────────┘
                              │
          ┌───────────────────┼───────────────────┐
          │                   │                   │
          ↓                   ↓                   ↓
    ┌──────────┐        ┌──────────┐      ┌──────────┐
    │  CREATE  │        │   READ   │      │  UPDATE  │
    └────┬─────┘        └────┬─────┘      └────┬─────┘
         │                   │                  │
         ├─→ Fee Category    ├─→ Dashboard      ├─→ Edit Fee
         ├─→ Fee Type        ├─→ List Fees      ├─→ Approve
         ├─→ Official Fee    ├─→ View Details   ├─→ Supersede
         ├─→ Attorney Fee    ├─→ Search         └─→ Status Change
         ├─→ Schedule        ├─→ Reports
         └─→ Import Excel    └─→ History
                                   
                                   
    ┌──────────┐        ┌──────────┐      ┌──────────┐
    │  DELETE  │        │  EXPORT  │      │  APPLY   │
    └────┬─────┘        └────┬─────┘      └────┬─────┘
         │                   │                  │
         └─→ Soft Delete     ├─→ Excel         └─→ To Invoice
                             ├─→ PDF
                             └─→ Template
```

---

## 🔄 API Architecture (Future)

```
┌─────────────────────────────────────────────────────────────────┐
│                        API Endpoints (Ready)                     │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  /api/fee-management/                                           │
│    │                                                             │
│    ├── categories                                               │
│    │   ├── GET    /                  (List all)                │
│    │   ├── POST   /                  (Create)                  │
│    │   ├── GET    /{id}             (Show)                    │
│    │   ├── PUT    /{id}             (Update)                  │
│    │   └── DELETE /{id}             (Delete)                  │
│    │                                                             │
│    ├── official-fees                                            │
│    │   ├── GET    /                  (List all)                │
│    │   ├── POST   /                  (Create)                  │
│    │   ├── GET    /{id}             (Show)                    │
│    │   ├── PUT    /{id}             (Update)                  │
│    │   ├── DELETE /{id}             (Delete)                  │
│    │   ├── POST   /{id}/approve    (Approve)                 │
│    │   └── POST   /{id}/supersede  (Supersede)               │
│    │                                                             │
│    ├── attorney-fees                                            │
│    │   └── (Similar to official-fees)                          │
│    │                                                             │
│    ├── search                                                   │
│    │   └── GET    ?query={term}    (Search)                   │
│    │                                                             │
│    ├── statistics                                               │
│    │   └── GET    /                  (Get stats)               │
│    │                                                             │
│    └── history                                                  │
│        └── GET    /{modelType}/{modelId}  (Get history)       │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 📦 Deployment Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                    Production Server                             │
│  ┌───────────────────────────────────────────────────────────┐  │
│  │                  Web Server (Apache/Nginx)                │  │
│  │                    Port 80/443 (HTTPS)                    │  │
│  └─────────────────────────┬─────────────────────────────────┘  │
│                            │                                     │
│  ┌─────────────────────────┴─────────────────────────────────┐  │
│  │                  PHP-FPM (PHP 8.0+)                       │  │
│  │           Laravel Application (AIPT)                      │  │
│  │  ┌─────────────────────────────────────────────────────┐  │  │
│  │  │           FeeManagement Module                      │  │  │
│  │  │  • Controllers  • Models  • Views                  │  │  │
│  │  │  • Services  • Validation  • Routes                │  │  │
│  │  └─────────────────────────────────────────────────────┘  │  │
│  └─────────────────────────┬─────────────────────────────────┘  │
│                            │                                     │
│  ┌─────────────────────────┴─────────────────────────────────┐  │
│  │              MySQL Database Server                        │  │
│  │                   Database: aipt4                         │  │
│  │  ┌─────────────────────────────────────────────────────┐  │  │
│  │  │  8 FeeManagement Tables                             │  │  │
│  │  │  • Indexed  • Foreign Keys  • Optimized            │  │  │
│  │  └─────────────────────────────────────────────────────┘  │  │
│  └───────────────────────────────────────────────────────────┘  │
│                                                                  │
│  ┌───────────────────────────────────────────────────────────┐  │
│  │               Redis/Memcached (Optional)                  │  │
│  │               Session & Cache Storage                     │  │
│  └───────────────────────────────────────────────────────────┘  │
│                                                                  │
│  ┌───────────────────────────────────────────────────────────┐  │
│  │                   File Storage                            │  │
│  │  • Logs  • Uploaded Files  • Exports                     │  │
│  │  storage/logs/                                            │  │
│  │  storage/app/imports/                                     │  │
│  │  storage/app/exports/                                     │  │
│  └───────────────────────────────────────────────────────────┘  │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘

External Services:
┌────────────────────┐
│  Currency API      │
│  (open.er-api.com) │
└────────────────────┘
```

---

## 🧪 Testing Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                      Test Suite (90+ Tests)                      │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │                    Unit Tests (30)                         │ │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐    │ │
│  │  │ FeeCategory  │  │ OfficialFee  │  │ AttorneyFee  │    │ │
│  │  │    Test      │  │    Test      │  │    Test      │    │ │
│  │  └──────────────┘  └──────────────┘  └──────────────┘    │ │
│  │  • Model creation • Relationships • Scopes               │ │
│  │  • Calculations   • Attributes    • Business Logic       │ │
│  └────────────────────────────────────────────────────────────┘ │
│                                                                  │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │                  Feature Tests (50)                        │ │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐    │ │
│  │  │  Category    │  │ OfficialFee  │  │ AttorneyFee  │    │ │
│  │  │  Controller  │  │  Controller  │  │  Controller  │    │ │
│  │  │    Test      │  │    Test      │  │    Test      │    │ │
│  │  └──────────────┘  └──────────────┘  └──────────────┘    │ │
│  │  • CRUD ops    • Approval workflow • Service tiers       │ │
│  │  • Auth/Authz  • Supersession      • Pricing models      │ │
│  └────────────────────────────────────────────────────────────┘ │
│                                                                  │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │               Integration Tests (10)                       │ │
│  │  • End-to-end workflows                                   │ │
│  │  • Multi-module integration                               │ │
│  │  • Complex scenarios                                      │ │
│  └────────────────────────────────────────────────────────────┘ │
│                                                                  │
│  Test Database: aipt4_test                                      │
│  • DatabaseTransactions (rollback after each test)             │
│  • Fresh migrations for each run                               │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 📊 Performance & Scalability

```
┌─────────────────────────────────────────────────────────────────┐
│                    Performance Optimization                      │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  Database Layer:                                                │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │  • Indexed columns (foreign keys, status, dates)          │ │
│  │  • Eager loading (with()) to prevent N+1 queries          │ │
│  │  • Query optimization                                      │ │
│  │  • Pagination for large result sets                       │ │
│  └────────────────────────────────────────────────────────────┘ │
│                                                                  │
│  Application Layer:                                             │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │  • Service layer for business logic                       │ │
│  │  • Batch processing for imports (100 rows/batch)          │ │
│  │  • Chunk reading for large files                          │ │
│  │  • Lazy loading where appropriate                         │ │
│  └────────────────────────────────────────────────────────────┘ │
│                                                                  │
│  Caching (Ready for Implementation):                            │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │  • Permission cache (Spatie)                              │ │
│  │  • Query result caching                                   │ │
│  │  • Currency rates caching (recommended: 1 hour)           │ │
│  │  • View caching                                           │ │
│  └────────────────────────────────────────────────────────────┘ │
│                                                                  │
│  Frontend:                                                       │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │  • Asset minification                                      │ │
│  │  • CSS/JS bundling                                        │ │
│  │  • Lazy loading of Select2                                │ │
│  │  • AJAX for dynamic content                               │ │
│  └────────────────────────────────────────────────────────────┘ │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘

Scalability:
┌────────────────────────────────────────────────────────────────┐
│  Current Capacity:                                              │
│  • Fees: Handles 100,000+ fees easily                          │
│  • Users: Supports 1,000+ concurrent users                     │
│  • Imports: 10,000 rows per file recommended                   │
│  • Reports: Pagination handles millions of records             │
│                                                                  │
│  Horizontal Scaling Ready:                                      │
│  • Stateless application design                                │
│  • Database replication support                                │
│  • Load balancer compatible                                    │
│  • Queue workers for async tasks (ready)                       │
└────────────────────────────────────────────────────────────────┘
```

---

**Document Version**: 1.0  
**Last Updated**: November 13, 2025  
**Module Version**: 1.0.0


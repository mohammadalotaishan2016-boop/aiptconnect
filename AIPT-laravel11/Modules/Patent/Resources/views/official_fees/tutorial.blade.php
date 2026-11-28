@extends('patent::layouts.master')

@section('title', 'دليل الرسوم الرسمية — محرك تواريخ الاستحقاق')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
    .tut-wrap {
        --tut-ink: #0f2a3d;
        --tut-teal: #0d9488;
        --tut-teal-soft: #ccfbf1;
        --tut-navy: #1e3a5f;
        --tut-amber: #d97706;
        --tut-amber-soft: #fef3c7;
        --tut-rose: #be123c;
        --tut-surface: #ffffff;
        --tut-bg: linear-gradient(165deg, #f0fdfa 0%, #f8fafc 40%, #eff6ff 100%);
        font-family: 'Cairo', Tahoma, sans-serif;
        color: var(--tut-ink);
        background: var(--tut-bg);
        margin: -1rem -12px 0;
        padding: 0 0 4rem;
    }
    .tut-hero {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #0f766e 0%, #1e3a5f 55%, #0f2a3d 100%);
        color: #fff;
        padding: 3.5rem 1.5rem 4rem;
        border-radius: 0 0 2rem 2rem;
        box-shadow: 0 20px 50px rgba(15, 42, 61, 0.25);
    }
    .tut-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(circle at 20% 30%, rgba(45, 212, 191, 0.35), transparent 45%),
            radial-gradient(circle at 85% 20%, rgba(251, 191, 36, 0.2), transparent 40%);
        pointer-events: none;
    }
    .tut-hero-inner { position: relative; max-width: 1100px; margin: 0 auto; }
    .tut-badge {
        display: inline-flex; align-items: center; gap: .5rem;
        background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25);
        padding: .35rem 1rem; border-radius: 999px; font-size: .9rem; font-weight: 600;
        backdrop-filter: blur(6px);
    }
    .tut-hero h1 {
        font-weight: 800; font-size: clamp(1.75rem, 4vw, 2.75rem);
        margin: 1rem 0 .75rem; line-height: 1.35;
    }
    .tut-hero p.lead { font-size: 1.1rem; opacity: .92; max-width: 720px; }
    .tut-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.75rem; }
    .tut-actions .btn {
        border-radius: 999px; font-weight: 700; padding: .65rem 1.4rem;
        box-shadow: 0 8px 20px rgba(0,0,0,.15);
    }
    .sandbox-card {
        background: linear-gradient(180deg, #ffffff 0%, #f0fdfa 100%);
        border: 2px solid #5eead4; border-radius: 1.5rem; padding: 1.5rem;
        box-shadow: 0 16px 40px rgba(13, 148, 136, 0.15);
    }
    .scenario-btn {
        text-align: right; width: 100%; border: 1px solid #99f6e4; background: #fff;
        border-radius: 1rem; padding: .9rem 1rem; margin-bottom: .55rem;
        transition: .2s; cursor: pointer;
    }
    .scenario-btn:hover, .scenario-btn.active {
        background: #0d9488; color: #fff; border-color: #0d9488;
        transform: translateX(-3px);
    }
    .scenario-btn .goal { font-size: .82rem; opacity: .85; margin-top: .25rem; }
    .scenario-btn.active .goal { opacity: .95; }
    .sandbox-result-ok { background: #ecfdf5 !important; }
    .sandbox-result-bad { background: #fef2f2 !important; }
    .challenge-banner {
        background: #fff7ed; border: 1px dashed #fb923c; border-radius: 1rem;
        padding: 1rem 1.15rem; margin-bottom: 1rem;
    }
    .score-pill {
        display: inline-flex; align-items: center; gap: .4rem;
        background: #0f766e; color: #fff; font-weight: 800;
        padding: .35rem .9rem; border-radius: 999px; font-size: .9rem;
    }
    #sandbox-table tbody tr { transition: background .25s; }
    .tut-pulse { animation: tutPulse 1.6s ease-in-out infinite; }
    @keyframes tutPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(217, 119, 6, 0.45); }
        50% { box-shadow: 0 0 0 10px rgba(217, 119, 6, 0); }
    }
    .tut-toc {
        max-width: 1100px; margin: -2rem auto 2rem; padding: 0 1rem; position: relative; z-index: 2;
    }
    .tut-toc-card {
        background: var(--tut-surface); border-radius: 1.25rem;
        box-shadow: 0 16px 40px rgba(15, 42, 61, 0.1);
        padding: 1.25rem 1.5rem; display: flex; flex-wrap: wrap; gap: .6rem;
        border: 1px solid rgba(13, 148, 136, 0.15);
    }
    .tut-toc-card a {
        text-decoration: none; color: var(--tut-navy); font-weight: 600; font-size: .92rem;
        background: var(--tut-teal-soft); padding: .4rem .9rem; border-radius: 999px;
        transition: .2s ease;
    }
    .tut-toc-card a:hover { background: var(--tut-teal); color: #fff; }
    .tut-body { max-width: 1100px; margin: 0 auto; padding: 0 1rem; }
    .tut-section {
        background: var(--tut-surface); border-radius: 1.5rem; padding: 2rem;
        margin-bottom: 1.75rem; box-shadow: 0 10px 30px rgba(15,42,61,.06);
        border: 1px solid rgba(15,42,61,.05); scroll-margin-top: 90px;
    }
    .tut-section h2 {
        font-weight: 800; font-size: 1.55rem; color: var(--tut-navy);
        margin-bottom: 1rem; display: flex; align-items: center; gap: .65rem;
    }
    .tut-num {
        width: 2.4rem; height: 2.4rem; border-radius: 50%;
        background: linear-gradient(135deg, var(--tut-teal), #0f766e);
        color: #fff; display: inline-flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: 1rem; flex-shrink: 0;
    }
    .tut-figure {
        margin: 1.5rem 0; border-radius: 1.25rem; overflow: hidden;
        border: 1px solid rgba(15,42,61,.08); background: #f8fafc;
        box-shadow: 0 8px 24px rgba(15,42,61,.08);
    }
    .tut-figure img { width: 100%; height: auto; display: block; }
    .tut-figure figcaption {
        padding: .85rem 1.1rem; font-size: .92rem; color: #475569;
        background: #f1f5f9; border-top: 1px solid #e2e8f0;
    }
    .tut-callout {
        border-radius: 1rem; padding: 1.1rem 1.25rem; margin: 1.25rem 0;
        display: flex; gap: 1rem; align-items: flex-start;
    }
    .tut-callout.info { background: #ecfeff; border: 1px solid #a5f3fc; }
    .tut-callout.warn { background: var(--tut-amber-soft); border: 1px solid #fcd34d; }
    .tut-callout.success { background: #ecfdf5; border: 1px solid #6ee7b7; }
    .tut-callout .ico { font-size: 1.5rem; line-height: 1; }
    .example-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
    .example-card {
        border-radius: 1.1rem; padding: 1.25rem; border: 1px solid #e2e8f0;
        background: linear-gradient(180deg, #ffffff, #f8fafc);
        transition: transform .2s, box-shadow .2s; height: 100%;
    }
    .example-card:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(15,42,61,.1); }
    .example-card h3 { font-size: 1.05rem; font-weight: 800; color: var(--tut-teal); margin-bottom: .5rem; }
    .example-card .tag {
        display: inline-block; font-size: .75rem; font-weight: 700;
        background: var(--tut-teal-soft); color: #0f766e; padding: .15rem .55rem; border-radius: 999px; margin-bottom: .6rem;
    }
    .example-card .math {
        font-family: ui-monospace, monospace; direction: ltr; text-align: left;
        background: #0f2a3d; color: #99f6e4; padding: .65rem .8rem; border-radius: .65rem;
        font-size: .82rem; margin: .75rem 0; line-height: 1.45;
    }
    .impact-table { width: 100%; border-collapse: separate; border-spacing: 0; overflow: hidden; border-radius: 1rem; }
    .impact-table th, .impact-table td { padding: .85rem 1rem; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .impact-table th { background: var(--tut-navy); color: #fff; font-weight: 700; }
    .impact-table tr:nth-child(even) td { background: #f8fafc; }
    .step-list { counter-reset: step; list-style: none; padding: 0; margin: 0; }
    .step-list li {
        counter-increment: step; position: relative;
        padding: 1rem 1rem 1rem 3.5rem; margin-bottom: .75rem;
        background: #f8fafc; border-radius: 1rem; border: 1px solid #e2e8f0;
    }
    .step-list li::before {
        content: counter(step); position: absolute; right: 1rem; top: 1rem;
        width: 1.9rem; height: 1.9rem; border-radius: 50%;
        background: var(--tut-amber); color: #fff; font-weight: 800;
        display: flex; align-items: center; justify-content: center; font-size: .9rem;
    }
    html[dir="ltr"] .step-list li { padding: 1rem 1rem 1rem 3.5rem; }
    html[dir="ltr"] .step-list li::before { right: auto; left: 1rem; }
    .tut-footer-cta {
        background: linear-gradient(135deg, #0d9488, #1e3a5f); color: #fff;
        border-radius: 1.5rem; padding: 2rem; text-align: center;
        box-shadow: 0 16px 40px rgba(13,148,136,.3);
    }
    .tut-footer-cta .btn { border-radius: 999px; font-weight: 700; margin: .35rem; }
    @media (max-width: 640px) {
        .tut-section { padding: 1.35rem; }
        .step-list li { padding-right: 3.2rem; }
    }
</style>
@endpush

@section('content')
<div class="tut-wrap" dir="rtl" lang="ar">
    <header class="tut-hero animate__animated animate__fadeIn">
        <div class="tut-hero-inner">
            <span class="tut-badge"><i class="fas fa-graduation-cap"></i> دليل تدريبي — قسم براءات الاختراع</span>
            <h1>محرك تواريخ استحقاق الرسوم الرسمية<br><span style="opacity:.9;font-size:.7em;font-weight:600">من شهر ثابت… إلى قواعد ديناميكية تغطي كل الاحتمالات</span></h1>
            <p class="lead">
                هذا الدليل يشرح بلغة عملية كيف تعمل قواعد تاريخ الاستحقاق الجديدة، مع أمثلة رقمية واضحة،
                وكيف ينعكس ذلك على الطلبات، الرسوم السنوية، والتقارير داخل نظام AIPT.
            </p>
            <div class="tut-actions">
                <a href="#playground" class="btn btn-warning text-dark tut-pulse">
                    <i class="fas fa-flask me-1"></i> جرّب بنفسك الآن (بدون حفظ)
                </a>
                <a href="{{ route('patent.official-fees.index') }}" class="btn btn-light text-dark">
                    <i class="fas fa-cog me-1"></i> فتح الرسوم الرسمية
                </a>
                <a href="#examples" class="btn btn-outline-light">الأمثلة ↓</a>
            </div>
        </div>
    </header>

    <nav class="tut-toc" aria-label="فهرس الدليل">
        <div class="tut-toc-card">
            <a href="#playground" style="background:#fef3c7;color:#92400e;">🧪 تجربة يدوية</a>
            <a href="#why">لماذا التغيير؟</a>
            <a href="#engine">كيف يعمل المحرك؟</a>
            <a href="#examples">أمثلة عملية</a>
            <a href="#cases" style="background:#ede9fe;color:#5b21b6;">🔀 أكثر من قالب لنفس السنة</a>
            <a href="#howto">خطوات الاستخدام</a>
            <a href="#impact">الأثر على النظام</a>
            <a href="#reports">التقارير</a>
            <a href="#checklist">قائمة تحقق</a>
        </div>
    </nav>

    <div class="tut-body">
        {{-- Interactive playground FIRST --}}
        <section class="tut-section" id="playground">
            <h2><span class="tut-num">0</span> تجربة يدوية — تدرب قبل ما تشتغل على بيانات حقيقية</h2>
            <p>
                هذا صندوق رمل آمن: <strong>لا يحفظ شيئاً في قاعدة البيانات</strong>.
                اختر سيناريو جاهزاً، أو عدّل التواريخ والقواعد بنفسك، ثم اضغط «احسب» وشوف النتيجة.
                بعد ما تنجح بالسيناريوهات، ابدأ العمل الفعلي بثقة.
            </p>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="score-pill" id="sandbox-score"><i class="fas fa-trophy"></i> النجاح: <span id="score-count">0</span> / {{ count($sandboxScenarios) }}</span>
                <span class="small text-muted" id="sandbox-status">اختر سيناريو أو اضبط القيم يدوياً</span>
            </div>

            <div class="sandbox-card">
                <div class="row g-3">
                    <div class="col-lg-4">
                        <h5 class="fw-bold mb-2"><i class="fas fa-list-ol text-teal me-1"></i> سيناريوهات للتدريب</h5>
                        <p class="small text-muted">اضغط سيناريو ليُعبَّأ النموذج تلقائياً، ثم احسب وتحقق.</p>
                        @foreach($sandboxScenarios as $i => $scenario)
                            <button type="button" class="scenario-btn" data-scenario="{{ $scenario['id'] }}">
                                <strong>{{ $scenario['title'] }}</strong>
                                <div class="goal">{{ $scenario['goal'] }}</div>
                            </button>
                        @endforeach
                        <button type="button" class="btn btn-outline-secondary btn-sm w-100 mt-1" id="btn-reset-sandbox">
                            <i class="fas fa-undo me-1"></i> إعادة ضبط يدوي
                        </button>
                    </div>

                    <div class="col-lg-8">
                        <div class="challenge-banner" id="challenge-banner">
                            <strong id="challenge-title">لم يُختر سيناريو بعد</strong>
                            <div class="small mt-1" id="challenge-goal">يمكنك التجربة الحرة أو اختيار سيناريو من اليسار.</div>
                            <div class="small text-muted mt-1" id="challenge-hint"></div>
                        </div>

                        <form id="sandbox-form" onsubmit="return false;">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">أساس التاريخ</label>
                                    <select class="form-select" id="sb_base" name="due_base_date">
                                        @php
                                            $arBase = [
                                                'filing_date' => 'تاريخ الإيداع الوطني',
                                                'pct_date' => 'تاريخ PCT الدولي',
                                                'priority_date' => 'تاريخ الأولوية',
                                                'grant_date' => 'تاريخ المنح',
                                                'publication_date' => 'تاريخ النشر',
                                                'national_phase_entry_date' => 'دخول المرحلة الوطنية',
                                                'custom_date' => 'تاريخ مخصص',
                                            ];
                                        @endphp
                                        @foreach($dueBaseOptions as $key => $label)
                                            <option value="{{ $key }}">{{ $arBase[$key] ?? $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">صيغة السنوات</label>
                                    <select class="form-select" id="sb_formula" name="due_years_formula">
                                        @php
                                            $arFormula = [
                                                'fee_year' => 'سنة الرسوم N → أضف N سنوات',
                                                'fee_year_minus_one' => 'سنة الرسوم N → أضف N−1 (أسلوب EPO)',
                                                'fee_year_plus_offset' => 'سنة الرسوم N → أضف N + إزاحة',
                                                'fixed_offset' => 'إزاحة ثابتة فقط',
                                            ];
                                        @endphp
                                        @foreach($dueFormulaOptions as $key => $label)
                                            <option value="{{ $key }}">{{ $arFormula[$key] ?? $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">إزاحة السنوات</label>
                                    <input type="number" class="form-control" id="sb_years_offset" name="due_years_offset" value="0" min="-5" max="10">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">محاذاة اليوم</label>
                                    <select class="form-select" id="sb_day_rule" name="due_day_rule">
                                        @php
                                            $arDay = [
                                                'same_day' => 'نفس يوم الأساس',
                                                'end_of_month' => 'آخر يوم في الشهر (EPO)',
                                                'start_of_month' => 'أول يوم في الشهر',
                                                'fixed_day' => 'يوم ثابت',
                                                'end_of_year' => '31 ديسمبر',
                                            ];
                                        @endphp
                                        @foreach($dueDayRuleOptions as $key => $label)
                                            <option value="{{ $key }}">{{ $arDay[$key] ?? $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">فرض شهر (اختياري)</label>
                                    <select class="form-select" id="sb_force_month" name="due_force_month">
                                        <option value="">— بدون —</option>
                                        @foreach($months as $num => $name)
                                            <option value="{{ $num }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="sb_grace" name="due_grace_enabled" value="1">
                                        <label class="form-check-label" for="sb_grace">تفعيل فترة السماح</label>
                                    </div>
                                </div>
                                <div class="col-md-4" id="sb-grace-fields">
                                    <label class="form-label">مدة السماح</label>
                                    <input type="number" class="form-control" id="sb_grace_amount" value="6" min="0">
                                </div>
                                <div class="col-md-4" id="sb-grace-unit-wrap">
                                    <label class="form-label">وحدة السماح</label>
                                    <select class="form-select" id="sb_grace_unit">
                                        <option value="months">أشهر</option>
                                        <option value="days">أيام</option>
                                    </select>
                                </div>
                                <div class="col-md-4" id="sb-grace-end-wrap">
                                    <label class="form-label">نهاية السماح</label>
                                    <select class="form-select" id="sb_grace_end">
                                        <option value="same_day">نفس اليوم بعد المدة</option>
                                        <option value="end_of_month">آخر يوم في ذلك الشهر</option>
                                    </select>
                                </div>

                                <div class="col-12"><hr class="my-2"><strong class="text-teal">تواريخ العيّنة (جرّب تغييرها)</strong></div>
                                <div class="col-md-4">
                                    <label class="form-label">تاريخ الإيداع</label>
                                    <input type="date" class="form-control" id="sb_filing" value="2020-03-15">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">تاريخ PCT</label>
                                    <input type="date" class="form-control" id="sb_pct" value="2019-06-10">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">تاريخ الأولوية</label>
                                    <input type="date" class="form-control" id="sb_priority">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">تاريخ المنح</label>
                                    <input type="date" class="form-control" id="sb_grant">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">تاريخ النشر</label>
                                    <input type="date" class="form-control" id="sb_publication">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">من سنة</label>
                                    <input type="number" class="form-control" id="sb_from" value="1" min="1" max="20">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">إلى سنة</label>
                                    <input type="number" class="form-control" id="sb_to" value="5" min="1" max="20">
                                </div>

                                <div class="col-12 d-flex flex-wrap gap-2 mt-2">
                                    <button type="button" class="btn btn-primary btn-lg" id="btn-sandbox-calc">
                                        <i class="fas fa-calculator me-1"></i> احسب التواريخ
                                    </button>
                                    <button type="button" class="btn btn-success btn-lg" id="btn-sandbox-check" disabled>
                                        <i class="fas fa-check-double me-1"></i> تحقق من السيناريو
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="mt-3 small text-muted" id="sandbox-summary"></div>
                        <div class="alert d-none mt-2" id="sandbox-feedback" role="alert"></div>

                        <div class="table-responsive mt-2">
                            <table class="table table-bordered table-sm align-middle mb-0" id="sandbox-table">
                                <thead class="table-dark">
                                    <tr>
                                        <th>السنة</th>
                                        <th>تاريخ الاستحقاق</th>
                                        <th>نهاية السماح</th>
                                        <th>الأساس المستخدم</th>
                                        <th>الشرح</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="5" class="text-center text-muted py-4">اضغط «احسب التواريخ» لعرض النتائج هنا</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tut-callout success mt-3">
                <div class="ico">🎯</div>
                <div>
                    <strong>هدف التدريب:</strong> أنجز السيناريوهات الخمسة (النجمات في شريط النجاح).
                    بعدها تكون جاهزاً لتعديل القواعد الحقيقية من شاشة الرسوم الرسمية.
                </div>
            </div>
        </section>
        {{-- 1 Why --}}
        <section class="tut-section" id="why">
            <h2><span class="tut-num">1</span> لماذا كان النظام السابق غير كافٍ؟</h2>
            <p>
                سابقاً كانت كل قاعدة رسوم رسمية تعتمد على <strong>شهر ميلادي ثابت فقط</strong>
                (مثل: دائماً أبريل). هذا لا يطابق واقع مكاتب البراءات حول العالم، حيث يختلف أساس الحساب:
            </p>
            <ul>
                <li>بعض الدول من <strong>تاريخ الإيداع الوطني</strong></li>
                <li>أخرى من <strong>تاريخ PCT الدولي</strong> أو <strong>الأولوية</strong></li>
                <li>بعضها من <strong>تاريخ المنح / التسجيل</strong> أو <strong>النشر</strong></li>
                <li>مكتب الأوروبي (EPO) يستحق في <strong>آخر يوم من شهر ذكرى الإيداع</strong></li>
                <li>بعض الأنظمة تبدأ الرسوم بعد <strong>PCT + سنتين</strong> ثم سنوياً</li>
            </ul>

            <figure class="tut-figure">
                <img src="{{ asset('module-assets/patent/images/tutorials/tutorial-old-vs-new.png') }}"
                     alt="مقارنة النظام القديم الثابت بالمحرك الديناميكي الجديد">
                <figcaption>
                    <strong>قبل وبعد:</strong> اليسار = شهر ثابت محدود · اليمين = مسارات مرنة (إيداع، EPO، PCT+2، المنح).
                </figcaption>
            </figure>

            <div class="tut-callout warn">
                <div class="ico">⚠️</div>
                <div>
                    <strong>أثر الخطأ:</strong> تاريخ استحقاق خاطئ يعني تذكيراً متأخراً، غرامات تأخير،
                    أو دفع مبكر بلا داعٍ — وينعكس مباشرة على لوحة الرسوم السنوية والتقارير المالية.
                </div>
            </div>
        </section>

        {{-- 2 Engine --}}
        <section class="tut-section" id="engine">
            <h2><span class="tut-num">2</span> كيف يعمل محرك تواريخ الاستحقاق؟</h2>
            <p>
                لكل قاعدة في <code>/patents/official-fees</code> يمكنك تعريف JSON منطقي اسمه
                <strong>due_date_rules</strong> يحدد:
            </p>
            <div class="example-grid mb-3">
                <div class="example-card">
                    <span class="tag">الأساس</span>
                    <h3>Base Date</h3>
                    <p class="mb-0 small">الإيداع · PCT · الأولوية · المنح · النشر · دخول المرحلة الوطنية · تاريخ مخصص</p>
                </div>
                <div class="example-card">
                    <span class="tag">الاحتياطي</span>
                    <h3>Fallbacks</h3>
                    <p class="mb-0 small">إذا غاب الأساس المفضّل، يُستخدم التالي تلقائياً مع تنبيه في المعاينة.</p>
                </div>
                <div class="example-card">
                    <span class="tag">الصيغة</span>
                    <h3>Years Formula</h3>
                    <p class="mb-0 small">سنة الرسوم N · N−1 (أسلوب EPO) · N+إزاحة · إزاحة ثابتة</p>
                </div>
                <div class="example-card">
                    <span class="tag">اليوم</span>
                    <h3>Day Rule</h3>
                    <p class="mb-0 small">نفس اليوم · آخر يوم بالشهر · أول يوم · يوم ثابت · 31 ديسمبر</p>
                </div>
            </div>

            <figure class="tut-figure">
                <img src="{{ asset('module-assets/patent/images/tutorials/tutorial-due-date-engine.png') }}"
                     alt="مخطط محرك حساب تاريخ الاستحقاق">
                <figcaption>
                    المحرك يجمع تواريخ الطلب (إيداع / PCT / منح) مع قاعدة الدولة → ينتج تاريخ الاستحقاق ونهاية فترة السماح.
                </figcaption>
            </figure>

            <div class="tut-callout info">
                <div class="ico">💡</div>
                <div>
                    <strong>قوالب جاهزة (Presets):</strong> ذكرى الإيداع · أسلوب EPO · ذكرى PCT ·
                    PCT+2 · ذكرى المنح · ذكرى النشر · الأولوية · الشهر الثابت القديم. طبّق القالب ثم عدّل أي حقل.
                </div>
            </div>
        </section>

        {{-- 3 Examples --}}
        <section class="tut-section" id="examples">
            <h2><span class="tut-num">3</span> أمثلة عملية بأرقام</h2>
            <p class="text-muted">افترض أن سنة الرسوم = السنة الثالثة ما لم يُذكر غير ذلك.</p>

            <div class="example-grid">
                <div class="example-card">
                    <span class="tag">مثال أ</span>
                    <h3>ذكرى الإيداع الوطني</h3>
                    <p class="small">دول كثيرة: الاستحقاق في ذكرى الإيداع.</p>
                    <div class="math">
Filing: 2020-03-15<br>
Formula: fee_year (+N)<br>
Year 3 → 2023-03-15
                    </div>
                    <p class="small mb-0"><strong>في النظام:</strong> أساس = تاريخ الإيداع · صيغة = سنة الرسوم · يوم = نفس اليوم.</p>
                </div>

                <div class="example-card">
                    <span class="tag">مثال ب — EPO</span>
                    <h3>آخر يوم من شهر الذكرى</h3>
                    <p class="small">قاعدة 51 EPC: رسوم السنة 3 تستحق في آخر يوم من شهر الذكرى الثانية.</p>
                    <div class="math">
Filing: 2020-03-15<br>
Formula: fee_year − 1<br>
Day: end_of_month<br>
Year 3 → 2022-03-31<br>
Grace 6m EOM → 2022-09-30
                    </div>
                    <p class="small mb-0">استخدم القالب <strong>EPO-style</strong>.</p>
                </div>

                <div class="example-card">
                    <span class="tag">مثال ج</span>
                    <h3>PCT + سنتان ثم سنوياً</h3>
                    <p class="small">السنة 1 عند PCT+2، السنة 2 عند PCT+3…</p>
                    <div class="math">
PCT: 2019-06-10<br>
Formula: fee_year + 1<br>
Year 1 → 2021-06-10<br>
Year 2 → 2022-06-10<br>
Year 3 → 2023-06-10
                    </div>
                    <p class="small mb-0">القالب: <strong>PCT filing + 2 years</strong>.</p>
                </div>

                <div class="example-card">
                    <span class="tag">مثال د</span>
                    <h3>من تاريخ المنح</h3>
                    <p class="small">بعض الولايات تحسب من المنح لا من الإيداع.</p>
                    <div class="math">
Grant: 2021-08-01<br>
Fallback: Filing<br>
Year 1 → 2022-08-01
                    </div>
                    <p class="small mb-0">إن غاب المنح يُستخدم الإيداع أو PCT تلقائياً مع تحذير في المعاينة.</p>
                </div>

                <div class="example-card">
                    <span class="tag">مثال هـ — قديم</span>
                    <h3>إجبار شهر ثابت (أبريل)</h3>
                    <p class="small">السلوك السابق: سنة الذكرى + شهر مفروض.</p>
                    <div class="math">
Filing: 2020-11-28<br>
Force month: April<br>
Year 2 → 2022-04-28
                    </div>
                    <p class="small mb-0">ما زال متاحاً عبر «Force calendar month» للتوافق مع بياناتكم الحالية.</p>
                </div>

                <div class="example-card">
                    <span class="tag">مثال و</span>
                    <h3>النشر الدولي</h3>
                    <p class="small">أنماط شبيهة ببعض الدول (مثل أنماط مرتبطة بالنشر).</p>
                    <div class="math">
Publication: 2018-05-20<br>
Formula: fee_year − 1<br>
Year 5 → 2022-05-20
                    </div>
                    <p class="small mb-0">احفظ تاريخ النشر في تفاصيل الدولة عند توفره.</p>
                </div>
            </div>

            <div class="tut-callout success mt-3">
                <div class="ico">✅</div>
                <div>
                    <strong>نصيحة ذهبية:</strong> قبل الحفظ استخدم زر
                    <em>«معاينة تواريخ الاستحقاق»</em> مع تواريخ تجريبية لنفس الدولة —
                    سترى السنوات 1…N مع شرح كل سطر والتحذيرات إن وُجدت.
                </div>
            </div>
        </section>

        {{-- 4 Cases --}}
        <section class="tut-section" id="cases">
            <h2><span class="tut-num">4</span> أكثر من قالب لنفس السنة — «الحالات»</h2>
            <p>
                أحياناً نفس سنة الرسوم لنفس الدولة تُحسب بطريقة مختلفة حسب الطلب نفسه:
                طلب PCT يُحسب من تاريخ PCT وطلب عادي من تاريخ الإيداع، طلب ممنوح له قاعدة إضافية،
                طلب جزئي (Divisional) له حساب خاص، أو طلبات أُودعت قبل تغيير القانون.
            </p>
            <div class="tut-callout warn">
                <div class="ico">🚫</div>
                <div>
                    <strong>لا تُنشئ «السنة 2» ثلاث مرات.</strong>
                    تبقى قاعدة واحدة لكل (دولة + نوع طالب + سنة)، وداخلها تضيف <strong>حالات</strong>.
                    النظام يختار الحالة المناسبة تلقائياً لكل طلب.
                </div>
            </div>

            <div class="example-grid mb-3">
                <div class="example-card">
                    <span class="tag">1 — الحساب الافتراضي</span>
                    <h3>الحقول الموجودة أصلاً</h3>
                    <p class="small mb-0">يُستخدم لأي طلب لا تنطبق عليه أي حالة، أو عند عدم وجود حالات. القواعد القديمة كلها تعمل به كما هي.</p>
                </div>
                <div class="example-card">
                    <span class="tag">2 — «متى» (الشروط)</span>
                    <h3>كل الشروط المختارة يجب أن تتحقق</h3>
                    <p class="small mb-0">
                        المسار (PCT / عادي / Validation…) · طلب أصلي أم جزئي ·
                        يحتوي على تواريخ معينة (مثل المنح) · لا يحتوي على تواريخ · نطاق تاريخ (مثل: إيداع قبل 2020-01-01).
                    </p>
                </div>
                <div class="example-card">
                    <span class="tag">3 — «ثم احسب»</span>
                    <h3>حساب كامل خاص بالحالة</h3>
                    <p class="small mb-0">نفس حقول الحساب (الأساس، الصيغة، اليوم، السماح) — ويمكن تعبئتها من قالب جاهز لكل حالة على حدة.</p>
                </div>
                <div class="example-card">
                    <span class="tag">4 — مقارنة بحساب ثانٍ (اختياري)</span>
                    <h3>الأبعد أو الأقرب بين تاريخين</h3>
                    <p class="small mb-0">مثال: الأبعد بين ذكرى PCT و«تاريخ المنح + 3 أشهر». إن لم يوجد تاريخ المنح يُستخدم الحساب الأول مع تحذير.</p>
                </div>
            </div>

            <h3 class="h5 fw-bold mt-4">مثال: السعودية — السنة 2 — كل الحالات معاً</h3>
            <div class="table-responsive">
                <table class="impact-table">
                    <thead>
                        <tr><th style="width:8%">الترتيب</th><th style="width:20%">الحالة</th><th>متى؟</th><th>كيف يُحسب؟</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>1</td><td>قانون قديم</td><td>الإيداع حتى 2019-12-31</td><td>ذكرى الإيداع مع إجبار شهر أبريل</td></tr>
                        <tr><td>2</td><td>طلب جزئي</td><td>Divisional</td><td>ذكرى الإيداع N−1 · آخر يوم في الشهر (من تواريخه هو)</td></tr>
                        <tr><td>3</td><td>PCT ممنوح</td><td>المسار PCT <strong>و</strong> يوجد تاريخ منح</td><td>الأبعد بين ذكرى PCT و«المنح + 3 أشهر»</td></tr>
                        <tr><td>4</td><td>PCT</td><td>المسار PCT</td><td>ذكرى PCT (احتياطي: الإيداع)</td></tr>
                        <tr><td>—</td><td>الافتراضي</td><td>أي طلب آخر</td><td>ذكرى الإيداع</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="tut-callout info">
                <div class="ico">⬆️</div>
                <div>
                    <strong>الترتيب مهم — أول حالة تنطبق هي التي تُستخدم.</strong>
                    ضع الحالة الأكثر تحديداً في الأعلى: «PCT ممنوح» قبل «PCT».
                    لو عكست الترتيب، النظام <strong>يرفض الحفظ</strong> ويخبرك أن الحالة لن تُستخدم أبداً.
                    ويرفض أيضاً الشروط المتناقضة (مثل: يحتوي على تاريخ المنح ولا يحتوي عليه).
                </div>
            </div>

            {{-- Mini lab --}}
            <div class="sandbox-card mt-3" id="cases-lab">
                <h3 class="h6 fw-bold mb-1"><i class="fas fa-vial me-1"></i> معمل الحالات — أي حالة ستُختار؟</h3>
                <p class="small text-muted mb-3">الحالات الأربع في الجدول أعلاه محمّلة هنا. غيّر بيانات الطلب وشاهد الحالة المختارة وتاريخ الاستحقاق (لا يتم حفظ أي شيء).</p>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-cases-demo="regular">طلب عادي</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-cases-demo="pct">PCT غير ممنوح</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-cases-demo="pct_granted">PCT ممنوح</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-cases-demo="divisional">طلب جزئي</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-cases-demo="old_law">إيداع قديم (2018)</button>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label small">المسار</label>
                        <select class="form-select form-select-sm" id="cl_route">
                            <option value="">غير معروف</option>
                            <option value="PCT">PCT</option>
                            <option value="Regular" selected>عادي / باريس</option>
                            <option value="Validation">Validation</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">نوع الطلب</label>
                        <select class="form-select form-select-sm" id="cl_divisional">
                            <option value="0">أصلي</option>
                            <option value="1">جزئي</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">تاريخ الإيداع</label>
                        <input type="date" class="form-control form-control-sm" id="cl_filing" value="2021-05-10">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">تاريخ PCT</label>
                        <input type="date" class="form-control form-control-sm" id="cl_pct" value="2020-02-01">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">تاريخ المنح</label>
                        <input type="date" class="form-control form-control-sm" id="cl_grant">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small">السنة</label>
                        <input type="number" class="form-control form-control-sm" id="cl_year" value="2" min="1" max="20">
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-sm btn-primary w-100" id="cl_run"><i class="fas fa-play"></i></button>
                    </div>
                </div>

                <div class="mt-3 p-3 rounded border bg-white" id="cl_result">
                    <span class="text-muted small">اختر مثالاً أو اضغط ▶</span>
                </div>
            </div>

            <div class="tut-callout success mt-3">
                <div class="ico">👤</div>
                <div>
                    <strong>نوع الطالب يُحدد من تفاصيل الدولة في الطلب.</strong>
                    في صفحة تعديل تفاصيل الدولة يوجد حقل <em>«نوع مقدم الطلب»</em> (شركة / فرد) — يختار جدول الرسوم الصحيح تلقائياً
                    في كل مكان (الرسوم السنوية، الإضافة السريعة، التقارير). إن تُرك فارغاً تُستخدم رسوم الشركات.
                    المسار يؤخذ من تفاصيل الدولة، وإن كان فارغاً فمن الطلب الرئيسي (باريس = عادي).
                    الطلب الجزئي يستخدم تواريخه هو فقط، ويرث المسار ونوع الطالب من الطلب الأصلي.
                </div>
            </div>
        </section>

        {{-- 5 How to --}}
        <section class="tut-section" id="howto">
            <h2><span class="tut-num">5</span> خطوات الاستخدام داخل الشاشة</h2>
            <ol class="step-list">
                <li>
                    افتح <strong>الرسوم الرسمية</strong> ثم أنشئ أو عدّل قاعدة (دولة + نوع طالب + سنة رسوم + المبلغ).
                </li>
                <li>
                    في بطاقة <strong>قواعد حساب تاريخ الاستحقاق</strong> اختر قالباً جاهزاً أو اضبط الأساس والصيغة ويوم الاستحقاق وفترة السماح.
                </li>
                <li>
                    إن كانت نفس السنة تُحسب بطرق مختلفة (PCT / عادي / جزئي / ممنوح…) اضغط <strong>إضافة حالة</strong>
                    في قسم «الحالات» وحدد الشروط والحساب لكل حالة، ورتّبها من الأكثر تحديداً للأعم.
                </li>
                <li>
                    أدخل تواريخ عيّنة (إيداع، PCT، منح…) واختر المسار ونوع الطلب، ثم اضغط <strong>معاينة</strong> —
                    سترى الحالة المستخدمة لكل سنة وسبب اختيارها.
                </li>
                <li>
                    فعّل اختيارياً: <strong>تطبيق القواعد على كل سنوات الرسوم</strong> لنفس الدولة ونوع الطالب
                    (موصى به: الصيغة واحدة والمبلغ يختلف حسب السنة).
                </li>
                <li>
                    احفظ. القواعد القديمة الـ 1612 نُقلت تلقائياً لسلوك الشهر الثابت السابق حتى تعدّلها.
                </li>
            </ol>
            <p class="mb-0">
                الرابط المباشر للتحرير:
                <a href="{{ url('/patents/official-fees') }}">/patents/official-fees</a>
            </p>
        </section>

        {{-- 5 Impact --}}
        <section class="tut-section" id="impact">
            <h2><span class="tut-num">6</span> كيف يؤثر على الطلبات والرسوم السنوية؟</h2>

            <figure class="tut-figure">
                <img src="{{ asset('module-assets/patent/images/tutorials/tutorial-app-impact-flow.png') }}"
                     alt="تدفق الأثر من الطلب حتى التقارير">
                <figcaption>
                    سلسلة التشغيل: تواريخ الدولة في الطلب → قاعدة الرسوم الرسمية → تاريخ الاستحقاق المحسوب →
                    موعد الرسوم السنوية → تأكيد العميل → التقارير.
                </figcaption>
            </figure>

            <div class="table-responsive">
                <table class="impact-table">
                    <thead>
                        <tr>
                            <th style="width:28%">المكوّن</th>
                            <th>ماذا يتغيّر عملياً؟</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>تفاصيل الدولة في الطلب</strong><br><small class="text-muted">Country details</small></td>
                            <td>
                                تواريخ الإيداع / PCT / الأولوية / المنح / النشر / دخول المرحلة الوطنية
                                تُغذي المحرك. بدونها قد يُستخدم الاحتياطي أو تفشل المعاينة.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>إنشاء موعد رسوم سنوية</strong><br><small class="text-muted">Annual fees management</small></td>
                            <td>
                                عند حساب الرسوم عبر <code>calculateFees</code> يُفضَّل محرك الرسوم الرسمية
                                فيحدد <em>due_date</em> و<em>grace_period_end</em> بدل المعادلة الثابتة القديمة.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>الغرامات / الجزاءات</strong><br><small class="text-muted">Penalty tiers</small></td>
                            <td>
                                جزاءات التأخير تُحسب من تاريخ الاستحقاق (أو نهاية السماح).
                                تاريخ أدق = شريحة غرامة أدق عند السداد المتأخر.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>تأكيد العميل</strong></td>
                            <td>
                                رسائل التذكير وطلبات التأكيد تعتمد على الاستحقاق الصحيح؛
                                تقليل المواعيد «الخاطئة» في لوحة تأكيد العملاء.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>المعاملات المالية</strong></td>
                            <td>
                                عند إنشاء معاملة من موعد الرسوم السنوية، المبلغ والعملة يأتيان من القاعدة الرسمية،
                                والتوقيت التشغيلي من تاريخ الاستحقاق المحسوب.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 6 Reports --}}
        <section class="tut-section" id="reports">
            <h2><span class="tut-num">7</span> الأثر على التقارير والتحليلات</h2>
            <p>التقارير لا تتغير «شكلها»، لكن <strong>جودة الأرقام</strong> تتحسن لأن المدخلات صارت أدق:</p>
            <div class="example-grid">
                <div class="example-card">
                    <h3>لوحة الرسوم السنوية</h3>
                    <p class="small mb-0">عدادات «خلال 30/60/90 يوماً» و«متأخر» تعتمد على <code>due_date</code> — قواعد صحيحة = أولويات عمل صحيحة للفريق.</p>
                </div>
                <div class="example-card">
                    <h3>تقارير الملخص والمالية</h3>
                    <p class="small mb-0">تجميع المستحقات حسب الفترة والدولة يعكس مواعيد حقيقية، ما يحسّن التوقع النقدي والفواتير.</p>
                </div>
                <div class="example-card">
                    <h3>احتمالية السداد / Analytics</h3>
                    <p class="small mb-0">نماذج «قرب الاستحقاق» و«التأخير» تصبح ذات معنى فقط إذا كان تاريخ الاستحقاق مطابقاً لمكتب الدولة.</p>
                </div>
                <div class="example-card">
                    <h3>تصدير Excel / PDF</h3>
                    <p class="small mb-0">أعمدة تاريخ الاستحقاق ونهاية السماح في الصادرات تتبع نفس المحرك — مفيد لمراجعة العملاء والشركاء.</p>
                </div>
            </div>

            <div class="tut-callout info mt-3">
                <div class="ico">📊</div>
                <div>
                    <strong>سيناريو سريع:</strong> دولة كانت تُحسب خطأً من شهر ثابت بينما المكتب يعتمد PCT.
                    بعد تصحيح القاعدة، مواعيد «متأخر» قد تختفي أو تظهر لم تكن ظاهرة — هذا تصحيح بيانات وليس خلل تقارير.
                </div>
            </div>
        </section>

        {{-- 7 Checklist --}}
        <section class="tut-section" id="checklist">
            <h2><span class="tut-num">8</span> قائمة تحقق قبل اعتماد دولة</h2>
            <ul>
                <li>✔ تحديد أساس التاريخ الصحيح من ممارسة الدولة / الوكيل</li>
                <li>✔ إن اختلف الحساب حسب المسار / الجزئي / المنح: إضافة حالات مرتّبة بدل تكرار السنة</li>
                <li>✔ تحديد «نوع مقدم الطلب» و«المسار» في تفاصيل الدولة للطلبات النشطة</li>
                <li>✔ اختيار الصيغة (N أو N−1 أو N+إزاحة) ومعاينة 5 سنوات على الأقل</li>
                <li>✔ ضبط يوم الاستحقاق (نفس اليوم / آخر الشهر…) وفترة السماح إن وُجدت</li>
                <li>✔ تطبيق القواعد على كل السنوات لنفس الدولة + نوع الطالب</li>
                <li>✔ التأكد من اكتمال تواريخ الدولة في الطلبات النشطة</li>
                <li>✔ مراجعة لوحة الرسوم السنوية بعد إعادة حساب عيّنة مواعيد</li>
            </ul>
        </section>

        <div class="tut-footer-cta">
            <h3 class="mb-2" style="font-weight:800">خلصت التجربة اليدوية؟</h3>
            <p class="mb-3 opacity-90">الآن طبّق نفس المنطق على القواعد الحقيقية — ابدأ بدولة واحدة وعاين قبل الحفظ.</p>
            <a href="#playground" class="btn btn-warning text-dark btn-lg">ارجع للتجربة</a>
            <a href="{{ route('patent.official-fees.index') }}" class="btn btn-light btn-lg">إدارة الرسوم الرسمية</a>
            <a href="{{ route('patent.annual-fees-management.dashboard') }}" class="btn btn-outline-light btn-lg">لوحة الرسوم السنوية</a>
        </div>
    </div>
</div>

<script>
window.TUTORIAL_SANDBOX = {
    previewUrl: @json($previewUrl),
    scenarios: @json($sandboxScenarios),
    csrf: @json(csrf_token()),
};
</script>
<script>
(function () {
    const cfg = window.TUTORIAL_SANDBOX || {};
    const scenarios = Object.fromEntries((cfg.scenarios || []).map(s => [s.id, s]));
    let activeId = null;
    let lastYears = [];
    const solved = new Set(JSON.parse(localStorage.getItem('official_fee_tutorial_solved') || '[]'));

    function $(id) { return document.getElementById(id); }

    function updateScore() {
        $('score-count').textContent = String(solved.size);
        localStorage.setItem('official_fee_tutorial_solved', JSON.stringify([...solved]));
    }

    function setGraceVisibility() {
        const on = $('sb_grace')?.checked;
        ['sb-grace-fields', 'sb-grace-unit-wrap', 'sb-grace-end-wrap'].forEach(id => {
            const el = $(id);
            if (el) el.style.opacity = on ? '1' : '0.45';
        });
    }

    function loadScenario(id) {
        const s = scenarios[id];
        if (!s) return;
        activeId = id;
        document.querySelectorAll('.scenario-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.scenario === id);
        });
        $('challenge-title').textContent = s.title;
        $('challenge-goal').textContent = 'المطلوب: ' + s.goal;
        $('challenge-hint').textContent = 'تلميح: ' + (s.hint || '');
        $('btn-sandbox-check').disabled = false;
        $('sandbox-feedback').className = 'alert d-none mt-2';

        const c = s.config || {};
        $('sb_base').value = c.due_base_date || 'filing_date';
        $('sb_formula').value = c.due_years_formula || 'fee_year';
        $('sb_years_offset').value = c.due_years_offset ?? 0;
        $('sb_day_rule').value = c.due_day_rule || 'same_day';
        $('sb_force_month').value = c.due_force_month ?? '';
        $('sb_grace').checked = !!c.due_grace_enabled;
        $('sb_grace_amount').value = c.due_grace_amount ?? 6;
        $('sb_grace_unit').value = c.due_grace_unit || 'months';
        $('sb_grace_end').value = c.due_grace_end_rule || 'end_of_month';

        const d = s.dates || {};
        $('sb_filing').value = d.filing_date || '';
        $('sb_pct').value = d.pct_date || '';
        $('sb_priority').value = d.priority_date || '';
        $('sb_grant').value = d.grant_date || '';
        $('sb_publication').value = d.publication_date || '';
        $('sb_from').value = 1;
        $('sb_to').value = 5;
        setGraceVisibility();
        $('sandbox-status').textContent = 'تم تحميل السيناريو — اضغط «احسب التواريخ» ثم «تحقق»';
    }

    function collectFormData() {
        const fd = new FormData();
        fd.append('due_base_date', $('sb_base').value);
        fd.append('due_years_formula', $('sb_formula').value);
        fd.append('due_years_offset', $('sb_years_offset').value || '0');
        fd.append('due_day_rule', $('sb_day_rule').value);
        if ($('sb_force_month').value) fd.append('due_force_month', $('sb_force_month').value);
        fd.append('due_grace_enabled', $('sb_grace').checked ? '1' : '0');
        fd.append('due_grace_amount', $('sb_grace_amount').value || '0');
        fd.append('due_grace_unit', $('sb_grace_unit').value);
        fd.append('due_grace_end_rule', $('sb_grace_end').value);

        // Always send sensible fallbacks for sandbox
        ['filing_date', 'pct_date', 'priority_date', 'grant_date'].forEach(k => fd.append('due_base_fallbacks[]', k));

        const dates = {
            filing_date: 'sb_filing',
            pct_date: 'sb_pct',
            priority_date: 'sb_priority',
            grant_date: 'sb_grant',
            publication_date: 'sb_publication',
        };
        Object.entries(dates).forEach(([key, id]) => {
            if ($(id).value) fd.append(key, $(id).value);
        });
        fd.append('from_year', $('sb_from').value || '1');
        fd.append('to_year', $('sb_to').value || '5');
        fd.append('_token', cfg.csrf);
        return fd;
    }

    async function calculate() {
        const tbody = document.querySelector('#sandbox-table tbody');
        const summary = $('sandbox-summary');
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">جاري الحساب…</td></tr>';
        try {
            const res = await fetch(cfg.previewUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: collectFormData(),
            });
            const data = await res.json();
            if (!data.success) {
                tbody.innerHTML = `<tr><td colspan="5" class="text-danger text-center">${data.message || 'فشل الحساب'}</td></tr>`;
                summary.textContent = '';
                lastYears = [];
                return;
            }
            summary.innerHTML = '<strong>ملخص القاعدة:</strong> ' + (data.summary || '');
            lastYears = data.years || [];
            if (!lastYears.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">لا نتائج</td></tr>';
                return;
            }
            tbody.innerHTML = lastYears.map(y => {
                if (y.error) {
                    return `<tr class="sandbox-result-bad"><td>${y.fee_year}</td><td colspan="4" class="text-danger">${y.error}</td></tr>`;
                }
                const warn = (y.warnings && y.warnings.length)
                    ? `<div class="text-warning small mt-1">⚠ ${y.warnings.join(' · ')}</div>` : '';
                return `<tr>
                    <td><strong>${y.fee_year}</strong></td>
                    <td dir="ltr">${y.due_date || '—'}</td>
                    <td dir="ltr">${y.grace_period_end || '—'}</td>
                    <td><code>${y.base_date_used || ''}</code><br><small dir="ltr">${y.base_date_value || ''}</small></td>
                    <td><small>${y.explanation || ''}</small>${warn}</td>
                </tr>`;
            }).join('');
            $('sandbox-status').textContent = 'تم الحساب — يمكنك التحقق من السيناريو إن وُجد';
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-danger text-center">${e.message}</td></tr>`;
            lastYears = [];
        }
    }

    function findYear(n) {
        return lastYears.find(y => Number(y.fee_year) === Number(n));
    }

    function checkScenario() {
        const box = $('sandbox-feedback');
        if (!activeId || !scenarios[activeId]) {
            box.className = 'alert alert-warning mt-2';
            box.textContent = 'اختر سيناريو أولاً من القائمة.';
            return;
        }
        if (!lastYears.length) {
            box.className = 'alert alert-warning mt-2';
            box.textContent = 'احسب التواريخ أولاً ثم اضغط تحقق.';
            return;
        }

        const s = scenarios[activeId];
        const fails = [];

        if (s.expect_year1) {
            const y = findYear(1);
            if (!y || y.due_date !== s.expect_year1) {
                fails.push(`السنة 1 يجب أن تكون ${s.expect_year1} (عندك: ${y?.due_date || '—'})`);
            }
        }
        if (s.expect_year2) {
            const y = findYear(2);
            if (!y || y.due_date !== s.expect_year2) {
                fails.push(`السنة 2 يجب أن تكون ${s.expect_year2} (عندك: ${y?.due_date || '—'})`);
            }
        }
        if (s.expect_year3) {
            const y = findYear(3);
            if (!y || y.due_date !== s.expect_year3) {
                fails.push(`السنة 3 يجب أن تكون ${s.expect_year3} (عندك: ${y?.due_date || '—'})`);
            }
            if (s.expect_grace3) {
                if (!y || y.grace_period_end !== s.expect_grace3) {
                    fails.push(`نهاية السماح للسنة 3 يجب أن تكون ${s.expect_grace3} (عندك: ${y?.grace_period_end || '—'})`);
                }
            }
        }
        if (s.expect_warning) {
            const anyWarn = lastYears.some(y => y.warnings && y.warnings.length);
            if (!anyWarn) {
                fails.push('المفروض يظهر تحذير لأن تاريخ المنح ناقص وتم استخدام الاحتياطي.');
            }
        }

        if (fails.length) {
            box.className = 'alert alert-danger mt-2';
            box.innerHTML = '<strong>لسه مش مطابق ✋</strong><ul class="mb-0 mt-2">' +
                fails.map(f => `<li>${f}</li>`).join('') + '</ul>';
            document.querySelectorAll('#sandbox-table tbody tr').forEach(tr => tr.classList.add('sandbox-result-bad'));
        } else {
            solved.add(activeId);
            updateScore();
            box.className = 'alert alert-success mt-2';
            box.innerHTML = '<strong>ممتاز! نجحت في هذا السيناريو ✅</strong><br>جرّب السيناريو التالي، أو ابدأ العمل الحقيقي.';
            document.querySelectorAll('#sandbox-table tbody tr').forEach(tr => {
                tr.classList.remove('sandbox-result-bad');
                tr.classList.add('sandbox-result-ok');
            });
            $('sandbox-status').textContent = `نجاح ${solved.size} من ${Object.keys(scenarios).length}`;
        }
    }

    function resetManual() {
        activeId = null;
        document.querySelectorAll('.scenario-btn').forEach(b => b.classList.remove('active'));
        $('challenge-title').textContent = 'وضع حر';
        $('challenge-goal').textContent = 'عدّل أي قيم واحسب — التحقق متاح فقط مع سيناريو.';
        $('challenge-hint').textContent = '';
        $('btn-sandbox-check').disabled = true;
        $('sb_base').value = 'filing_date';
        $('sb_formula').value = 'fee_year';
        $('sb_years_offset').value = 0;
        $('sb_day_rule').value = 'same_day';
        $('sb_force_month').value = '';
        $('sb_grace').checked = false;
        $('sb_filing').value = '2020-03-15';
        $('sb_pct').value = '2019-06-10';
        $('sb_priority').value = '';
        $('sb_grant').value = '';
        $('sb_publication').value = '';
        setGraceVisibility();
        $('sandbox-feedback').className = 'alert d-none mt-2';
    }

    document.querySelectorAll('.scenario-btn').forEach(btn => {
        btn.addEventListener('click', () => loadScenario(btn.dataset.scenario));
    });
    $('btn-sandbox-calc')?.addEventListener('click', calculate);
    $('btn-sandbox-check')?.addEventListener('click', checkScenario);
    $('btn-reset-sandbox')?.addEventListener('click', resetManual);
    $('sb_grace')?.addEventListener('change', setGraceVisibility);

    updateScore();
    setGraceVisibility();

    // Auto-load first scenario for immediate hands-on
    const first = cfg.scenarios && cfg.scenarios[0];
    if (first) loadScenario(first.id);
})();
</script>
<script>
(function () {
    const cfg = window.TUTORIAL_SANDBOX || {};
    const $ = id => document.getElementById(id);
    if (!$('cases-lab')) return;

    const labCases = [
        { key: 'old_law', label: 'قانون قديم', range_field: 'filing_date', range_to: '2019-12-31',
          base_date: 'filing_date', years_formula: 'fee_year', day_rule: 'same_day', force_month: '4' },
        { key: 'divisional', label: 'طلب جزئي', application_kind: 'divisional',
          base_date: 'filing_date', years_formula: 'fee_year_minus_one', day_rule: 'end_of_month' },
        { key: 'pct_granted', label: 'PCT ممنوح', routes: ['PCT'], dates_present: ['grant_date'],
          base_date: 'pct_date', years_formula: 'fee_year', day_rule: 'same_day',
          combine_mode: 'later', combine_base_date: 'grant_date', combine_years_formula: 'fixed_offset', combine_months_offset: '3' },
        { key: 'pct', label: 'PCT', routes: ['PCT'],
          base_date: 'pct_date', base_date_fallbacks: ['filing_date'], years_formula: 'fee_year', day_rule: 'same_day' },
    ];

    const demos = {
        regular:     { route: 'Regular', div: '0', filing: '2021-05-10', pct: '',           grant: '' },
        pct:         { route: 'PCT',     div: '0', filing: '2021-05-10', pct: '2020-02-01', grant: '' },
        pct_granted: { route: 'PCT',     div: '0', filing: '2021-05-10', pct: '2020-02-01', grant: '2022-06-15' },
        divisional:  { route: 'PCT',     div: '1', filing: '2022-09-14', pct: '',           grant: '' },
        old_law:     { route: 'PCT',     div: '0', filing: '2018-08-20', pct: '2017-08-01', grant: '' },
    };

    const esc = v => String(v ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

    function payload() {
        const fd = new FormData();
        fd.append('_token', cfg.csrf);
        fd.append('due_base_date', 'filing_date');
        fd.append('due_base_fallbacks[]', 'pct_date');
        fd.append('due_years_formula', 'fee_year');
        fd.append('due_day_rule', 'same_day');
        fd.append('due_force_month', '');
        labCases.forEach((c, i) => {
            Object.entries(c).forEach(([k, v]) => {
                if (Array.isArray(v)) v.forEach(x => fd.append(`due_cases[${i}][${k}][]`, x));
                else fd.append(`due_cases[${i}][${k}]`, v);
            });
        });
        const year = $('cl_year').value || '1';
        fd.append('from_year', year);
        fd.append('to_year', year);
        if ($('cl_route').value) fd.append('route', $('cl_route').value);
        fd.append('is_divisional', $('cl_divisional').value);
        [['filing_date', 'cl_filing'], ['pct_date', 'cl_pct'], ['grant_date', 'cl_grant']].forEach(([k, id]) => {
            if ($(id).value) fd.append(k, $(id).value);
        });
        return fd;
    }

    async function run() {
        const box = $('cl_result');
        box.innerHTML = '<span class="text-muted small">جاري الحساب…</span>';
        try {
            const res = await fetch(cfg.previewUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: payload(),
            });
            const data = await res.json();
            const y = (data.years || [])[0];
            if (!data.success || !y) {
                box.innerHTML = `<span class="text-danger">${esc(data.message || 'فشل الحساب')}</span>`;
                return;
            }
            if (y.error) {
                box.innerHTML = `<span class="text-danger">${esc(y.error)}</span>`;
                return;
            }
            const isCase = y.case_index !== null && y.case_index !== undefined;
            const combine = y.combine && !y.combine.skipped
                ? `<div class="small mt-1">مقارنة: ${esc(y.combine.primary_due_date)} مقابل ${esc(y.combine.secondary_due_date)} ← تم اختيار ${y.combine.used === 'secondary' ? 'الحساب الثاني' : 'الحساب الأول'}</div>`
                : '';
            box.innerHTML = `
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge ${isCase ? 'bg-primary' : 'bg-secondary'} fs-6">${isCase ? '#' + (y.case_index + 1) + ' ' : ''}${esc(isCase ? y.case_label : 'الحساب الافتراضي')}</span>
                    <span>تاريخ الاستحقاق: <strong dir="ltr">${esc(y.due_date)}</strong></span>
                    ${y.grace_period_end ? `<span>نهاية السماح: <strong dir="ltr">${esc(y.grace_period_end)}</strong></span>` : ''}
                </div>
                ${(y.case_reasons || []).length ? `<div class="small text-muted" dir="ltr" style="text-align:right">لماذا: ${esc(y.case_reasons.join(', '))}</div>` : ''}
                ${combine}
                <div class="small text-muted mt-1" dir="ltr" style="text-align:left">${esc(y.explanation)}</div>
                ${(y.warnings || []).length ? `<div class="small text-warning mt-1" dir="ltr" style="text-align:left">${esc(y.warnings.join(' '))}</div>` : ''}`;
        } catch (e) {
            box.innerHTML = `<span class="text-danger">${esc(e.message)}</span>`;
        }
    }

    document.querySelectorAll('[data-cases-demo]').forEach(btn => btn.addEventListener('click', () => {
        const d = demos[btn.dataset.casesDemo];
        $('cl_route').value = d.route;
        $('cl_divisional').value = d.div;
        $('cl_filing').value = d.filing;
        $('cl_pct').value = d.pct;
        $('cl_grant').value = d.grant;
        document.querySelectorAll('[data-cases-demo]').forEach(b => b.classList.toggle('active', b === btn));
        run();
    }));
    $('cl_run').addEventListener('click', run);
    ['cl_route', 'cl_divisional', 'cl_filing', 'cl_pct', 'cl_grant', 'cl_year'].forEach(id => $(id).addEventListener('change', run));
})();
</script>
@endsection

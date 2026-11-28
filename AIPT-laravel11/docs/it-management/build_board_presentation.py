from pathlib import Path

from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.util import Inches, Pt


OUT = Path(__file__).with_name("AIPT-IT-Strategy-Board-Presentation.pptx")

NAVY = RGBColor(10, 31, 53)
NAVY_2 = RGBColor(18, 49, 77)
TEAL = RGBColor(0, 145, 148)
GOLD = RGBColor(213, 164, 55)
WHITE = RGBColor(255, 255, 255)
LIGHT = RGBColor(237, 243, 247)
MUTED = RGBColor(160, 177, 190)
RED = RGBColor(198, 65, 65)
ORANGE = RGBColor(225, 132, 52)
GREEN = RGBColor(48, 155, 108)

prs = Presentation()
prs.slide_width = Inches(13.333)
prs.slide_height = Inches(7.5)


def add_bg(slide, color=NAVY):
    shape = slide.shapes.add_shape(
        MSO_SHAPE.RECTANGLE, 0, 0, prs.slide_width, prs.slide_height
    )
    shape.fill.solid()
    shape.fill.fore_color.rgb = color
    shape.line.fill.background()
    return shape


def set_rtl(paragraph, align=PP_ALIGN.RIGHT):
    paragraph.alignment = align
    paragraph._p.get_or_add_pPr().set("rtl", "1")


def add_text(
    slide,
    text,
    x,
    y,
    w,
    h,
    size=24,
    color=WHITE,
    bold=False,
    align=PP_ALIGN.RIGHT,
    font="Arial",
    valign=MSO_ANCHOR.MIDDLE,
):
    box = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    frame = box.text_frame
    frame.clear()
    frame.word_wrap = True
    frame.vertical_anchor = valign
    p = frame.paragraphs[0]
    p.text = text
    set_rtl(p, align)
    p.font.name = font
    p.font.size = Pt(size)
    p.font.bold = bold
    p.font.color.rgb = color
    return box


def add_bullets(slide, items, x, y, w, h, size=21, color=WHITE, gap=7):
    box = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    frame = box.text_frame
    frame.clear()
    frame.word_wrap = True
    for index, item in enumerate(items):
        p = frame.paragraphs[0] if index == 0 else frame.add_paragraph()
        p.text = f"• {item}"
        set_rtl(p)
        p.font.name = "Arial"
        p.font.size = Pt(size)
        p.font.color.rgb = color
        p.space_after = Pt(gap)
    return box


def add_header(slide, number, title, subtitle=None):
    add_text(slide, f"{number:02d}", 0.5, 0.35, 0.75, 0.5, 17, GOLD, True, PP_ALIGN.LEFT)
    add_text(slide, title, 4.2, 0.28, 8.4, 0.65, 28, WHITE, True)
    line = slide.shapes.add_shape(
        MSO_SHAPE.RECTANGLE, Inches(0.55), Inches(1.04), Inches(12.2), Inches(0.03)
    )
    line.fill.solid()
    line.fill.fore_color.rgb = TEAL
    line.line.fill.background()
    if subtitle:
        add_text(slide, subtitle, 4.0, 1.12, 8.6, 0.42, 13, MUTED)


def add_footer(slide):
    add_text(
        slide,
        "AIP&T — سري للاستخدام الداخلي",
        0.55,
        7.08,
        4.2,
        0.22,
        9,
        MUTED,
        False,
        PP_ALIGN.LEFT,
    )


def add_card(slide, x, y, w, h, title, body, accent=TEAL, title_size=19, body_size=15):
    card = slide.shapes.add_shape(
        MSO_SHAPE.ROUNDED_RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(h)
    )
    card.fill.solid()
    card.fill.fore_color.rgb = NAVY_2
    card.line.color.rgb = accent
    card.line.width = Pt(1.25)
    strip = slide.shapes.add_shape(
        MSO_SHAPE.RECTANGLE, Inches(x + w - 0.08), Inches(y), Inches(0.08), Inches(h)
    )
    strip.fill.solid()
    strip.fill.fore_color.rgb = accent
    strip.line.fill.background()
    add_text(slide, title, x + 0.25, y + 0.16, w - 0.48, 0.42, title_size, WHITE, True)
    add_text(
        slide,
        body,
        x + 0.25,
        y + 0.66,
        w - 0.48,
        h - 0.82,
        body_size,
        LIGHT,
        False,
        PP_ALIGN.RIGHT,
        valign=MSO_ANCHOR.TOP,
    )


# 1 — Cover
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
band = slide.shapes.add_shape(
    MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(0.22), prs.slide_height
)
band.fill.solid()
band.fill.fore_color.rgb = GOLD
band.line.fill.background()
add_text(slide, "AIP&T", 0.75, 0.55, 2.5, 0.55, 22, GOLD, True, PP_ALIGN.LEFT)
add_text(
    slide,
    "استراتيجية إدارة تقنية المعلومات",
    3.1,
    1.55,
    9.3,
    1.05,
    38,
    WHITE,
    True,
)
add_text(
    slide,
    "من الدعم التفاعلي إلى شريك أعمال يحمي المواعيد القانونية والبيانات والنمو",
    2.8,
    2.72,
    9.6,
    0.85,
    22,
    LIGHT,
)
add_text(slide, "خارطة تنفيذ 12 شهرًا", 8.5, 4.55, 3.9, 0.48, 18, TEAL, True)
add_text(slide, "عرض إلى مجلس الإدارة", 8.5, 5.12, 3.9, 0.48, 18, WHITE)
add_text(slide, "يوليو 2026", 0.75, 6.5, 2.5, 0.35, 13, MUTED, False, PP_ALIGN.LEFT)

# 2 — Board decisions first
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 2, "القرارات المطلوبة من المجلس", "المطلوب اليوم: دعم الحوكمة وسرعة إزالة المخاطر")
add_card(slide, 8.65, 1.75, 3.75, 1.35, "قناة موحدة", "اعتماد نظام التذاكر كالقناة الرسمية لكل طلب دعم أو تطوير.", GOLD)
add_card(slide, 4.8, 1.75, 3.55, 1.35, "ملكية الأعمال", "تسمية مالك وUAT لكل مسار: Patent وTrademark وAccounting.", TEAL)
add_card(slide, 0.9, 1.75, 3.55, 1.35, "إدارة المخاطر", "مراجعة شهرية للمخاطر الحرجة والقرارات المتأخرة.", RED)
add_card(slide, 6.75, 3.55, 5.65, 1.55, "أولوية الاستثمار", "الأمن والاستمرارية والمراقبة قبل التوسع في الأتمتة الخارجية.", ORANGE)
add_card(slide, 0.9, 3.55, 5.45, 1.55, "تفويض التنفيذ", "نافذة صيانة، صلاحيات واضحة، ومنع النشر أو التكليفات غير المسجلة.", GREEN)
add_text(slide, "النتيجة", 10.7, 5.65, 1.7, 0.4, 17, GOLD, True)
add_text(
    slide,
    "قرارات أسرع، مخاطر أقل، ومساءلة قابلة للقياس.",
    3.0,
    6.02,
    9.4,
    0.55,
    24,
    WHITE,
    True,
)
add_footer(slide)

# 3 — Why now
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 3, "لماذا الآن؟", "IT جزء من سلسلة تقديم الخدمة القانونية وليس وظيفة مساندة فقط")
add_card(slide, 8.7, 1.75, 3.65, 1.45, "المواعيد القانونية", "أي تأخير في تنبيه أو إجراء قد يؤثر على حقوق العميل وسمعة الشركة.", RED)
add_card(slide, 4.85, 1.75, 3.5, 1.45, "بيانات حساسة", "ملفات قانونية ومالية وموارد بشرية تتطلب ضبط وصول واستعادة موثوقة.", GOLD)
add_card(slide, 0.95, 1.75, 3.55, 1.45, "قابلية التوسع", "النمو مع العمليات اليدوية يزيد التأخير وإعادة العمل والاعتماد على الأفراد.", TEAL)
add_text(slide, "القيمة التي سنحميها", 8.4, 3.72, 3.95, 0.45, 20, WHITE, True)
add_bullets(
    slide,
    [
        "استمرارية معالجة العلامات والبراءات والقضايا",
        "سلامة المستندات والفوترة والتحصيل",
        "ثقة العميل والالتزام بالمواعيد",
        "قدرة الإدارة على اتخاذ قرار مبني على مؤشرات",
    ],
    5.0,
    4.2,
    7.35,
    2.05,
    19,
)
add_footer(slide)

# 4 — Current state
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 4, "الوضع الحالي", "نقاط قوة حقيقية، لكن التشغيل يحتاج إلى توحيد وإثبات")
add_card(slide, 8.55, 1.65, 3.8, 1.4, "النظام", "منصة AIP&T واسعة تغطي الملكية الفكرية والمحاسبة والبوابة والمهام.", TEAL)
add_card(slide, 4.75, 1.65, 3.45, 1.4, "البنية", "FortiGate + سيرفران فعليان داخل الشركة.", GREEN)
add_card(slide, 0.95, 1.65, 3.45, 1.4, "الاستعادة", "Wasabi للبيانات والملفات مع اختبار استعادة ناجح.", GOLD)
add_card(slide, 6.75, 3.55, 5.6, 1.55, "الفجوة التشغيلية", "طلبات WhatsApp وشفوية، نشر يدوي، ومراقبة مركزية غير مكتملة.", RED)
add_card(slide, 0.95, 3.55, 5.4, 1.55, "قدرة الفريق", "Help Desk + System Admin + Mid Developer بإشراف IT Manager.", ORANGE)
add_text(
    slide,
    "الفرصة: تحويل الأصول الحالية إلى نموذج تشغيلي منضبط دون إعادة بناء شاملة.",
    2.0,
    5.65,
    10.35,
    0.65,
    22,
    WHITE,
    True,
)
add_footer(slide)

# 5 — Risk portfolio
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 5, "محفظة المخاطر ذات الأولوية", "الدرجة = الاحتمالية × الأثر؛ الحد الأعلى 25")
risks = [
    ("أمن الحسابات والوصول", 25, RED),
    ("سلامة التنبيهات القانونية", 25, RED),
    ("عزل بيانات Client Portal", 25, RED),
    ("تعطل أحد السيرفرين", 20, ORANGE),
    ("FortiGate والتعرض الخارجي", 20, ORANGE),
    ("النشر اليدوي والمراقبة", 20, ORANGE),
]
start_y = 1.65
for idx, (label, score, color) in enumerate(risks):
    y = start_y + idx * 0.77
    add_text(slide, label, 8.7, y, 3.6, 0.34, 16, WHITE, True)
    bg = slide.shapes.add_shape(
        MSO_SHAPE.ROUNDED_RECTANGLE, Inches(1.25), Inches(y + 0.05), Inches(7.0), Inches(0.25)
    )
    bg.fill.solid()
    bg.fill.fore_color.rgb = NAVY_2
    bg.line.fill.background()
    bar = slide.shapes.add_shape(
        MSO_SHAPE.ROUNDED_RECTANGLE,
        Inches(1.25),
        Inches(y + 0.05),
        Inches(7.0 * score / 25),
        Inches(0.25),
    )
    bar.fill.solid()
    bar.fill.fore_color.rgb = color
    bar.line.fill.background()
    add_text(slide, str(score), 0.65, y - 0.02, 0.45, 0.35, 15, color, True, PP_ALIGN.CENTER)
add_text(
    slide,
    "المعالجة: مالك + موعد + دليل اختبار/إعداد/استعادة. التأكيد الشفهي لا يغلق الخطر.",
    2.0,
    6.35,
    10.3,
    0.45,
    17,
    LIGHT,
    True,
)
add_footer(slide)

# 6 — Operating model
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 6, "نموذج التشغيل الجديد", "قناة واحدة، مسؤولية واضحة، وتصعيد قابل للقياس")
steps = [
    ("1", "المستخدم", "يسجل الطلب"),
    ("2", "Help Desk", "تصنيف وأولوية"),
    ("3", "المالك الفني", "تنفيذ أو تصعيد"),
    ("4", "مالك الأعمال", "UAT وقبول"),
    ("5", "IT Manager", "حوكمة وقياس"),
]
for idx, (num, title, body) in enumerate(steps):
    x = 10.25 - idx * 2.3
    circle = slide.shapes.add_shape(
        MSO_SHAPE.OVAL, Inches(x), Inches(1.85), Inches(0.62), Inches(0.62)
    )
    circle.fill.solid()
    circle.fill.fore_color.rgb = GOLD if idx == 4 else TEAL
    circle.line.fill.background()
    add_text(slide, num, x, 1.85, 0.62, 0.62, 18, NAVY, True, PP_ALIGN.CENTER)
    add_text(slide, title, x - 0.65, 2.58, 1.95, 0.42, 17, WHITE, True, PP_ALIGN.CENTER)
    add_text(slide, body, x - 0.65, 3.03, 1.95, 0.48, 13, LIGHT, False, PP_ALIGN.CENTER)
    if idx < 4:
        line = slide.shapes.add_shape(
            MSO_SHAPE.CHEVRON, Inches(x - 1.25), Inches(2.0), Inches(0.65), Inches(0.3)
        )
        line.fill.solid()
        line.fill.fore_color.rgb = MUTED
        line.line.fill.background()
add_card(slide, 8.6, 4.35, 3.75, 1.35, "Service Desk", "Secretary هو السجل الرسمي؛ WhatsApp للتنبيه P1 فقط.", TEAL)
add_card(slide, 4.75, 4.35, 3.5, 1.35, "Delivery", "Backlog واحد، Sprint أسبوعان، مراجعة وUAT.", GOLD)
add_card(slide, 0.95, 4.35, 3.45, 1.35, "Production", "CI + Staging + موافقة + Rollback + مراقبة.", GREEN)
add_footer(slide)

# 7 — 30/60/90
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 7, "خطة 30 / 60 / 90 يومًا", "الترتيب: السيطرة ثم التوحيد ثم التحسين")
add_card(slide, 8.55, 1.55, 3.8, 4.65, "0–30 يومًا | السيطرة",
         "• جرد الأصول والصلاحيات\n• إغلاق المخاطر الأمنية العاجلة\n• تدقيق FortiGate والسيرفرين وWasabi\n• تفعيل Service Desk وBaseline\n• أعلى 10 مخاطر وQuick Wins", RED, 20, 17)
add_card(slide, 4.75, 1.55, 3.45, 4.65, "31–60 يومًا | التوحيد",
         "• Service Catalog وKnowledge Base\n• سياسات الوصول والتغيير والحوادث\n• Health وScheduler وBackup monitoring\n• Staging وRelease checklist\n• لوحة مؤشرات أولية", GOLD, 20, 17)
add_card(slide, 0.95, 1.55, 3.45, 4.65, "61–90 يومًا | التحسين",
         "• CI واختبارات المسارات الحرجة\n• قياس SLA وMTTR وLead Time\n• أتمتة داخلية منخفضة المخاطر\n• مراجعة الموردين والسعة\n• اعتماد خارطة 12 شهرًا", TEAL, 20, 17)
add_footer(slide)

# 8 — Roadmap
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 8, "خارطة الطريق لمدة 12 شهرًا", "كل مرحلة لها بوابة قبول قبل الانتقال إلى التالية")
phases = [
    ("Q1", "تأمين واستقرار", "الأمن، الأصول، التذاكر، النسخ، المراقبة", RED),
    ("Q2", "حوكمة وتسليم", "Staging، CI، سياسات، KPIs، الموردون", GOLD),
    ("Q3", "أتمتة مضبوطة", "تذكير داخلي، استثناءات، قياس الدقة والعائد", TEAL),
    ("Q4", "توسع ونضج", "DR، Pen Test، ترقية مرحلية، خطة الفريق", GREEN),
]
for idx, (q, title, body, color) in enumerate(phases):
    x = 9.65 - idx * 3.0
    add_text(slide, q, x, 1.65, 2.4, 0.45, 20, color, True, PP_ALIGN.CENTER)
    card = slide.shapes.add_shape(
        MSO_SHAPE.ROUNDED_RECTANGLE, Inches(x), Inches(2.25), Inches(2.4), Inches(2.55)
    )
    card.fill.solid()
    card.fill.fore_color.rgb = NAVY_2
    card.line.color.rgb = color
    card.line.width = Pt(2)
    add_text(slide, title, x + 0.15, 2.5, 2.1, 0.55, 18, WHITE, True, PP_ALIGN.CENTER)
    add_text(slide, body, x + 0.18, 3.25, 2.04, 1.15, 15, LIGHT, False, PP_ALIGN.CENTER)
add_text(
    slide,
    "بوابات القبول: دليل أمني واستعادة — بيانات KPI — UAT — أثر أعمال قابل للقياس",
    1.4,
    5.55,
    10.9,
    0.65,
    20,
    WHITE,
    True,
    PP_ALIGN.CENTER,
)
add_footer(slide)

# 9 — Resilience
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 9, "الأمن والاستمرارية", "حماية متعددة الطبقات مع أدلة استعادة")
add_card(slide, 8.55, 1.55, 3.8, 1.45, "FortiGate", "Firmware مدعوم، MFA، مراجعة VPN والسياسات، IPS وسجلات وتنبيهات.", RED)
add_card(slide, 4.75, 1.55, 3.45, 1.45, "السيرفران", "RAID وUPS وضمان وسعة ومراقبة وخطة تعطل لكل Workload.", ORANGE)
add_card(slide, 0.95, 1.55, 3.45, 1.45, "Wasabi", "تشفير، أقل صلاحية، Retention/Object Lock وتنبيه النسخ القديمة.", TEAL)
add_card(slide, 6.75, 3.55, 5.6, 1.55, "الاستعادة", "Restore Drill ربع سنوي: RPO/RTO فعلي، فحص بيانات وملفات، وتوقيع مالك الأعمال.", GREEN)
add_card(slide, 0.95, 3.55, 5.4, 1.55, "التحقق المستقل", "مراجعة صلاحيات ربع سنوية وPen Test سنوي وتمرين حادث/DR نصف سنوي.", GOLD)
add_text(slide, "قاعدة المجلس: النسخة الاحتياطية بلا اختبار استعادة ليست ضمانًا.", 2.2, 5.75, 10.1, 0.6, 22, WHITE, True)
add_footer(slide)

# 10 — Automation
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 10, "الأتمتة: عائد مرتفع بضوابط واضحة", "نؤتمت الرؤية والتصعيد قبل قرارات قانونية أو رسائل العميل")
add_card(slide, 8.55, 1.55, 3.8, 1.55, "تنبيهات المهام", "تذكير خلال 24 ساعة مع منع التكرار وقياس الإنجاز قبل الموعد.", TEAL)
add_card(slide, 4.75, 1.55, 3.45, 1.55, "تقييمات أسبوعية", "إخطار المديرين فقط عند وجود تقييمات ناقصة وقياس الإغلاق.", GOLD)
add_card(slide, 0.95, 1.55, 3.45, 1.55, "مراجعة البريد", "اقتراح حالة العلامة للمراجعة؛ Auto-Apply معطل افتراضيًا.", RED)
add_text(slide, "بوابة تشغيل Auto-Apply", 8.1, 3.72, 4.25, 0.45, 20, WHITE, True)
add_bullets(
    slide,
    [
        "200 رسالة ممثلة تمت مراجعتها",
        "دقة لا تقل عن 99% لكل حالة مسموحة",
        "Service Account وسجل تدقيق ومنع التكرار",
        "موافقة مالك Trademark وIT Manager",
        "Kill Switch وRollback تم اختبارهما",
    ],
    5.35,
    4.15,
    7.0,
    2.15,
    17,
)
add_footer(slide)

# 11 — KPI dashboard
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 11, "لوحة المجلس الشهرية", "Baseline لأربعة أسابيع أولًا؛ لا أهداف أو أرقام مصطنعة")
tiles = [
    ("الخدمة", "SLA • Backlog • FCR • رضا المستخدم", TEAL),
    ("الاعتمادية", "Uptime • P1/P2 • MTTR • فشل الوظائف", GREEN),
    ("الاستعادة", "نجاح النسخ • RPO/RTO • اختبارات الاستعادة", GOLD),
    ("التسليم", "Lead Time • Deployments • Change Failure", ORANGE),
    ("الأمن", "مخاطر حرجة • Patch Age • Access Reviews", RED),
    ("الأعمال", "مواعيد فائتة • Cycle Time • Rework • ساعات موفرة", TEAL),
]
positions = [(8.55, 1.55), (4.75, 1.55), (0.95, 1.55), (8.55, 3.6), (4.75, 3.6), (0.95, 3.6)]
for (title, body, color), (x, y) in zip(tiles, positions):
    add_card(slide, x, y, 3.45 if x != 8.55 else 3.8, 1.45, title, body, color, 19, 15)
add_text(
    slide,
    "كل مؤشر: تعريف + مصدر + مالك + اتجاه + إجراء تصحيحي",
    2.4,
    5.75,
    9.9,
    0.55,
    21,
    WHITE,
    True,
)
add_footer(slide)

# 12 — Investment
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_header(slide, 12, "منطق الاستثمار", "الصلاحية والميزانية المفتوحة لا تعني إنفاقًا بلا Business Case")
add_card(slide, 9.05, 1.65, 3.3, 1.35, "RUN", "اتصال، دعم، تراخيص، Backup، Monitoring.", TEAL)
add_card(slide, 6.25, 3.35, 2.85, 1.35, "PROTECT", "MFA، Pen Test، Recovery، ضمانات.", RED)
add_card(slide, 3.35, 1.65, 2.85, 1.35, "GROW", "Staging، CI، Automation، Portal.", GOLD)
add_card(slide, 0.95, 3.35, 2.35, 1.35, "REPLACE", "Servers، UPS، Network، Endpoints.", ORANGE)
add_text(slide, "معيار الموافقة", 9.0, 5.25, 3.35, 0.45, 19, WHITE, True)
add_bullets(
    slide,
    [
        "الأثر القانوني والتشغيلي",
        "تكلفة عدم التنفيذ",
        "البدائل والمخاطر المتبقية",
        "Payback وTCO لثلاث سنوات",
        "مؤشر نجاح وموعد مراجعة",
    ],
    3.25,
    5.15,
    5.65,
    1.55,
    16,
)
add_footer(slide)

# 13 — Close
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide)
add_text(slide, "القرار المقترح", 8.3, 0.8, 4.0, 0.55, 22, GOLD, True)
add_text(
    slide,
    "اعتماد نموذج التشغيل وخطة أول 90 يومًا",
    2.1,
    1.6,
    10.2,
    0.9,
    34,
    WHITE,
    True,
)
add_text(
    slide,
    "مع مراجعة مجلس شهرية للمخاطر والمؤشرات والاستثمارات",
    2.1,
    2.62,
    10.2,
    0.65,
    23,
    LIGHT,
)
add_card(slide, 8.6, 4.15, 3.75, 1.25, "أول 30 يومًا", "سيطرة، أمن، جرد، Service Desk، Baseline.", RED)
add_card(slide, 4.75, 4.15, 3.5, 1.25, "أول 90 يومًا", "حوكمة، Staging، CI، مراقبة، مؤشرات.", GOLD)
add_card(slide, 0.95, 4.15, 3.45, 1.25, "12 شهرًا", "أتمتة مضبوطة، DR، ترقية، ونضج الفريق.", TEAL)
add_text(slide, "الهدف النهائي: حماية حقوق العملاء مع نمو أكثر سرعة وقابلية للقياس.", 1.6, 6.0, 10.7, 0.6, 22, WHITE, True, PP_ALIGN.CENTER)
add_footer(slide)


prs.save(OUT)
print(OUT)


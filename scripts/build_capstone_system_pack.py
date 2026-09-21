"""Build CAPSTONE system explanation Word doc + study file pack."""

from __future__ import annotations

import shutil
from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from docx.shared import Pt, RGBColor

ROOT = Path(r"C:\laragon\www\riamel-poultry")
MOBILE = Path(r"C:\laragon\www\riamel-mobile")
OUT = Path(r"C:\Users\Raven\Desktop\CAPSTONE\system")


def set_run_font(run, size=11, bold=False, color=None):
    run.font.name = "Calibri"
    run._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    run.font.size = Pt(size)
    run.bold = bold
    if color:
        run.font.color.rgb = color


def add_heading(doc, text, level=1):
    h = doc.add_heading(text, level=level)
    for run in h.runs:
        set_run_font(run, size=16 if level == 1 else 13 if level == 2 else 12, bold=True)
    return h


def add_para(doc, text, *, bold=False, size=11, space_after=6):
    p = doc.add_paragraph()
    run = p.add_run(text)
    set_run_font(run, size=size, bold=bold)
    p.paragraph_format.space_after = Pt(space_after)
    p.paragraph_format.space_before = Pt(0)
    return p


def add_bullets(doc, items):
    for item in items:
        p = doc.add_paragraph(style="List Bullet")
        run = p.add_run(item)
        set_run_font(run, size=11)
        p.paragraph_format.space_after = Pt(2)


def add_table(doc, headers, rows):
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = "Table Grid"
    hdr = table.rows[0].cells
    for i, h in enumerate(headers):
        hdr[i].text = h
        for p in hdr[i].paragraphs:
            for run in p.runs:
                set_run_font(run, size=10, bold=True)
    for r_i, row in enumerate(rows):
        cells = table.rows[r_i + 1].cells
        for c_i, val in enumerate(row):
            cells[c_i].text = val
            for p in cells[c_i].paragraphs:
                for run in p.runs:
                    set_run_font(run, size=10)
    doc.add_paragraph()


def copy_file(src: Path, dest: Path):
    dest.parent.mkdir(parents=True, exist_ok=True)
    if src.exists():
        shutil.copy2(src, dest)
        return True
    return False


def build_docx(path: Path):
    doc = Document()

    style = doc.styles["Normal"]
    style.font.name = "Calibri"
    style.font.size = Pt(11)

    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = title.add_run("RIAMEL Poultry Farm Management System")
    set_run_font(r, size=20, bold=True, color=RGBColor(0x00, 0x68, 0x37))

    sub = doc.add_paragraph()
    sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = sub.add_run("Overall System Explanation — Capstone Study Pack")
    set_run_font(r, size=13, bold=True)

    meta = doc.add_paragraph()
    meta.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = meta.add_run(
        "Web (Laravel) · Mobile (Flutter) · AI Screening (FastAPI)\n"
        "Prepared for Capstone review and defense study"
    )
    set_run_font(r, size=10, color=RGBColor(0x55, 0x55, 0x55))

    add_para(
        doc,
        "How to use this pack: Read this Word file first for the big picture. "
        "Then open the numbered folders in this same “system” directory — each folder "
        "holds the real source files you should study for that topic.",
        size=11,
    )

    # 1
    add_heading(doc, "1. What the System Is", 1)
    add_para(
        doc,
        "RIAMEL is an operational poultry farm management system for Riamel Poultry Farm "
        "(Kidapawan City; integrator: Vitarich). It helps staff record daily farm work, "
        "monitor flock health and stock, track visitors for biosecurity, and get reports "
        "that support decisions.",
    )
    add_para(doc, "It is NOT:", bold=True)
    add_bullets(
        doc,
        [
            "Social media",
            "Full accounting / ERP software",
            "A veterinary diagnosis or treatment system",
            "Entertainment or gaming-style software",
        ],
    )
    add_para(doc, "Main goals:", bold=True)
    add_bullets(
        doc,
        [
            "Fast data entry (especially in the field)",
            "Clear monitoring (“How is the farm doing right now?”)",
            "Traceability (who recorded what, when, where)",
            "Decision support (alerts, trends, reports) — advisory only for AI",
        ],
    )

    # 2
    add_heading(doc, "2. Three Parts of the Product", 1)
    add_table(
        doc,
        ["Part", "Location", "Stack", "Job"],
        [
            [
                "Web + API",
                r"C:\laragon\www\riamel-poultry",
                "Laravel 13, PHP 8.3, MySQL, Blade, Sanctum",
                "Manager/Secretary admin web + REST API for mobile",
            ],
            [
                "Mobile",
                r"C:\laragon\www\riamel-mobile",
                "Flutter 3.12+, Provider, Drift (SQLite)",
                "Field app for flockmen (and manager/secretary on phone)",
            ],
            [
                "ML service",
                r"riamel-poultry\ml-service",
                "Python FastAPI + TensorFlow/Keras (or mock)",
                "Image health screening inference on port 8600",
            ],
        ],
    )
    add_para(doc, "Local URLs:", bold=True)
    add_bullets(
        doc,
        [
            "Laravel web/API: http://127.0.0.1:8000",
            "ML service: http://127.0.0.1:8600 (DISEASE_DETECTION_URL in .env)",
            "Mobile API_BASE_URL points at the Laravel host",
        ],
    )

    # 3
    add_heading(doc, "3. Users and Access (Roles)", 1)
    add_table(
        doc,
        ["Role", "Primary client", "What they do"],
        [
            [
                "Farm Manager",
                "Web (also mobile)",
                "Full operations: settings, approvals, harvest/close, confidential finance, reports, AI mortality analyze, users",
            ],
            [
                "Secretary",
                "Web (also mobile)",
                "Admin support: houses/batches, inventory, visitors, feed/medicine/mortality entry, user registration (needs approval), operational reports — no confidential finance",
            ],
            [
                "Flockman",
                "Mobile only",
                "Field recording on assigned houses/batches. Blocked from web login. Uses offline sync when signal is weak.",
            ],
        ],
    )
    add_para(doc, "How access is enforced:", bold=True)
    add_bullets(
        doc,
        [
            "Web session auth for browser; API uses Laravel Sanctum tokens",
            "Middleware: role (EnsureUserHasRole) + active (EnsureUserIsActive)",
            "Flockmen are blocked on web via BlocksFlockmanAccess",
            "Confidential finance/reports: Manager only (canViewConfidentialFinance)",
        ],
    )

    # 4
    add_heading(doc, "4. How Data Flows (Architecture)", 1)
    add_para(
        doc,
        "Simple, student-explainable pattern (do not over-engineer):",
        bold=True,
    )
    add_para(
        doc,
        "Form Request (validate) → Controller (thin) → Service (business rules) → "
        "Eloquent Model (database) → API Resource or Blade view (output)",
    )
    add_para(doc, "Why this matters:", bold=True)
    add_bullets(
        doc,
        [
            "Validation stays in Form Requests",
            "Controllers stay thin and readable",
            "Shared logic lives in Services (web and API reuse the same rules)",
            "Stock changes go only through InventoryStockService",
            "Alerts go through NotificationService (action-needed only — not every successful save)",
        ],
    )

    # 5 modules
    add_heading(doc, "5. Functional Modules (What the System Does)", 1)

    modules = [
        (
            "5.1 Dashboard",
            [
                "Answers: “How is the farm doing right now?”",
                "KPIs: active batches, birds alive, today’s mortality, today’s feed, low stock, visitors today",
                "House status board: Healthy / Warning / Critical",
                "Charts and filters (house/batch/date) for operational trends",
            ],
        ),
        (
            "5.2 Poultry Houses",
            [
                "House profile: capacity, photo, status (active / maintenance / archived)",
                "Assign flockmen to houses",
                "Basis for scoping what flockmen can see and record",
            ],
        ),
        (
            "5.3 Poultry Batches",
            [
                "Lifecycle: growing → harvested → closed",
                "Tracks birds placed, mortality impact, age in days, house link",
                "Harvest (Manager): birds harvested, average weight; recovery estimate uses ×0.95",
                "Daily ops completeness feeds alerts and dashboards",
            ],
        ),
        (
            "5.4 Feed Records",
            [
                "Log feed given per batch/house",
                "Can deduct from inventory stock",
                "Missing feed records can trigger operational alerts",
            ],
        ),
        (
            "5.5 Medicine Records",
            [
                "Log medicines/treatments applied",
                "Tied to inventory where applicable",
                "Supports medication programs / schedules",
            ],
        ),
        (
            "5.6 Mortality Records",
            [
                "Count, reason/notes, optional photos",
                "Updates live bird counts conceptually via batch analytics",
                "Feeds mortality analytics dashboard and AI advisory trends",
            ],
        ),
        (
            "5.7 Weight Records & Pricing",
            [
                "Sample weight entries during grow-out / harvest planning",
                "Weight pricing brackets for estimated value (Manager tools on web)",
                "API + sync support for weight (Manager/Secretary; not flockman-facing as primary)",
            ],
        ),
        (
            "5.8 Environmental / Farm Observations",
            [
                "Temperature, humidity, and observed farm signs",
                "Out-of-range or risky observations can notify managers",
            ],
        ),
        (
            "5.9 Inventory",
            [
                "Feed, medicine, and supplies with reorder levels and expiry",
                "Stock in/out only via InventoryStockService",
                "Alerts: low stock, critical stock, expiry windows (30/14/7 days)",
            ],
        ),
        (
            "5.10 Visitors & Biosecurity (QR)",
            [
                "Visitor registration, QR check-in/out, sanitation checklist, signatures",
                "Traceability tool — not a physical gate security system",
                "Alerts for check-in, overstay, QR expiry, failed sanitation",
            ],
        ),
        (
            "5.11 Notifications",
            [
                "Only for events that need action",
                "Statuses: Unread → Read → Archived",
                "Priority: Critical / Warning / Informational",
                "Linked to house/batch when relevant",
            ],
        ),
        (
            "5.12 Users & Approvals",
            [
                "Manager manages users; Secretary can register accounts that need approval",
                "Approval requests for sensitive account/role changes",
            ],
        ),
        (
            "5.13 Finance (simple, not full accounting)",
            [
                "Expenses and revenue (including manure / integrator-related)",
                "Confidential financial views: Manager only",
                "Supports simple P&L style reporting — not double-entry accounting",
            ],
        ),
        (
            "5.14 Reports",
            [
                "Operational, batch performance, inventory, simple financial exports",
                "PDF (DomPDF) and spreadsheet/CSV where implemented",
                "Report scope respects role (Secretary cannot see confidential finance)",
            ],
        ),
        (
            "5.15 Settings & Rules / Thresholds",
            [
                "Farm name, logo (defaults to official yellow/green brand mark), timezone, pagination",
                "Operational thresholds (mortality, environment, harvest age, etc.)",
            ],
        ),
        (
            "5.16 Global Search",
            [
                "Quick find across houses, batches, inventory, visitors, and related records",
            ],
        ),
        (
            "5.17 AI — Mortality Analysis (advisory)",
            [
                "Looks at historical mortality + related observations",
                "Produces trend / risk style suggestions for managers",
                "Does NOT diagnose disease or prescribe treatment",
            ],
        ),
        (
            "5.18 AI — Health Screening / Disease Detection (advisory)",
            [
                "Upload bird image → Laravel → ml-service /predict",
                "Labels: cocci, healthy, ncd, salmo (+ confidence)",
                "Always framed as possible indication + disclaimer; consult a vet",
                "Not veterinary diagnosis or automated treatment",
            ],
        ),
        (
            "5.19 Offline Sync (mobile ↔ API)",
            [
                "Pull recent records; push queued field entries",
                "Push types: mortality, feed, medicine, observation, weight",
                "client_uuid used for idempotent / duplicate-safe saves",
                "Designed for flockmen working with poor connectivity",
            ],
        ),
    ]

    for title_text, bullets in modules:
        add_heading(doc, title_text, 2)
        add_bullets(doc, bullets)

    # 6 mobile
    add_heading(doc, "6. Mobile App (Flutter) — Deep Dive", 1)
    add_para(
        doc,
        "The Flutter app lives in a sibling folder (riamel-mobile), not inside the Laravel repo. "
        "It talks to Laravel over HTTPS/HTTP REST using a Sanctum token.",
    )
    add_para(doc, "Who uses it:", bold=True)
    add_bullets(
        doc,
        [
            "Flockmen (primary): large buttons, one-handed use, minimal typing, offline recording",
            "Manager/Secretary: can use mobile for monitoring and some management screens where implemented",
        ],
    )
    add_para(doc, "Typical mobile modules:", bold=True)
    add_bullets(
        doc,
        [
            "Login / session (token storage)",
            "Dashboard (role-aware overview)",
            "Assigned houses & batches",
            "Quick record forms: feed, medicine, mortality (+ photos), observations",
            "Health screening upload (via API → ML)",
            "Inventory view, visitors/QR where available",
            "Notifications",
            "Sync status / offline queue",
        ],
    )
    add_para(doc, "Offline design (important for defense):", bold=True)
    add_bullets(
        doc,
        [
            "Local DB: Drift (SQLite) via app_database.dart",
            "Records saved locally first when offline",
            "SyncService + SyncProvider push/pull when online",
            "Offline banner / coordinator shows connectivity state",
            "Photos can be stored locally then uploaded on sync",
        ],
    )
    add_para(doc, "Mobile code map:", bold=True)
    add_bullets(
        doc,
        [
            "lib/main.dart — app entry",
            "lib/services/* — API + sync + auth",
            "lib/providers/* — UI state (Provider)",
            "lib/screens/* — pages",
            "lib/data/local/* — offline database",
            "lib/core/constants/api_constants.dart — API base paths",
        ],
    )

    # 7 ML
    add_heading(doc, "7. ML Service", 1)
    add_bullets(
        doc,
        [
            "FastAPI app: ml-service/app.py",
            "POST /predict — multipart image → label, confidence, probabilities",
            "GET /health — reports mock or keras mode",
            "Default port 8600; Laravel calls DISEASE_DETECTION_URL",
            "Mock mode works without the .keras model file (useful for demos)",
            "Product rule: screening only — never claim diagnosis or treatment",
        ],
    )

    # 8 brand
    add_heading(doc, "8. Brand & UI", 1)
    add_bullets(
        doc,
        [
            "Owner brand colors: yellow (#FFEE31) + forest green (#006837)",
            "Default logo: public/images/riamel-logo.jpg",
            "Web UI: green operational theme, white backgrounds, readable typography",
            "CSS layers stacked in layouts/admin.blade.php (admin-v2 → ui-polish-v9)",
            "Avoid neon, heavy gaming effects, or decorative-only dashboards",
        ],
    )

    # 9 DB
    add_heading(doc, "9. Main Database Tables (Mental Model)", 1)
    add_table(
        doc,
        ["Area", "Key tables"],
        [
            ["People", "users, approval_requests, personal_access_tokens, audit_logs"],
            ["Housing / flocks", "poultry_houses, poultry_batches, house_assignments, batch_assignments"],
            ["Daily ops", "feed_records, medicine_records, mortality_records, mortality_images, farm_observations"],
            ["Weight / pricing", "weight_records, weight_pricing_brackets"],
            ["Inventory", "inventory_items, inventory_transactions"],
            ["Biosecurity", "visitors, visitor_scan_logs"],
            ["Alerts / AI", "notifications, mortality_analyses, disease_detections"],
            ["Money / reports", "financial_transactions, farm_settings"],
            ["Mobile sync", "offline_sync_logs"],
        ],
    )

    # 10 study map
    add_heading(doc, "10. Study Folder Map (This Directory)", 1)
    add_para(
        doc,
        "Everything below is copied into C:\\Users\\Raven\\Desktop\\CAPSTONE\\system for offline study.",
    )
    add_table(
        doc,
        ["Folder", "What to learn"],
        [
            ["00_READ_ME_FIRST", "This document + product guidelines"],
            ["01_Product_and_Docs", "Product rules, module docs, alerts guide"],
            ["02_Routes_and_Auth", "How URLs and roles are wired"],
            ["03_Architecture_Examples", "Clean Request→Service→Resource examples"],
            ["04_Core_Domain_Services", "Business rules for farm operations"],
            ["05_Models", "Eloquent models / data shape"],
            ["06_Web_UI", "Blade layouts and dashboard"],
            ["07_ML_Service", "Python FastAPI screening service"],
            ["08_Mobile_Flutter", "Flutter auth, sync, offline, screens"],
            ["09_Database_Seeders", "Demo data entry points"],
        ],
    )

    add_heading(doc, "11. Suggested Study Order", 1)
    add_bullets(
        doc,
        [
            "1) PRODUCT_GUIDELINES.md — what the product must / must not do",
            "2) routes/web.php + routes/api.php — map of features",
            "3) User.php + UserRole + BlocksFlockmanAccess — who can do what",
            "4) FeedRecordController (API) + FeedRecordService — architecture exemplar",
            "5) DashboardService + NotificationService — farm “now” + alerts",
            "6) PoultryBatch + MortalityRecordService — core flock ops",
            "7) OfflineSyncService + mobile sync_service.dart — offline story",
            "8) DiseaseDetectionService + ml-service/app.py — AI advisory story",
            "9) ReportService + FinanceService — reporting & confidentiality",
            "10) DemoDataSeeder — how demo farm state is built",
        ],
    )

    add_heading(doc, "12. Defense One-Liners (Crystal Clear)", 1)
    add_bullets(
        doc,
        [
            "“Web is for Manager and Secretary; flockmen use mobile only.”",
            "“API is Sanctum-authenticated; mobile stores a token and syncs offline queues.”",
            "“Services hold business rules so web and mobile stay consistent.”",
            "“AI is advisory only — patterns and screening, never diagnosis or treatment.”",
            "“Notifications fire only when staff must act.”",
            "“Inventory stock moves through one service to keep counts trustworthy.”",
            "“Visitor QR supports biosecurity traceability, not physical gate security.”",
            "“Finance on this system is simple operational money tracking — not full accounting.”",
        ],
    )

    add_heading(doc, "13. Out of Scope (Unless Explicitly Requested)", 1)
    add_bullets(
        doc,
        [
            "Replacing Laravel or Flutter",
            "Full double-entry accounting",
            "Social feed features",
            "Autonomous AI treatment decisions",
            "Rewriting the entire UI theme from scratch",
        ],
    )

    footer = doc.add_paragraph()
    r = footer.add_run(
        "\nSource repos: riamel-poultry (Laravel) · riamel-mobile (Flutter) · ml-service (FastAPI). "
        "Brand palette: yellow + forest green per farm owner."
    )
    set_run_font(r, size=9, color=RGBColor(0x66, 0x66, 0x66))

    path.parent.mkdir(parents=True, exist_ok=True)
    doc.save(path)


def copy_study_files():
    pairs: list[tuple[str, Path, str]] = [
        # 00
        ("00_READ_ME_FIRST", ROOT / "PRODUCT_GUIDELINES.md", "PRODUCT_GUIDELINES.md"),
        # 01
        ("01_Product_and_Docs", ROOT / "PRODUCT_GUIDELINES.md", "PRODUCT_GUIDELINES.md"),
        ("01_Product_and_Docs", ROOT / "docs" / "CLAUDE_PROJECT_CONTEXT.md", "CLAUDE_PROJECT_CONTEXT.md"),
        ("01_Product_and_Docs", ROOT / "docs" / "disease-detection-module.md", "disease-detection-module.md"),
        ("01_Product_and_Docs", ROOT / "docs" / "operations" / "OPERATIONAL_ALERTS.md", "OPERATIONAL_ALERTS.md"),
        ("01_Product_and_Docs", ROOT / "docs" / "search" / "GLOBAL_SEARCH_GUIDE.md", "GLOBAL_SEARCH_GUIDE.md"),
        ("01_Product_and_Docs", ROOT / "docs" / "demo" / "DEMO_DATA_GUIDE.md", "DEMO_DATA_GUIDE.md"),
        # 02
        ("02_Routes_and_Auth", ROOT / "routes" / "web.php", "web.php"),
        ("02_Routes_and_Auth", ROOT / "routes" / "api.php", "api.php"),
        ("02_Routes_and_Auth", ROOT / "bootstrap" / "app.php", "bootstrap_app.php"),
        ("02_Routes_and_Auth", ROOT / "app" / "Http" / "Middleware" / "EnsureUserHasRole.php", "EnsureUserHasRole.php"),
        ("02_Routes_and_Auth", ROOT / "app" / "Http" / "Middleware" / "EnsureUserIsActive.php", "EnsureUserIsActive.php"),
        ("02_Routes_and_Auth", ROOT / "app" / "Http" / "Controllers" / "Web" / "Concerns" / "BlocksFlockmanAccess.php", "BlocksFlockmanAccess.php"),
        ("02_Routes_and_Auth", ROOT / "app" / "Http" / "Controllers" / "Web" / "Concerns" / "EnforcesFinancialAccess.php", "EnforcesFinancialAccess.php"),
        ("02_Routes_and_Auth", ROOT / "app" / "Enums" / "UserRole.php", "UserRole.php"),
        ("02_Routes_and_Auth", ROOT / "app" / "Models" / "User.php", "User.php"),
        ("02_Routes_and_Auth", ROOT / "app" / "Http" / "Controllers" / "Api" / "AuthController.php", "Api_AuthController.php"),
        ("02_Routes_and_Auth", ROOT / "app" / "Http" / "Controllers" / "Web" / "AuthController.php", "Web_AuthController.php"),
        # 03
        ("03_Architecture_Examples", ROOT / "app" / "Http" / "Controllers" / "Api" / "FeedRecordController.php", "FeedRecordController.php"),
        ("03_Architecture_Examples", ROOT / "app" / "Services" / "FeedRecordService.php", "FeedRecordService.php"),
        ("03_Architecture_Examples", ROOT / "app" / "Http" / "Resources" / "FeedRecordResource.php", "FeedRecordResource.php"),
        ("03_Architecture_Examples", ROOT / "app" / "Http" / "Requests" / "FeedRecord" / "StoreFeedRecordRequest.php", "StoreFeedRecordRequest.php"),
        ("03_Architecture_Examples", ROOT / "app" / "Http" / "Controllers" / "Api" / "SyncController.php", "SyncController.php"),
        ("03_Architecture_Examples", ROOT / "app" / "Services" / "OfflineSyncService.php", "OfflineSyncService.php"),
        ("03_Architecture_Examples", ROOT / "app" / "Services" / "InventoryStockService.php", "InventoryStockService.php"),
        # 04
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "DashboardService.php", "DashboardService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "NotificationService.php", "NotificationService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Enums" / "NotificationType.php", "NotificationType.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "PoultryHouseService.php", "PoultryHouseService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "BatchAnalyticsService.php", "BatchAnalyticsService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "MortalityRecordService.php", "MortalityRecordService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "MortalityAnalysisService.php", "MortalityAnalysisService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "DiseaseDetectionService.php", "DiseaseDetectionService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "FarmObservationService.php", "FarmObservationService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "WeightRecordService.php", "WeightRecordService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "WeightPricingService.php", "WeightPricingService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "FinanceService.php", "FinanceService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "ReportService.php", "ReportService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "ReportScopeService.php", "ReportScopeService.php"),
        ("04_Core_Domain_Services", ROOT / "app" / "Services" / "VisitorSignatureService.php", "VisitorSignatureService.php"),
        # 05
        ("05_Models", ROOT / "app" / "Models" / "PoultryHouse.php", "PoultryHouse.php"),
        ("05_Models", ROOT / "app" / "Models" / "PoultryBatch.php", "PoultryBatch.php"),
        ("05_Models", ROOT / "app" / "Models" / "FeedRecord.php", "FeedRecord.php"),
        ("05_Models", ROOT / "app" / "Models" / "MedicineRecord.php", "MedicineRecord.php"),
        ("05_Models", ROOT / "app" / "Models" / "MortalityRecord.php", "MortalityRecord.php"),
        ("05_Models", ROOT / "app" / "Models" / "FarmObservation.php", "FarmObservation.php"),
        ("05_Models", ROOT / "app" / "Models" / "InventoryItem.php", "InventoryItem.php"),
        ("05_Models", ROOT / "app" / "Models" / "Visitor.php", "Visitor.php"),
        ("05_Models", ROOT / "app" / "Models" / "AppNotification.php", "AppNotification.php"),
        ("05_Models", ROOT / "app" / "Models" / "DiseaseDetection.php", "DiseaseDetection.php"),
        ("05_Models", ROOT / "app" / "Models" / "WeightRecord.php", "WeightRecord.php"),
        ("05_Models", ROOT / "app" / "Models" / "FarmSetting.php", "FarmSetting.php"),
        ("05_Models", ROOT / "app" / "Models" / "FinancialTransaction.php", "FinancialTransaction.php"),
        ("05_Models", ROOT / "app" / "Models" / "OfflineSyncLog.php", "OfflineSyncLog.php"),
        # 06
        ("06_Web_UI", ROOT / "resources" / "views" / "layouts" / "admin.blade.php", "admin.blade.php"),
        ("06_Web_UI", ROOT / "resources" / "views" / "dashboard.blade.php", "dashboard.blade.php"),
        ("06_Web_UI", ROOT / "resources" / "views" / "landing.blade.php", "landing.blade.php"),
        ("06_Web_UI", ROOT / "resources" / "views" / "auth" / "login.blade.php", "login.blade.php"),
        ("06_Web_UI", ROOT / "public" / "images" / "riamel-logo.jpg", "riamel-logo.jpg"),
        # 07
        ("07_ML_Service", ROOT / "ml-service" / "app.py", "app.py"),
        ("07_ML_Service", ROOT / "ml-service" / "README.md", "README.md"),
        ("07_ML_Service", ROOT / "ml-service" / "requirements.txt", "requirements.txt"),
        # 08 mobile
        ("08_Mobile_Flutter", MOBILE / "pubspec.yaml", "pubspec.yaml"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "main.dart", "main.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "core" / "constants" / "api_constants.dart", "api_constants.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "services" / "auth_service.dart", "auth_service.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "services" / "sync_service.dart", "sync_service.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "services" / "offline_recording_service.dart", "offline_recording_service.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "providers" / "auth_provider.dart", "auth_provider.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "providers" / "sync_provider.dart", "sync_provider.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "data" / "local" / "app_database.dart", "app_database.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "screens" / "auth" / "login_screen.dart", "login_screen.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "screens" / "shell" / "app_shell_screen.dart", "app_shell_screen.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "widgets" / "sync_coordinator.dart", "sync_coordinator.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "widgets" / "offline_banner.dart", "offline_banner.dart"),
        ("08_Mobile_Flutter", MOBILE / "lib" / "navigation" / "app_module.dart", "app_module.dart"),
        # 09
        ("09_Database_Seeders", ROOT / "database" / "seeders" / "DemoDataSeeder.php", "DemoDataSeeder.php"),
        ("09_Database_Seeders", ROOT / "database" / "seeders" / "DemoRefreshOperationalSeeder.php", "DemoRefreshOperationalSeeder.php"),
    ]

    copied = []
    missing = []
    for folder, src, name in pairs:
        dest = OUT / folder / name
        if copy_file(src, dest):
            copied.append(str(dest))
        else:
            missing.append(str(src))

    # README index
    readme = OUT / "00_READ_ME_FIRST" / "START_HERE.txt"
    readme.parent.mkdir(parents=True, exist_ok=True)
    readme.write_text(
        "RIAMEL Capstone System Study Pack\n"
        "=================================\n\n"
        "1. Open: RIAMEL_System_Explanation.docx  (overall explanation)\n"
        "2. Study folders 01–09 in order (see Section 11 of the Word file).\n"
        "3. Mobile source copies are under 08_Mobile_Flutter (from riamel-mobile).\n"
        "4. Full live code still lives in:\n"
        "   - C:\\laragon\\www\\riamel-poultry\n"
        "   - C:\\laragon\\www\\riamel-mobile\n\n"
        "Brand: yellow + forest green (owner logo).\n",
        encoding="utf-8",
    )

    return copied, missing


def main():
    OUT.mkdir(parents=True, exist_ok=True)
    docx_path = OUT / "RIAMEL_System_Explanation.docx"
    build_docx(docx_path)
    copied, missing = copy_study_files()
    # also place a copy of the docx reference note in 00
    shutil.copy2(docx_path, OUT / "00_READ_ME_FIRST" / "RIAMEL_System_Explanation.docx")
    print(f"DOCX: {docx_path}")
    print(f"Copied: {len(copied)}")
    print(f"Missing: {len(missing)}")
    for m in missing:
        print(f"  MISSING: {m}")


if __name__ == "__main__":
    main()

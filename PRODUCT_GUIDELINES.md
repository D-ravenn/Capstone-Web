# Riamel Poultry Farm Management System — Product Direction & UX Guidelines

**Status:** Permanent product guideline  
**Applies to:** Backend, web, Flutter, dashboard, analytics, notifications, reporting, AI

---

## Purpose

The system is for actual poultry farm operations. Prioritize **usability, speed, traceability, and decision support** over visual complexity.

**Users:** Farm Manager · Secretary · Flockmen

**Not:** social media, full accounting software, or entertainment.

---

## Core design philosophy

### Prioritize
- Fast data entry
- Simple navigation
- Operational clarity
- Actionable insights
- Mobile usability
- Decision support

### Avoid
- Unnecessary animations
- Decorative dashboards
- Complex workflows
- Redundant notifications
- Overengineered AI features

---

## Notification system

Notifications must only be generated for events that **require action**. Do not notify for routine operations.

### Required fields
- Icon
- Title
- Description
- Related poultry house
- Related batch
- Timestamp
- Priority
- Read status
- Archived status

### Statuses
- Unread
- Read
- Archived

### Priority levels
- Critical
- Warning
- Informational

### Inventory notifications
Generate when:
- Feed stock falls below reorder level
- Medicine stock falls below reorder level
- Inventory reaches critical stock level
- Item expires within 30 / 14 / 7 days

### Batch notifications
Generate when:
- Mortality exceeds a configurable threshold
- Mortality spikes vs previous days
- Feed / medicine / environmental records are missing
- Batch reaches harvest age
- Daily operations were not completed

### Environmental notifications
Generate when:
- Temperature above or below recommended range
- Humidity abnormal
- Observations indicate risk

### Visitor & biosecurity notifications
Generate when:
- Visitor check-in
- Visitor stays beyond expected time
- QR code expires
- Sanitation procedure fails

### Approval notifications
Generate when:
- Secretary-created accounts need approval
- User roles change
- Sensitive inventory adjustments need review

---

## Dashboard principles

The dashboard must answer: **"How is the farm doing right now?"**

Prefer operational information over decorative charts.

### Top summary cards
- Active batches
- Total birds alive
- Today's mortality
- Today's feed consumption
- Low-stock inventory items
- Visitors today

### House status board
Columns: House · Batch · Age (days) · Birds Alive · Status

Statuses: Healthy · Warning · Critical

### Mortality analytics
- Daily / weekly mortality trend
- Mortality rate
- Comparison vs previous batches
- Mortality spikes  
Filters: poultry house, batch, date range

### Feed analytics
- Daily / weekly consumption
- By batch
- Feed efficiency trends
- Feed vs mortality comparison

### Inventory analytics
- Feed / medicine distribution
- Low-stock and expiring items
- Stock movement history

### Visitor analytics
- Today / this week
- History
- Most visited houses
- Biosecurity compliance status

---

## Reporting system

Support **PDF** and **spreadsheet** export.

### Operational reports
- Feed consumption
- Medicine usage
- Mortality
- Environmental
- Visitor log  

Filters: date range, poultry house, batch, user

### Batch performance report
Batch code, house, arrival/harvest dates, bird count, current population, mortality count/rate, feed consumed, medicine usage, operational notes

### Inventory reports
Summary, stock movement, low-stock, expiring inventory

### Financial reports (simple only)
Feed / medicine / operational expenses, estimated revenue, estimated profit/loss  

Do **not** replace accounting software.

---

## Mobile application (Flutter)

Primary users: flockmen and field personnel.

### Prioritize
Large buttons, one-handed use, minimal typing, fast loading, offline support, QR scanning, quick actions

### Avoid
Deep navigation trees, small tap targets, excessive forms

### Quick actions (one-tap)
Record feed · medicine · mortality · environmental · farm observations · Scan visitor QR · View notifications

---

## UI design

**Use:** yellow + forest green brand accents (owner colors), white backgrounds, neutral grays, subtle warning colors  

**Avoid:** neon, heavy gradients, gaming-style UI, excessive visual effects, purple themes, dark-mode-first designs  

**Prioritize:** readability, accessibility, simplicity, consistency

---

## Animation

Support usability only. Duration **200–300 ms**.

**OK:** page transitions, skeleton loaders, pull-to-refresh, success confirmation, fade-in cards  

**Avoid:** animated backgrounds, particles, excessive bounce, complex transitions  

Performance > visual effects.

---

## AI features

AI is **advisory only**. Never replaces farm personnel. Never diagnoses diseases. Always present as suggestions.

### Supported
- Detect unusual mortality patterns
- Compare current vs historical batches
- Detect mortality spikes
- Analyze environmental observations
- Generate operational recommendations
- Identify risk indicators
- Summarize trends
- Image-based health **screening** (possible disease indication + confidence score), always labeled advisory and ending with “Consult a veterinarian for confirmation”

### Prohibited
- Disease **diagnosis** (stating a bird “has” a disease as fact)
- Veterinary / treatment recommendations (naming medicines or treatment plans)
- Autonomous decision making
- Automated treatment
- Predicting exact mortality outcomes

---

## Final product priorities

1. Mortality analytics dashboard  
2. Intelligent notification system  
3. Batch performance reporting  
4. Inventory monitoring  
5. Visitor biosecurity tracking  

Every future feature must improve operational efficiency, monitoring, traceability, or decision support.

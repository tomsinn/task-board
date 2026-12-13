# Customer Relationship Management (CRM) & Sales Pipelines

- Examples: HubSpot, Pipedrive, Salesforce
- What it does: Tracks leads, companies, contacts, deal stages, and revenue forecasting.
- Why it fits your stack: Your drag-and-drop board architecture maps directly to a Sales Deal Pipeline (e.g., Lead → Qualified → Proposal → Won), paired with contact records, activity logs, and email/call notes.

# Customer Support Helpdesk & Ticketing

- Examples: Zendesk, Intercom, Freshdesk
- What it does: Manages external customer inquiries via a shared inbox, SLA timers, ticket priorities, canned responses, and customer satisfaction ratings.
- Why it fits your stack: Shares DNA with issue tracking (statuses, assignees, comments, audit trails) while adding customer-facing portals and SLA tracking.

# Invoicing, Billing & Expense Management

- Examples: FreshBooks, Stripe Billing, Expensify
- What it does: Creates client invoices, tracks paid/overdue balances, manages recurring retainers, and logs employee expenses/receipts.
- Why it fits your stack: Great showcase for financial precision, PDF generation, tax calculations, and Filament admin reporting.

# OKRs & Performance Goal Tracking

- Examples: Lattice, 15Five, Workboard
- What it does: Aligns company-wide Objectives with measurable Key Results (KRs), weekly check-ins, and 1-on-1 meeting agendas.
- Why it fits your stack: Uses hierarchical progress rollups (Key Results feeding into Objectives) and executive dashboards.

----------

# Latest Ideas

1. PDF Invoice Download / Email Dispatch: Server-side PDF export + queued email delivery with attached PDF from /invoices/{invoice}.
2. CRM & Sales Pipeline: Company, Contact, and Deal models with a drag-and-drop deal pipeline board, deal values/probabilities, and activity notes.
3. OKRs & Goal Tracking: Objective and KeyResult models with percentage progress rollups, weekly check-ins, and executive dashboard widgets.
4. Inline Board Column Management & Real-Time Sync: Add/rename/configure board columns directly on /board + broadcast live board updates via Laravel Reverb.
5. Pest v4 Browser / E2E Tests: End-to-end Chromium browser test suite covering drag-and-drop, live timers, wiki editing, invoice generation, and role-based DOM visibility.

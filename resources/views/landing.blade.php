@extends('layouts.landing')

@section('title', 'Riamel Poultry Farm Management System')

@php
    $broilerCount = $stats['broilers'] > 0 ? $stats['broilers'] : 80000;
    $houseCount = max($stats['houses'], 1);
@endphp

@section('content')

{{-- ── Navigation ── --}}
<div class="landing-nav-wrap">
    <header class="landing-nav">
        <a href="{{ route('home') }}" class="landing-brand">
            <span class="landing-brand-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3L4 9v12h16V9l-8-6zm0 2.5L18 10v9H6v-9l6-4.5z"/></svg>
            </span>
            <span class="landing-brand-text">
                <strong>Riamel Poultry Farm</strong>
                <small>Management System</small>
            </span>
        </a>
        <ul class="landing-nav-links">
            <li><a href="#home">Home</a></li>
            <li><a href="#features">Features</a></li>
            <li><a href="#workflow">Workflow</a></li>
            <li><a href="#analytics">Analytics</a></li>
            <li><a href="#platform">Platform</a></li>
            <li><a href="#security">Security</a></li>
        </ul>
        <div class="landing-nav-actions">
            <x-dev.quick-login variant="compact" />
            <a href="{{ route('login') }}" class="btn-landing btn-landing-primary">Login</a>
            <button class="landing-nav-toggle" aria-label="Toggle menu" aria-expanded="false">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </header>
</div>

{{-- ── Hero ── --}}
<section id="home" class="landing-hero">
    <div class="landing-container">
        <div class="landing-hero-grid">
            <div class="reveal">
                <span class="section-eyebrow">Integrator-Based Poultry Operations</span>
                <h1>Monitor, Manage, and Analyze Poultry Operations in One Platform</h1>
                <p class="lead">
                    A professional poultry farm management platform for integrator-based broiler operations.
                    Centralize houses, batches, feed, inventory, mortality, environmental monitoring,
                    visitor logging, and advisory analytics — with web administration and mobile field recording.
                </p>
                <div class="landing-hero-actions">
                    <a href="{{ route('login') }}" class="btn-landing btn-landing-primary">Login to System</a>
                    <a href="#features" class="btn-landing btn-landing-outline">Learn More</a>
                </div>
                <x-dev.quick-login variant="hero" />
                <div class="landing-hero-badges">
                    <span class="hero-badge">Web + Mobile</span>
                    <span class="hero-badge">Offline Sync</span>
                    <span class="hero-badge">QR Logging</span>
                    <span class="hero-badge">Advisory AI</span>
                </div>
            </div>

            <div class="reveal reveal-delay-2">
                <div class="dashboard-mockup" aria-hidden="true">
                    <div class="mockup-topbar">
                        <span class="mockup-dot red"></span>
                        <span class="mockup-dot yellow"></span>
                        <span class="mockup-dot green"></span>
                        <span class="mockup-title">Dashboard · Farm Overview</span>
                    </div>
                    <div class="mockup-body">
                        <div class="mockup-sidebar" aria-hidden="true">
                            <div class="mockup-nav-item active"></div>
                            <div class="mockup-nav-item"></div>
                            <div class="mockup-nav-item"></div>
                            <div class="mockup-nav-item"></div>
                            <div class="mockup-nav-item"></div>
                        </div>
                        <div class="mockup-main">
                            <div class="mockup-kpis">
                                <div class="mockup-kpi">
                                    <div class="mockup-kpi-label">Total birds</div>
                                    <div class="mockup-kpi-value">{{ number_format($broilerCount) }}</div>
                                </div>
                                <div class="mockup-kpi">
                                    <div class="mockup-kpi-label">Active batches</div>
                                    <div class="mockup-kpi-value">{{ $stats['active_batches'] }}</div>
                                </div>
                                <div class="mockup-kpi">
                                    <div class="mockup-kpi-label">Records today</div>
                                    <div class="mockup-kpi-value">{{ $stats['daily_records'] }}</div>
                                </div>
                            </div>
                            <div class="mockup-chart">
                                <div class="mockup-chart-title">Mortality trend · Last 7 days</div>
                                <div class="mockup-bars" data-height="80">
                                    <div class="mockup-bar" data-h="35"></div>
                                    <div class="mockup-bar" data-h="50"></div>
                                    <div class="mockup-bar" data-h="30"></div>
                                    <div class="mockup-bar" data-h="65"></div>
                                    <div class="mockup-bar" data-h="45"></div>
                                    <div class="mockup-bar" data-h="55"></div>
                                    <div class="mockup-bar" data-h="40"></div>
                                </div>
                            </div>
                            <div class="mockup-houses">
                                <div class="mockup-house"><span class="mockup-house-status"></span>House A · Healthy</div>
                                <div class="mockup-house"><span class="mockup-house-status"></span>House B · Healthy</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <p class="integrator-strip reveal">
            <strong>Operational context:</strong> Built for Riamel Poultry Farm, Kidapawan City — integrator-based broiler production with
            <strong>Vitarich</strong>, supporting managers, secretaries, and flockmen in daily farm monitoring.
        </p>
    </div>
</section>

{{-- ── Statistics ── --}}
<section class="landing-stats" aria-label="Farm statistics">
    <div class="landing-container">
        <div class="landing-stats-grid reveal">
            <div class="landing-stat">
                <p class="num" data-count="{{ $broilerCount }}" data-suffix="+">0</p>
                <p class="lbl">Broilers Managed</p>
            </div>
            <div class="landing-stat">
                <p class="num" data-count="{{ $houseCount }}">0</p>
                <p class="lbl">Poultry Houses</p>
            </div>
            <div class="landing-stat">
                <p class="num" data-count="24" data-suffix="/7">0</p>
                <p class="lbl">Monitoring</p>
            </div>
            <div class="landing-stat">
                <p class="num" data-count="100" data-suffix="%">0</p>
                <p class="lbl">Digital Records</p>
            </div>
        </div>
    </div>
</section>

{{-- ── Features ── --}}
<section id="features" class="landing-section">
    <div class="landing-container">
        <div class="section-header reveal">
            <span class="section-eyebrow">Platform Capabilities</span>
            <h2>Everything Your Farm Needs to Operate Efficiently</h2>
            <p>Integrated modules for daily poultry operations, from batch creation to harvest analysis.</p>
        </div>
        <div class="feature-grid">
            <article class="feature-card reveal">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                </div>
                <h3>Poultry Batch Management</h3>
                <p>Track production cycles, house assignments, batch lifecycle, and historical records across your farm.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 7h16v12H4z"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>
                </div>
                <h3>Feed &amp; Inventory Monitoring</h3>
                <p>Monitor feed consumption, stock levels, medicine supplies, and receive low-stock notifications.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3>Mortality Monitoring</h3>
                <p>Record daily mortality with optional image documentation, trend analysis, and management reports.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 3v18M3 12h18"/><circle cx="12" cy="12" r="9"/></svg>
                </div>
                <h3>Chicken Weight Analytics</h3>
                <p>Monitor growth progression, weight history, harvest summaries, and batch performance comparison.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                </div>
                <h3>Financial Monitoring</h3>
                <p>Track poultry sales revenue, manure income, feed and medicine expenses, and estimated profit summaries.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 19V5M4 19h16M8 16V8M12 16v-6M16 16v-4"/></svg>
                </div>
                <h3>AI-Assisted Analytics</h3>
                <p>Generate advisory insights from historical farm records to identify mortality trends and operational risks.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="4" y="4" width="6" height="6"/><rect x="14" y="4" width="6" height="6"/><rect x="4" y="14" width="6" height="6"/><path d="M14 14h2v2h-2zM18 14h2v2h-2zM14 18h2v2h-2zM18 18h2v2h-2z"/></svg>
                </div>
                <h3>QR Visitor Logging</h3>
                <p>Secure visitor registration, sanitation records, entry and exit logs, and biosecurity traceability.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                </div>
                <h3>Reports &amp; Analytics</h3>
                <p>Generate operational reports, mortality summaries, feed analytics, and exportable farm performance data.</p>
            </article>
        </div>
    </div>
</section>

{{-- ── Workflow ── --}}
<section id="workflow" class="landing-section landing-section-alt">
    <div class="landing-container">
        <div class="section-header reveal">
            <span class="section-eyebrow">Production Workflow</span>
            <h2>How the System Works</h2>
            <p>From chick arrival to harvest analysis — aligned with integrator-based broiler operations.</p>
        </div>
        <div class="workflow-timeline reveal">
            <div class="workflow-step">
                <div class="workflow-num">1</div>
                <h4>Chicks Supplied</h4>
                <p>Vitarich delivers chicks to the farm</p>
            </div>
            <div class="workflow-step">
                <div class="workflow-num">2</div>
                <h4>Batch Created</h4>
                <p>Assign batch to poultry house</p>
            </div>
            <div class="workflow-step">
                <div class="workflow-num">3</div>
                <h4>Daily Monitoring</h4>
                <p>Field records via mobile app</p>
            </div>
            <div class="workflow-step">
                <div class="workflow-num">4</div>
                <h4>Feed &amp; Medicine</h4>
                <p>Track consumption and inventory</p>
            </div>
            <div class="workflow-step">
                <div class="workflow-num">5</div>
                <h4>Weight Monitoring</h4>
                <p>Record growth and performance</p>
            </div>
            <div class="workflow-step">
                <div class="workflow-num">6</div>
                <h4>Harvest &amp; Revenue</h4>
                <p>Summarize production and finances</p>
            </div>
        </div>
    </div>
</section>

{{-- ── Dashboard Showcase ── --}}
<section id="showcase" class="landing-section">
    <div class="landing-container">
        <div class="section-header reveal">
            <span class="section-eyebrow">System Preview</span>
            <h2>Built for Real Farm Operations</h2>
            <p>Web dashboards and mobile interfaces designed for managers, secretaries, and flockmen.</p>
        </div>
        <div class="showcase-carousel reveal">
            <div class="showcase-track">
                <article class="showcase-card">
                    <div class="showcase-preview">
                        <div class="showcase-mini">
                            <p class="showcase-mini__title">Management Dashboard</p>
                            <div class="showcase-mini__kpis">
                                <div class="showcase-mini__kpi">Batches</div>
                                <div class="showcase-mini__kpi">Birds</div>
                                <div class="showcase-mini__kpi">Alerts</div>
                            </div>
                            <div class="showcase-mini__bar showcase-mini__bar--accent"></div>
                            <div class="showcase-mini__bar"></div>
                            <div class="showcase-mini__bar"></div>
                            <p class="showcase-mini__sub">KPI cards · Mortality trends · House status</p>
                        </div>
                    </div>
                    <h4>Management Dashboard</h4>
                    <p>Real-time overview of active batches, birds alive, mortality, feed consumption, and alerts.</p>
                </article>
                <article class="showcase-card">
                    <div class="showcase-preview">
                        <div class="showcase-mini">
                            <p class="showcase-mini__title">Poultry Houses</p>
                            <div class="showcase-mini__bar showcase-mini__bar--accent"></div>
                            <div class="showcase-mini__bar"></div>
                            <p class="showcase-mini__sub">Capacity · Status · Batch assignment</p>
                        </div>
                    </div>
                    <h4>Poultry House Management</h4>
                    <p>Monitor house capacity, status, and active batch assignments across the farm.</p>
                </article>
                <article class="showcase-card">
                    <div class="showcase-preview">
                        <div class="showcase-mini">
                            <p class="showcase-mini__title">Analytics &amp; Reports</p>
                            <div class="showcase-mini__kpis">
                                <div class="showcase-mini__kpi">Mortality</div>
                                <div class="showcase-mini__kpi">Weight</div>
                                <div class="showcase-mini__kpi">Finance</div>
                            </div>
                            <div class="showcase-mini__bar showcase-mini__bar--accent"></div>
                            <p class="showcase-mini__sub">Production · Financial · Exportable reports</p>
                        </div>
                    </div>
                    <h4>Analytics &amp; Reports</h4>
                    <p>Production analytics, mortality trends, weight progression, and financial monitoring.</p>
                </article>
            </div>
            <div class="showcase-dots" aria-hidden="true">
                <button class="showcase-dot active" aria-label="Slide 1"></button>
                <button class="showcase-dot" aria-label="Slide 2"></button>
                <button class="showcase-dot" aria-label="Slide 3"></button>
            </div>
        </div>
    </div>
</section>

{{-- ── AI Analytics ── --}}
<section id="analytics" class="landing-section landing-section-alt">
    <div class="landing-container">
        <div class="ai-section-grid">
            <div class="reveal">
                <span class="section-eyebrow">Advisory Intelligence</span>
                <h2 class="landing-section-title">AI-Assisted Mortality Analytics</h2>
                <p class="landing-section-lead">
                    AI-assisted analytics helps identify mortality trends and operational risks using historical farm data —
                    including mortality records, environmental observations, feed consumption, and medicine records.
                </p>
                <ul class="landing-checklist">
                    <li>Advisory only — final decisions remain with farm personnel</li>
                    <li>Mortality images are stored for documentation, not analyzed by AI</li>
                    <li>No veterinary diagnosis or autonomous decision-making</li>
                </ul>
            </div>
            <div class="ai-panel reveal reveal-delay-1">
                <div class="ai-panel-label">Mortality Risk Indicators</div>
                <div class="ai-chart-mock">
                    <div class="mockup-chart-title">7-day mortality trend vs. baseline</div>
                    <div class="mockup-bars" data-height="80">
                        <div class="mockup-bar mockup-bar--dim" data-h="30"></div>
                        <div class="mockup-bar mockup-bar--dim" data-h="40"></div>
                        <div class="mockup-bar mockup-bar--dim" data-h="35"></div>
                        <div class="mockup-bar" data-h="70"></div>
                        <div class="mockup-bar" data-h="55"></div>
                        <div class="mockup-bar" data-h="60"></div>
                        <div class="mockup-bar" data-h="45"></div>
                    </div>
                </div>
                <ul class="ai-risk-list">
                    <li><span class="risk-dot warning"></span> Elevated mortality in House B — advisory review recommended</li>
                    <li><span class="risk-dot info"></span> Feed consumption below batch average</li>
                    <li><span class="risk-dot ok"></span> Environmental readings within normal range</li>
                </ul>
                <div class="ai-disclaimer">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                    <span>AI outputs are suggestions for management review. They do not replace veterinarians or farm personnel judgment.</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── Web + Mobile ── --}}
<section id="platform" class="landing-section">
    <div class="landing-container">
        <div class="platform-grid">
            <div class="reveal">
                <span class="section-eyebrow">Cross-Platform</span>
                <h2 class="landing-section-title">Web &amp; Mobile Integration</h2>
                <p class="landing-section-lead">
                    Managers and secretaries use the web management interface. Flockmen record field operations
                    through the Flutter mobile app. Both platforms share the same database via the REST API.
                </p>
                <div class="platform-features">
                    <div class="platform-feat">
                        <div class="platform-feat-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4"/></svg>
                        </div>
                        <div>
                            <h4>Offline Synchronization</h4>
                            <p>Record in the field, sync when connected</p>
                        </div>
                    </div>
                    <div class="platform-feat">
                        <div class="platform-feat-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                        </div>
                        <div>
                            <h4>Real-Time Updates</h4>
                            <p>Shared data across web and mobile</p>
                        </div>
                    </div>
                    <div class="platform-feat">
                        <div class="platform-feat-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>
                        </div>
                        <div>
                            <h4>Field Recording</h4>
                            <p>Fast mobile entry for flockmen</p>
                        </div>
                    </div>
                    <div class="platform-feat">
                        <div class="platform-feat-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                        </div>
                        <div>
                            <h4>Shared Database</h4>
                            <p>Single source of truth via REST API</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="device-mockups reveal reveal-delay-1">
                <div class="laptop-mockup">
                    <div class="laptop-screen">
                        <div class="mockup-kpis mockup-kpis--compact">
                            <div class="mockup-kpi"><div class="mockup-kpi-label">Batches</div><div class="mockup-kpi-value">{{ $stats['active_batches'] }}</div></div>
                            <div class="mockup-kpi"><div class="mockup-kpi-label">Records today</div><div class="mockup-kpi-value">{{ $stats['daily_records'] }}</div></div>
                            <div class="mockup-kpi"><div class="mockup-kpi-label">Inventory</div><div class="mockup-kpi-value">{{ $stats['inventory_items'] }}</div></div>
                        </div>
                        <div class="mockup-chart mockup-chart--compact">
                            <div class="mockup-chart-title">Production overview</div>
                            <div class="mockup-bars" data-height="50">
                                <div class="mockup-bar" data-h="60"></div>
                                <div class="mockup-bar" data-h="80"></div>
                                <div class="mockup-bar" data-h="45"></div>
                                <div class="mockup-bar" data-h="70"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="phone-mockup">
                    <div class="phone-screen">
                        <div class="phone-notch"></div>
                        <div class="phone-screen-header">Quick Actions</div>
                        <div class="phone-action">Record feed</div>
                        <div class="phone-action">Log mortality</div>
                        <div class="phone-action">Scan visitor QR</div>
                        <div class="phone-action">Environmental</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── Security ── --}}
<section id="security" class="landing-section landing-section-alt">
    <div class="landing-container">
        <div class="section-header reveal">
            <span class="section-eyebrow">Trust &amp; Reliability</span>
            <h2>Secure and Reliable Operations</h2>
            <p>Built with role-based access and traceability for production farm environments.</p>
        </div>
        <div class="security-grid reveal">
            <div class="security-card">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                <h4>Secure Authentication</h4>
                <p>Role-based login for managers, secretaries, and flockmen.</p>
            </div>
            <div class="security-card">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                <h4>Role-Based Access</h4>
                <p>Each user sees only the features relevant to their role.</p>
            </div>
            <div class="security-card">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6"/></svg>
                <h4>Audit Trails</h4>
                <p>Traceable records for mortality, visitors, and inventory movements.</p>
            </div>
            <div class="security-card">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="4" y="4" width="6" height="6"/><rect x="14" y="4" width="6" height="6"/><rect x="4" y="14" width="6" height="6"/><path d="M14 14h2v2h-2zM18 14h2v2h-2z"/></svg>
                <h4>QR Verification</h4>
                <p>Visitor entry and exit logged with sanitation records.</p>
            </div>
            <div class="security-card">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                <h4>Data Integrity</h4>
                <p>Centralized MySQL database with consistent record storage.</p>
            </div>
            <div class="security-card">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <h4>Biosecurity Logging</h4>
                <p>Documented visitor control aligned with farm protocols.</p>
            </div>
        </div>
    </div>
</section>

{{-- ── Footer ── --}}
<footer id="contact" class="landing-footer">
    <div class="landing-container">
        <div class="landing-footer-inner">
            <div class="landing-footer-brand">
                <div class="footer-logo-row">
                    <span class="footer-logo" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3L4 9v12h16V9l-8-6zm0 2.5L18 10v9H6v-9l6-4.5z"/></svg>
                    </span>
                    <div>
                        <h4>Riamel Poultry Farm</h4>
                        <small class="footer-brand-sub">Management System</small>
                    </div>
                </div>
                <p>Integrated poultry farm management for monitoring, traceability, and data-driven decision support at Riamel Poultry Farm, Kidapawan City.</p>
                <div class="landing-footer-meta">Version 1.0 · Web + Mobile · REST API</div>
            </div>
            <div>
                <h4>Features</h4>
                <ul>
                    <li><a href="#features">Batch Management</a></li>
                    <li><a href="#features">Feed &amp; Inventory</a></li>
                    <li><a href="#analytics">AI Analytics</a></li>
                    <li><a href="#platform">Mobile App</a></li>
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <p>Barangay Sumbak, Kidapawan City</p>
                <p>Email: operations@riamelfarm.com</p>
                <p class="landing-footer-capstone">
                    Capstone Project · BS Information Systems<br>
                    University of Southern Mindanao
                </p>
            </div>
        </div>
        <p class="landing-footer-bottom">&copy; {{ date('Y') }} Riamel Poultry Farm Management System. All rights reserved.</p>
    </div>
</footer>

@endsection

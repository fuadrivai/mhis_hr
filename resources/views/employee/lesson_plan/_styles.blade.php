<style>
    .right_col .page-title:first-child {
        display: none;
    }

    .lp-wrap {
        --lp-bg: #f6f8fa;
        --lp-surface: #ffffff;
        --lp-border: #e2e8f0;
        --lp-ink: #1e293b;
        --lp-muted: #64748b;
        --lp-teal: #0f766e;
        --lp-teal-soft: #e6f6f3;
        --lp-green: #059669;
        --lp-green-soft: #ecfdf5;
        --lp-amber: #d97706;
        --lp-amber-soft: #fff7ed;
        --lp-red: #dc2626;
        --lp-red-soft: #fef2f2;
        --lp-blue: #2563eb;
        --lp-blue-soft: #eff6ff;
        padding: 4px 2px 28px;
        color: var(--lp-ink);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
    }

    .lp-wrap *, .lp-wrap *::before, .lp-wrap *::after {
        box-sizing: border-box;
    }

    .lp-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 22px;
        margin-bottom: 18px;
        background: linear-gradient(135deg, #ffffff 0%, #f4fbf9 70%, #f8fafc 100%);
        border: 1px solid var(--lp-border);
        border-radius: 16px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }

    .lp-topbar-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .lp-topbar-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--lp-teal) 0%, #14b8a6 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        box-shadow: 0 6px 14px rgba(15, 118, 110, 0.22);
        flex-shrink: 0;
    }

    .lp-topbar h1 {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        color: var(--lp-ink);
        line-height: 1.25;
    }

    .lp-topbar p {
        margin: 3px 0 0;
        font-size: 13px;
        color: var(--lp-muted);
    }

    .lp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    @media (max-width: 991px) {
        .lp-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 520px) {
        .lp-kpi-grid { grid-template-columns: 1fr; }
    }

    .lp-kpi {
        background: var(--lp-surface);
        border: 1px solid var(--lp-border);
        border-radius: 14px;
        padding: 15px 18px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        cursor: pointer;
        transition: all 0.15s ease;
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .lp-kpi:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.06);
        border-color: #cbd5e1;
    }

    .lp-kpi.active-filter {
        border-color: var(--lp-teal);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.14);
    }

    .lp-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }

    .lp-kpi-val {
        font-size: 24px;
        font-weight: 800;
        line-height: 1.1;
        color: var(--lp-ink);
    }

    .lp-kpi-val small {
        font-size: 13px;
        font-weight: 600;
        color: var(--lp-muted);
    }

    .lp-kpi-label {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--lp-muted);
        margin-top: 3px;
    }

    .lp-tone-red { background: var(--lp-red-soft); color: var(--lp-red); }
    .lp-tone-amber { background: var(--lp-amber-soft); color: var(--lp-amber); }
    .lp-tone-blue { background: var(--lp-blue-soft); color: var(--lp-blue); }
    .lp-tone-green { background: var(--lp-green-soft); color: var(--lp-green); }

    /* Soft alerts immune to Gentelella solid red overrides */
    .lp-notice {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        border-radius: 12px;
        margin-bottom: 16px;
        font-size: 13.5px;
        line-height: 1.45;
    }

    .lp-notice-text {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .lp-notice-danger {
        background: var(--lp-red-soft);
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .lp-notice-success {
        background: var(--lp-green-soft);
        border: 1px solid #a7f3d0;
        color: #065f46;
    }

    .lp-notice-info {
        background: var(--lp-blue-soft);
        border: 1px solid #bfdbfe;
        color: #1e40af;
    }

    /* Filter Toolbar */
    .lp-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: var(--lp-surface);
        border: 1px solid var(--lp-border);
        border-radius: 14px;
        padding: 12px 14px;
        margin-bottom: 18px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.025);
    }

    .lp-pill-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .lp-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 13px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .lp-pill-btn:hover {
        background: #eef2f6;
        color: var(--lp-ink);
        border-color: #cbd5e1;
    }

    .lp-pill-btn.active {
        background: var(--lp-teal);
        border-color: var(--lp-teal);
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(15, 118, 110, 0.2);
    }

    .lp-controls-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .lp-wrap .lp-control {
        height: 36px !important;
        padding: 6px 11px !important;
        border-radius: 10px !important;
        border: 1px solid #d5dfe7 !important;
        background-color: #ffffff !important;
        color: var(--lp-ink) !important;
        font-size: 13px !important;
        box-shadow: none !important;
        outline: none !important;
    }

    .lp-wrap .lp-control:focus {
        border-color: var(--lp-teal) !important;
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12) !important;
    }

    .lp-search-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    .lp-search-wrap i {
        position: absolute;
        left: 11px;
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .lp-search-wrap .lp-control {
        padding-left: 31px !important;
        width: 210px;
    }

    /* Buttons immune to Gentelella */
    .lp-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid transparent;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.15s ease;
        white-space: nowrap;
        line-height: 1;
    }

    .lp-btn-sm {
        height: 32px;
        padding: 0 12px;
        font-size: 12px;
        border-radius: 8px;
    }

    .lp-btn-xs {
        height: 28px;
        padding: 0 10px;
        font-size: 12px;
        border-radius: 7px;
    }

    .lp-btn-teal { background: var(--lp-teal); color: #ffffff !important; }
    .lp-btn-teal:hover { background: #0c625b; }
    .lp-btn-primary { background: #2563eb; color: #ffffff !important; }
    .lp-btn-primary:hover { background: #1d4ed8; }
    .lp-btn-danger { background: #dc2626; color: #ffffff !important; }
    .lp-btn-danger:hover { background: #b91c1c; }
    .lp-btn-danger-soft { background: var(--lp-red-soft); color: var(--lp-red) !important; border-color: #fecaca; }
    .lp-btn-danger-soft:hover { background: #fee2e2; }
    .lp-btn-info-soft { background: var(--lp-blue-soft); color: var(--lp-blue) !important; border-color: #bfdbfe; }
    .lp-btn-info-soft:hover { background: #dbeafe; }
    .lp-btn-soft { background: #f8fafc; color: #334155 !important; border-color: #dbe3ec; }
    .lp-btn-soft:hover { background: #eef2f6; color: var(--lp-ink) !important; }
    .lp-btn-success { background: #059669; color: #ffffff !important; }
    .lp-btn-success:hover { background: #047857; }

    /* Badges immune to Gentelella .label overrides */
    .lp-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
    }

    .lp-badge-red { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .lp-badge-amber { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
    .lp-badge-blue { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .lp-badge-green { background: #d1fae5; color: #047857; border: 1px solid #a7f3d0; }
    .lp-badge-teal { background: #ccfbf1; color: #0f766e; border: 1px solid #99f6e4; }
    .lp-badge-muted { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

    /* Target Cards */
    .lp-card {
        background: var(--lp-surface);
        border: 1px solid var(--lp-border);
        border-radius: 14px;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.03);
        margin-bottom: 14px;
        overflow: hidden;
    }

    .lp-card.has-revision {
        border-color: #fca5a5;
    }

    .lp-card-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 18px;
        background: #ffffff;
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .lp-card.has-revision > .lp-card-header {
        background: linear-gradient(90deg, #fff8f8 0%, #ffffff 55%);
    }

    .lp-card-header:hover {
        background: #fafcfd;
    }

    .lp-card-title-block {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .lp-card-title-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .lp-card-title {
        font-size: 15px;
        font-weight: 700;
        color: var(--lp-ink);
        margin: 0;
    }

    .lp-card-meta-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        padding-left: 20px;
    }

    .lp-card-summary {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .lp-card-body-table {
        border-top: 1px solid #eef2f6;
    }

    /* Clean modern table */
    .lp-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
    }

    .lp-table thead th {
        padding: 10px 16px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--lp-muted);
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .lp-table tbody td {
        padding: 12px 16px;
        font-size: 13px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .lp-table tbody tr:last-child td {
        border-bottom: none;
    }

    .lp-table tbody tr:hover td {
        background: #fafcfd;
    }

    /* Multi-segment thin progress bar */
    .lp-seg-bar {
        display: flex;
        width: 100%;
        height: 8px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin-bottom: 6px;
    }

    .lp-seg-approved { background: #10b981; }
    .lp-seg-revision { background: #ef4444; }
    .lp-seg-submitted { background: #3b82f6; }

    .lp-seg-legend {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
        font-size: 11.5px;
        color: var(--lp-muted);
    }

    .lp-meta-card {
        background: #f8fafc;
        border: 1px solid var(--lp-border);
        border-radius: 14px;
        padding: 14px 18px;
        margin-bottom: 18px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
    }

    .lp-revision-note {
        background: var(--lp-red-soft);
        border-left: 3px solid var(--lp-red);
        color: #7f1d1d;
        padding: 6px 10px;
        margin-top: 6px;
        border-radius: 4px;
        font-size: 12px;
        line-height: 1.4;
    }

    .lp-batch-footer {
        background: #f8fafc;
        border: 1px solid var(--lp-border);
        border-radius: 14px;
        padding: 16px 18px;
        margin-top: 18px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
    }

    .lp-no-lesson-label {
        font-weight: 600;
        font-size: 11.5px;
        margin-top: 6px;
        margin-bottom: 0;
        cursor: pointer;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
</style>

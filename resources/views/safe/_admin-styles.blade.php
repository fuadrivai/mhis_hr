<style>
    .right_col .page-title:first-child {
        display: none;
    }

    .safe-wrap {
        --safe-bg: #f6f8fa;
        --safe-surface: #ffffff;
        --safe-border: #e4e9ee;
        --safe-ink: #1e293b;
        --safe-muted: #64748b;
        --safe-teal: #0f766e;
        --safe-teal-soft: #e6f6f3;
        --safe-maroon: #7d1935;
        --safe-maroon-soft: #fdf2f5;
        --safe-amber: #d97706;
        --safe-amber-soft: #fff7ed;
        --safe-red: #dc2626;
        --safe-red-soft: #fef2f2;
        --safe-blue: #2563eb;
        --safe-blue-soft: #eff6ff;
        padding: 6px 4px 28px;
        color: var(--safe-ink);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
    }

    .safe-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 20px 24px;
        margin-bottom: 20px;
        background: linear-gradient(135deg, #ffffff 0%, #f4fbf9 70%, #fdf6f8 100%);
        border: 1px solid var(--safe-border);
        border-radius: 18px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }

    .safe-topbar-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .safe-topbar-icon {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: linear-gradient(135deg, var(--safe-teal) 0%, #14b8a6 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        box-shadow: 0 8px 18px rgba(15, 118, 110, 0.22);
        flex-shrink: 0;
    }

    .safe-topbar h1 {
        margin: 0;
        font-size: 21px;
        font-weight: 700;
        color: var(--safe-ink);
        line-height: 1.25;
    }

    .safe-topbar p {
        margin: 3px 0 0;
        font-size: 13px;
        color: var(--safe-muted);
    }

    .safe-nav-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .safe-pill-nav {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid var(--safe-border);
        background: #ffffff;
        color: var(--safe-ink);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }

    .safe-pill-nav:hover {
        border-color: var(--safe-teal);
        color: var(--safe-teal);
        background: var(--safe-teal-soft);
    }

    .safe-pill-nav.active {
        background: var(--safe-teal);
        border-color: var(--safe-teal);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(15, 118, 110, 0.2);
    }

    .safe-card {
        background: var(--safe-surface);
        border: 1px solid var(--safe-border);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.035);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .safe-card-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 16px 22px;
        border-bottom: 1px solid #eef2f6;
        background: #ffffff;
    }

    .safe-card-header h2 {
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        color: var(--safe-ink);
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .safe-card-header h2 i {
        color: var(--safe-teal);
    }

    .safe-card-body {
        padding: 20px 22px;
    }

    .safe-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    @media (max-width: 1280px) {
        .safe-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }

    @media (max-width: 767px) {
        .safe-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    .safe-kpi {
        background: #ffffff;
        border: 1px solid var(--safe-border);
        border-radius: 16px;
        padding: 16px 18px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .safe-kpi:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
    }

    .safe-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }

    .safe-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }

    .safe-kpi-val {
        font-size: 28px;
        font-weight: 800;
        line-height: 1.1;
        color: var(--safe-ink);
    }

    .safe-kpi-label {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--safe-muted);
        margin-top: 4px;
    }

    .tone-teal { background: var(--safe-teal-soft); color: var(--safe-teal); }
    .tone-amber { background: var(--safe-amber-soft); color: var(--safe-amber); }
    .tone-red { background: var(--safe-red-soft); color: var(--safe-red); }
    .tone-blue { background: var(--safe-blue-soft); color: var(--safe-blue); }
    .tone-maroon { background: var(--safe-maroon-soft); color: var(--safe-maroon); }
    .tone-green { background: #ecfdf5; color: #059669; }

    .safe-form-box {
        padding: 18px;
        border-radius: 14px;
        background: #f8fafb;
        border: 1px solid #e6edf2;
        margin-bottom: 18px;
    }

    .safe-form-box label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 5px;
    }

    .safe-wrap .form-control {
        height: 40px;
        border-radius: 10px;
        border: 1px solid #d5dfe7;
        box-shadow: none;
        font-size: 13.5px;
        color: var(--safe-ink);
        background-color: #ffffff;
    }

    .safe-wrap textarea.form-control {
        height: auto;
    }

    .safe-wrap .form-control:focus {
        border-color: var(--safe-teal);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
    }

    .safe-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid transparent;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }

    .safe-btn-sm {
        padding: 5px 10px;
        font-size: 12px;
        border-radius: 8px;
    }

    .safe-btn-primary { background: var(--safe-teal); color: #ffffff !important; }
    .safe-btn-primary:hover { background: #0c625b; }
    .safe-btn-maroon { background: var(--safe-maroon); color: #ffffff !important; }
    .safe-btn-maroon:hover { background: #64132a; }
    .safe-btn-soft { background: #f1f5f9; color: var(--safe-ink) !important; border-color: #e2e8f0; }
    .safe-btn-soft:hover { background: #e2e8f0; }
    .safe-btn-info { background: var(--safe-blue-soft); color: var(--safe-blue) !important; border-color: #bfdbfe; }
    .safe-btn-info:hover { background: #dbeafe; }
    .safe-btn-warn { background: var(--safe-amber-soft); color: var(--safe-amber) !important; border-color: #fed7aa; }
    .safe-btn-warn:hover { background: #ffedd5; }
    .safe-btn-danger { background: var(--safe-red-soft); color: var(--safe-red) !important; border-color: #fecaca; }
    .safe-btn-danger:hover { background: #fee2e2; }

    .safe-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .safe-table thead th {
        padding: 11px 14px;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--safe-muted);
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .safe-table thead th:first-child { border-top-left-radius: 10px; }
    .safe-table thead th:last-child { border-top-right-radius: 10px; }

    .safe-table tbody td {
        padding: 13px 14px;
        font-size: 13.5px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .safe-table tbody tr:hover td {
        background: #fafcfd;
    }

    .safe-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
    }

    .safe-badge-success { background: #dcfce7; color: #166534; }
    .safe-badge-muted { background: #f1f5f9; color: #475569; }
    .safe-badge-info { background: #dbeafe; color: #1d4ed8; }
    .safe-badge-warn { background: #fef3c7; color: #b45309; }
    .safe-badge-danger { background: #fee2e2; color: #b91c1c; }
    .safe-badge-teal { background: var(--safe-teal-soft); color: var(--safe-teal); }

    .safe-empty {
        padding: 34px 16px;
        text-align: center;
        color: var(--safe-muted);
    }

    .safe-empty-icon {
        width: 48px;
        height: 48px;
        margin: 0 auto 10px;
        border-radius: 14px;
        background: #f1f5f9;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .safe-alert {
        padding: 13px 16px;
        border-radius: 12px;
        margin-bottom: 16px;
        font-size: 13.5px;
        font-weight: 600;
    }

    .safe-alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
    .safe-alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }

    .safe-stat-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 13.5px;
    }

    .safe-stat-row:last-child { border-bottom: 0; }

    .safe-wrap .select2-container--default .select2-selection--single {
        height: 40px;
        border-radius: 10px;
        border: 1px solid #d5dfe7;
        background-color: #ffffff;
    }

    .safe-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px;
        padding-left: 12px;
        padding-right: 28px;
        color: var(--safe-ink);
        font-size: 13.5px;
    }

    .safe-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px;
        right: 6px;
    }

    .safe-wrap .select2-container--default.select2-container--focus .select2-selection--single,
    .safe-wrap .select2-container--default.select2-container--open .select2-selection--single {
        border-color: var(--safe-teal);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
    }
</style>

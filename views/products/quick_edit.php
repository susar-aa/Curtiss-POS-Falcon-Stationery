<?php
/**
 * Falcon POS - Quick Product & Stock Editor View
 * Viewport-locked ERP layout with global Picked / Not Picked tabs,
 * Save & Mark as Picked, Untick All reset, and 3-Up Thermal Label Printing.
 */
?>
<script src="assets/js/code128.js"></script>

<style>
@font-face {
    font-family: 'SF Pro Display';
    src: url('assets/fonts/sf_pro_display_regular.ttf') format('truetype');
    font-weight: 400;
    font-style: normal;
}
@font-face {
    font-family: 'SF Pro Display';
    src: url('assets/fonts/sf_pro_display_medium.ttf') format('truetype');
    font-weight: 500;
    font-style: normal;
}
@font-face {
    font-family: 'SF Pro Display';
    src: url('assets/fonts/sf_pro_display_semibold.ttf') format('truetype');
    font-weight: 600;
    font-style: normal;
}
@font-face {
    font-family: 'SF Pro Display';
    src: url('assets/fonts/sf_pro_display_bold.ttf') format('truetype');
    font-weight: 700;
    font-style: normal;
}

/* CSS Variables for 3-Up Label Calibration (30mm x 15mm on 99mm / 3.9in Roll) */
:root {
    --lbl-width: 30mm;
    --lbl-height: 15mm;
    --lbl-row-width: 99mm;
    --lbl-gap-x: 3mm;
    --lbl-gap-y: 0mm;
}

/* Viewport-Locked ERP Layout */
html, body, .app-container, .app-main {
    height: 100vh !important;
    max-height: 100vh !important;
    overflow: hidden !important;
    font-family: 'SF Pro Display', -apple-system, BlinkMacSystemFont, sans-serif;
}

.app-content {
    display: flex !important;
    flex-direction: column !important;
    height: 100% !important;
    min-height: 0 !important;
    overflow: hidden !important;
    padding: 68px 18px 84px 18px !important;
    box-sizing: border-box !important;
}

.qe-viewport {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
    width: 100%;
    gap: 10px;
}

/* Top Floating Right Action Pills (aligned with #curtiss-floating-header) */
.qe-header-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 36px;
    padding: 0 14px;
    border-radius: 999px;
    border: 1px solid rgba(226, 232, 240, 0.9);
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(12px);
    color: #0f172a;
    font-family: inherit;
    font-size: 0.8rem;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.08);
    transition: all 0.15s ease;
    white-space: nowrap;
}

.qe-header-pill:hover {
    background: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
}

.qe-header-pill-primary {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}

.qe-header-pill-primary:hover {
    background: #1e293b;
    color: #ffffff;
}

.qe-header-pill-danger {
    background: #fef2f2;
    border-color: #fecaca;
    color: #b91c1c;
}

.qe-header-pill-danger:hover {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
}

/* Toolbar: Tabs (Left) + Inline Search & Page Size (Right) */
.qe-toolbar {
    flex-shrink: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 8px 12px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
}

.qe-tabs {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #f1f5f9;
    padding: 4px;
    border-radius: 10px;
}

.qe-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    height: 32px;
    padding: 0 13px;
    border-radius: 7px;
    border: none;
    background: transparent;
    color: #475569;
    font-family: inherit;
    font-size: 0.83rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}

.qe-tab-btn:hover {
    color: #0f172a;
}

.qe-tab-btn.active {
    background: #0f172a;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.18);
}

.qe-tab-btn.active.tab-picked {
    background: #059669;
    box-shadow: 0 2px 6px rgba(5, 150, 105, 0.25);
}

.qe-tab-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 20px;
    padding: 0 6px;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 700;
    background: rgba(15, 23, 42, 0.08);
    color: inherit;
}

.qe-tab-btn.active .qe-tab-badge {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}

.qe-top-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    justify-content: flex-end;
    min-width: 280px;
}

.qe-search-wrap {
    position: relative;
    flex: 1;
    max-width: 440px;
    min-width: 220px;
}

.qe-search-icon {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}

.qe-search-input {
    width: 100%;
    height: 36px;
    padding: 0 32px 0 34px;
    border: 1.5px solid #cbd5e1;
    border-radius: 9px;
    background: #f8fafc;
    color: #0f172a;
    font-family: inherit;
    font-size: 0.84rem;
    font-weight: 500;
    box-sizing: border-box;
    transition: all 0.15s ease;
}

.qe-search-input:focus {
    background: #ffffff;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    outline: none;
}

.qe-search-clear {
    display: none;
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    background: #e2e8f0;
    color: #475569;
    border: none;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    font-size: 0.85rem;
    line-height: 1;
    cursor: pointer;
}

.qe-search-clear:hover {
    background: #cbd5e1;
    color: #0f172a;
}

.qe-tool-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-family: inherit;
    font-size: 0.81rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.qe-limit-select {
    height: 36px;
    padding: 0 10px;
    border-radius: 8px;
    border: 1.5px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-family: inherit;
    font-size: 0.81rem;
    font-weight: 600;
    cursor: pointer;
}

/* Table Card & Internal Scroll Container */
.qe-table-card {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

.erp-table-scroll {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    overflow-x: auto;
}

.qe-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
    text-align: left;
}

.qe-table thead th {
    background: #f8fafc;
    color: #475569;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.72rem 0.65rem;
    border-bottom: 1.5px solid #e2e8f0;
    white-space: nowrap;
    position: sticky;
    top: 0;
    z-index: 10;
}

.qe-table tbody tr {
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
    transition: background 0.15s ease, opacity 0.25s ease, transform 0.25s ease;
}

/* Mandatory Zebra Striping */
.qe-table tbody tr:nth-child(even) {
    background: #f8fafc;
}

.qe-table tbody tr:hover {
    background: #f1f5f9;
}

.qe-table tbody tr.row-dirty {
    background: #fffbeb !important;
}

.qe-table tbody tr.row-saved {
    background: #dcfce7 !important;
}

.qe-table tbody tr.row-leaving {
    opacity: 0;
    transform: translateX(22px);
}

.qe-table td {
    padding: 0.5rem 0.65rem;
    vertical-align: middle;
}

/* Inline Inputs */
.qe-input {
    width: 100%;
    height: 34px;
    padding: 0 9px;
    border: 1.5px solid #cbd5e1;
    border-radius: 7px;
    font-size: 0.85rem;
    font-family: inherit;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
    transition: all 0.15s ease;
}

.qe-input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 2.5px rgba(37, 99, 235, 0.15);
    outline: none;
}

.qe-input-num {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

.qe-input-stock {
    font-weight: 700;
    color: #0f172a;
}

/* Interactive Status Toggle (.erp-switch) */
.erp-switch {
    position: relative;
    display: inline-block;
    width: 40px;
    height: 22px;
    vertical-align: middle;
}

.erp-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.erp-switch-slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background-color: #cbd5e1;
    border-radius: 999px;
    transition: 0.2s ease;
}

.erp-switch-slider::before {
    position: absolute;
    content: "";
    height: 16px;
    width: 16px;
    left: 3px;
    bottom: 3px;
    background-color: #ffffff;
    border-radius: 50%;
    transition: 0.2s ease;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
}

.erp-switch input:checked + .erp-switch-slider {
    background-color: #059669;
}

.erp-switch input:checked + .erp-switch-slider::before {
    transform: translateX(18px);
}

.erp-switch input:disabled + .erp-switch-slider {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Action Buttons */
.qe-btn-update {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    height: 34px;
    padding: 0 12px;
    border-radius: 7px;
    background: #0f172a;
    color: #ffffff;
    font-family: inherit;
    font-size: 0.79rem;
    font-weight: 700;
    border: none;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.qe-btn-update:hover {
    background: #1e293b;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.2);
}

.qe-btn-update.btn-saved {
    background: #059669 !important;
}

.qe-btn-update.btn-error {
    background: #dc2626 !important;
}

.qe-btn-print {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    height: 34px;
    padding: 0 10px;
    border-radius: 7px;
    background: #0284c7;
    color: #ffffff;
    font-family: inherit;
    font-size: 0.79rem;
    font-weight: 700;
    border: none;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.qe-btn-print:hover {
    background: #0369a1;
}

.qe-btn-price {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    height: 34px;
    padding: 0 9px;
    border-radius: 7px;
    background: #059669;
    color: #ffffff;
    font-family: inherit;
    font-size: 0.78rem;
    font-weight: 700;
    border: none;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.qe-btn-price:hover {
    background: #047857;
}

.field-label-qty {
    width: 44px !important;
    height: 34px !important;
    padding: 0 3px !important;
    text-align: center !important;
    font-weight: 700 !important;
}

.qe-btn-delete {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 34px;
    border-radius: 7px;
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
    cursor: pointer;
    transition: all 0.15s ease;
    padding: 0;
    flex-shrink: 0;
}

.qe-btn-delete:hover {
    background: #dc2626;
    color: #ffffff;
    border-color: #dc2626;
}

/* Pinned Pagination Footer */
.qe-pagination-footer {
    flex-shrink: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 14px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    font-size: 0.81rem;
    color: #475569;
}

.qe-page-controls {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.qe-page-btn {
    height: 28px;
    padding: 0 10px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-family: inherit;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
}

.qe-page-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.qe-page-btn:not(:disabled):hover {
    background: #f1f5f9;
    border-color: #94a3b8;
}

/* Modal Overlay & Styling */
.qe-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(4px);
    z-index: 10000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
}

.qe-modal-overlay.active {
    display: flex;
}

.qe-modal-box {
    background: #ffffff;
    border-radius: 16px;
    width: 720px;
    max-width: 96vw;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    box-shadow: 0 20px 48px -10px rgba(15, 23, 42, 0.35);
    overflow: hidden;
    animation: modalPop 0.2s ease-out;
}

@keyframes modalPop {
    from { transform: scale(0.96); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.qe-modal-header {
    padding: 1.05rem 1.35rem;
    border-bottom: 1.5px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #ffffff;
}

.qe-modal-body {
    padding: 1.2rem 1.35rem;
    overflow-y: auto;
    flex: 1;
    background: #f8fafc;
}

.qe-modal-footer {
    padding: 0.85rem 1.35rem;
    border-top: 1.5px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #ffffff;
}

/* 3-UP THERMAL LABEL PRINTING ENGINE */
#printLabelContainer {
    display: none;
}

@media print {
    body * {
        visibility: hidden !important;
    }
    .no-print, header, nav, #curtiss-nav, #curtiss-floating-header-right, .qe-viewport, .qe-modal-overlay, .qe-toast {
        display: none !important;
    }
    @page {
        size: 99mm 15mm;
        margin: 0mm !important;
    }
    html, body {
        width: 99mm !important;
        height: auto !important;
        min-height: 15mm !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        overflow: hidden !important;
    }
    #printLabelContainer {
        visibility: visible !important;
        display: block !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 99mm !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    #printLabelContainer * {
        visibility: visible !important;
    }
}

/* Toast Alert */
.qe-toast {
    position: fixed;
    bottom: 88px;
    right: 24px;
    background: #0f172a;
    color: #ffffff;
    padding: 11px 18px;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.22);
    z-index: 10050;
    display: none;
    align-items: center;
    gap: 10px;
    animation: slideUp 0.22s ease;
}

@keyframes slideUp {
    from { transform: translateY(16px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
</style>

<!-- Top-Right Floating Header Actions (aligned with #curtiss-floating-header) -->
<div id="curtiss-floating-header-right" class="no-print" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
    <button type="button" class="qe-header-pill qe-header-pill-primary" onclick="openAddProductModal()">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        + New Product
    </button>

    <button type="button" id="btnResetAllPicked" class="qe-header-pill qe-header-pill-danger" onclick="resetAllPicked()" title="Untick all Picked products to start a fresh picking session">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
        Untick All
    </button>

    <button type="button" onclick="openLabelConfigModal()" class="qe-header-pill" title="Configure Label Calibration (3-up roll sizing)">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        Label Setup
    </button>

    <a href="products.php" class="qe-header-pill">
        Product Master
    </a>

    <a href="product_import.php" class="qe-header-pill">
        Import CSV
    </a>

    <button type="button" onclick="openExportModal()" class="qe-header-pill" title="Export products list with custom filters, columns & format">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export
    </button>
</div>

<div class="qe-viewport">
    <!-- Toolbar: Picked / Not Picked Tabs (Left) + Real-Time Search & Page Limit (Right) -->
    <div class="qe-toolbar no-print">
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <div class="qe-tabs" role="tablist" aria-label="Product Pick Status">
                <button type="button" id="tabNotPicked" class="qe-tab-btn <?= $initialTab === 'not_picked' ? 'active' : '' ?>" onclick="switchPickTab('not_picked')">
                    <span>Not Picked</span>
                    <span class="qe-tab-badge" id="badgeNotPicked"><?= (int)$notPickedCount ?></span>
                </button>
                <button type="button" id="tabPicked" class="qe-tab-btn tab-picked <?= $initialTab === 'picked' ? 'active' : '' ?>" onclick="switchPickTab('picked')">
                    <span>Picked</span>
                    <span class="qe-tab-badge" id="badgePicked"><?= (int)$pickedCount ?></span>
                </button>
            </div>

            <button type="button" id="qeSaveAllBtn" class="qe-tool-btn" onclick="saveAllModified()" style="display: none; background: #f59e0b; border-color: #f59e0b; color: #ffffff; font-weight: 700;">
                Save &amp; Mark All (<span id="dirtyCount">0</span>)
            </button>
        </div>

        <!-- Top-Right Search & Page Size -->
        <div class="qe-top-right">
            <div class="qe-search-wrap">
                <svg class="qe-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="qeSearchInput" class="qe-search-input" placeholder="Scan barcode or search Product Name, Barcode, SKU..." autofocus>
                <button type="button" id="qeClearBtn" class="qe-search-clear" onclick="clearSearch()" title="Clear search">&times;</button>
            </div>

            <select id="qeLimitSelect" class="qe-limit-select" onchange="changePageLimit()" title="Rows per page">
                <option value="50" <?= $limit === 50 ? 'selected' : '' ?>>50 / page</option>
                <option value="100" <?= $limit === 100 ? 'selected' : '' ?>>100 / page</option>
                <option value="200" <?= $limit === 200 ? 'selected' : '' ?>>200 / page</option>
            </select>
        </div>
    </div>

    <!-- Scrollable Data Table Card -->
    <div class="qe-table-card">
        <div class="erp-table-scroll">
            <table class="qe-table" id="qeProductTable">
                <thead>
                    <tr>
                        <th style="width: 60px;"># ID</th>
                        <th style="min-width: 175px;">Product Name *</th>
                        <th style="width: 110px;">SKU</th>
                        <th style="min-width: 165px; width: 165px;">Barcode *</th>
                        <th style="width: 98px; text-align: right;">Cost (LKR)</th>
                        <th style="width: 108px; text-align: right;">Selling Price (LKR)</th>
                        <th style="width: 84px; text-align: right;">Stock (Live)</th>
                        <th style="width: 62px; text-align: center;">Picked</th>
                        <th style="width: 325px; text-align: center;">Actions &amp; Print</th>
                    </tr>
                </thead>
                <tbody id="qeTableBody">
                    <?php if (empty($products)): ?>
                        <tr id="noRowsNotice">
                            <td colspan="9" style="padding: 3rem; text-align: center; color: #64748b;">
                                <div style="font-size: 1.05rem; font-weight: 700; color: #1e293b; margin-bottom: 0.25rem;">
                                    <?= $initialTab === 'picked' ? 'No picked products yet' : 'All products have been picked!' ?>
                                </div>
                                <div style="font-size: 0.84rem;">
                                    <?= $initialTab === 'picked'
                                        ? 'Edit or scan a product in Not Picked and click Save & Mark as Picked.'
                                        : 'Switch to the Picked tab to review items, or click Untick All to start a fresh session.' ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <?php $pid = (int)$p['id']; $isPicked = ((int)($p['is_picked'] ?? 0) === 1); ?>
                            <tr id="row_<?= $pid ?>" data-id="<?= $pid ?>" data-sku="<?= View::escape($p['sku'] ?? '') ?>">
                                <td>
                                    <span style="font-weight: 700; color: #475569;">#<?= $pid ?></span>
                                </td>
                                <td>
                                    <input type="text" class="qe-input field-name" value="<?= View::escape($p['name']) ?>"
                                           data-original="<?= View::escape($p['name']) ?>" oninput="markDirty(<?= $pid ?>)" onkeydown="checkEnter(event, <?= $pid ?>)">
                                </td>
                                <td>
                                    <input type="text" class="qe-input field-sku" style="font-family: monospace;" value="<?= View::escape($p['sku'] ?? '') ?>"
                                           data-original="<?= View::escape($p['sku'] ?? '') ?>" placeholder="SKU" oninput="markDirty(<?= $pid ?>)" onkeydown="checkEnter(event, <?= $pid ?>)">
                                </td>
                                <td>
                                    <input type="text" class="qe-input field-barcode" style="font-family: monospace;" value="<?= View::escape($p['barcode']) ?>"
                                           data-original="<?= View::escape($p['barcode']) ?>" oninput="markDirty(<?= $pid ?>)" onkeydown="checkEnter(event, <?= $pid ?>)">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" class="qe-input qe-input-num field-cost" value="<?= number_format((float)$p['cost'], 2, '.', '') ?>"
                                           data-original="<?= number_format((float)$p['cost'], 2, '.', '') ?>" oninput="markDirty(<?= $pid ?>)" onkeydown="checkEnter(event, <?= $pid ?>)">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" class="qe-input qe-input-num field-price" value="<?= number_format((float)$p['selling_price'], 2, '.', '') ?>"
                                           data-original="<?= number_format((float)$p['selling_price'], 2, '.', '') ?>" oninput="markDirty(<?= $pid ?>)" onkeydown="checkEnter(event, <?= $pid ?>)">
                                </td>
                                <td>
                                    <input type="number" step="1" class="qe-input qe-input-num qe-input-stock field-stock" value="<?= (float)$p['stock'] ?>"
                                           data-original="<?= (float)$p['stock'] ?>" oninput="markDirty(<?= $pid ?>)" onkeydown="checkEnter(event, <?= $pid ?>)">
                                </td>
                                <td style="text-align: center;">
                                    <label class="erp-switch" title="<?= $isPicked ? 'Picked (toggle off to move back to Not Picked)' : 'Not Picked (toggle on to mark Picked)' ?>">
                                        <input type="checkbox" class="field-picked-switch" <?= $isPicked ? 'checked' : '' ?> onchange="togglePickStatus(<?= $pid ?>, this)">
                                        <span class="erp-switch-slider"></span>
                                    </label>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; align-items: center; justify-content: center; gap: 5px;">
                                        <button type="button" class="qe-btn-update" id="btn_<?= $pid ?>" onclick="saveProduct(<?= $pid ?>)">
                                            Save &amp; Mark as Picked
                                        </button>
                                        <div style="display: flex; align-items: center; gap: 3px; border-left: 1px solid #e2e8f0; padding-left: 5px;">
                                            <input type="number" step="1" min="1" max="999" class="qe-input field-label-qty" value="3"
                                                   title="Label Quantity to print (3 per row)" onkeydown="if(event.key==='Enter') printRowLabel(<?= $pid ?>)">
                                            <button type="button" class="qe-btn-print" onclick="printRowLabel(<?= $pid ?>)" title="Print Full Barcode Label (3 stickers in row)">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                                Print
                                            </button>
                                            <button type="button" class="qe-btn-price" onclick="printRowPriceOnly(<?= $pid ?>)" title="Print Price Only Labels">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                                                Price
                                            </button>
                                        </div>
                                        <button type="button" class="qe-btn-delete" onclick="deleteProductFromRow(this, <?= $pid ?>)" title="Delete Product (Move to Trash Bin)">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pinned Pagination Footer -->
        <div class="qe-pagination-footer no-print">
            <div id="qePaginationInfo">
                Showing <strong id="qeRowCount"><?= count($products) ?></strong> of <strong id="qeFilteredTotal"><?= (int)$filteredTotal ?></strong>
                (<span id="qeTabLabel"><?= $initialTab === 'picked' ? 'Picked' : 'Not Picked' ?></span>)
            </div>
            <div class="qe-page-controls">
                <button type="button" id="btnPrevPage" class="qe-page-btn" onclick="goToPage(currentPage - 1)" <?= $page <= 1 ? 'disabled' : '' ?>>Prev</button>
                <span id="qePageIndicator" style="font-weight: 600;">Page <?= (int)$page ?> of <?= (int)$totalPages ?></span>
                <button type="button" id="btnNextPage" class="qe-page-btn" onclick="goToPage(currentPage + 1)" <?= $page >= $totalPages ? 'disabled' : '' ?>>Next</button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Alert Box -->
<div id="qeToast" class="qe-toast">
    <span id="qeToastIcon">✓</span>
    <span id="qeToastMsg">Saved!</span>
</div>

<script>
const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
let activeTab = <?= json_encode($initialTab) ?>;
let currentPage = <?= (int)$page ?>;
let totalPages = <?= (int)$totalPages ?>;
let currentLimit = <?= (int)$limit ?>;
let searchTimeout = null;
const modifiedRows = new Set();

function updateTabCounters(notPickedCount, pickedCount) {
    if (typeof notPickedCount === 'number') {
        document.getElementById('badgeNotPicked').textContent = notPickedCount;
    }
    if (typeof pickedCount === 'number') {
        document.getElementById('badgePicked').textContent = pickedCount;
    }
}

function updatePaginationUi(data) {
    currentPage = data.page || 1;
    totalPages = data.total_pages || 1;
    document.getElementById('qeRowCount').textContent = data.count || 0;
    document.getElementById('qeFilteredTotal').textContent = data.filtered_total || 0;
    document.getElementById('qeTabLabel').textContent = activeTab === 'picked' ? 'Picked' : 'Not Picked';
    document.getElementById('qePageIndicator').textContent = `Page ${currentPage} of ${totalPages}`;
    document.getElementById('btnPrevPage').disabled = currentPage <= 1;
    document.getElementById('btnNextPage').disabled = currentPage >= totalPages;
}

function switchPickTab(tab) {
    if (activeTab === tab) return;
    activeTab = tab;
    currentPage = 1;
    modifiedRows.clear();
    updateSaveAllBadge();

    document.getElementById('tabNotPicked').classList.toggle('active', tab === 'not_picked');
    document.getElementById('tabPicked').classList.toggle('active', tab === 'picked');

    fetchProductList(document.getElementById('qeSearchInput').value.trim(), 1);
}

function goToPage(page) {
    if (page < 1 || page > totalPages) return;
    fetchProductList(document.getElementById('qeSearchInput').value.trim(), page);
}

function changePageLimit() {
    currentLimit = parseInt(document.getElementById('qeLimitSelect').value, 10) || 100;
    currentPage = 1;
    fetchProductList(document.getElementById('qeSearchInput').value.trim(), 1);
}

function markDirty(id) {
    const row = document.getElementById('row_' + id);
    if (!row) return;

    const name = row.querySelector('.field-name');
    const sku = row.querySelector('.field-sku');
    const barcode = row.querySelector('.field-barcode');
    const cost = row.querySelector('.field-cost');
    const price = row.querySelector('.field-price');
    const stock = row.querySelector('.field-stock');

    const isChanged = (
        name.value !== name.dataset.original ||
        (sku && sku.value !== sku.dataset.original) ||
        barcode.value !== barcode.dataset.original ||
        parseFloat(cost.value || 0) !== parseFloat(cost.dataset.original || 0) ||
        parseFloat(price.value || 0) !== parseFloat(price.dataset.original || 0) ||
        parseFloat(stock.value || 0) !== parseFloat(stock.dataset.original || 0)
    );

    if (isChanged) {
        row.classList.add('row-dirty');
        modifiedRows.add(id);
    } else {
        row.classList.remove('row-dirty');
        modifiedRows.delete(id);
    }

    updateSaveAllBadge();
}

function updateSaveAllBadge() {
    const saveAllBtn = document.getElementById('qeSaveAllBtn');
    const countSpan = document.getElementById('dirtyCount');
    if (modifiedRows.size > 0) {
        saveAllBtn.style.display = 'inline-flex';
        countSpan.textContent = modifiedRows.size;
    } else {
        saveAllBtn.style.display = 'none';
    }
}

function checkEnter(event, id) {
    if (event.key === 'Enter') {
        event.preventDefault();
        saveProduct(id);
    }
}

function removeRowSmoothly(row) {
    if (!row) return;
    row.classList.add('row-leaving');
    setTimeout(() => {
        row.remove();
        const tbody = document.getElementById('qeTableBody');
        const remaining = tbody.querySelectorAll('tr[data-id]').length;
        document.getElementById('qeRowCount').textContent = remaining;
        if (remaining === 0) {
            fetchProductList(document.getElementById('qeSearchInput').value.trim(), currentPage);
        }
    }, 240);
}

function saveProduct(id) {
    const row = document.getElementById('row_' + id);
    if (!row) return Promise.resolve(false);

    const btn = document.getElementById('btn_' + id);
    const nameInput = row.querySelector('.field-name');
    const skuInput = row.querySelector('.field-sku');
    const barcodeInput = row.querySelector('.field-barcode');
    const costInput = row.querySelector('.field-cost');
    const priceInput = row.querySelector('.field-price');
    const stockInput = row.querySelector('.field-stock');

    const name = nameInput.value.trim();
    const sku = skuInput ? skuInput.value.trim() : '';
    const barcode = barcodeInput.value.trim();
    const cost = parseFloat(costInput.value) || 0;
    const price = parseFloat(priceInput.value) || 0;
    const stock = parseFloat(stockInput.value) || 0;

    if (!name) {
        showToast('Product name cannot be empty', true);
        nameInput.focus();
        return Promise.resolve(false);
    }
    if (!barcode) {
        showToast('Barcode cannot be empty', true);
        barcodeInput.focus();
        return Promise.resolve(false);
    }

    btn.disabled = true;
    btn.textContent = 'Saving...';

    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'update_product');
    formData.append('id', id);
    formData.append('name', name);
    formData.append('sku', sku);
    formData.append('barcode', barcode);
    formData.append('cost', cost);
    formData.append('selling_price', price);
    formData.append('stock', stock);

    return fetch('quick_products.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        if (res.success) {
            btn.classList.add('btn-saved');
            btn.textContent = '✓ Picked!';

            nameInput.dataset.original = name;
            if (skuInput) skuInput.dataset.original = sku;
            barcodeInput.dataset.original = barcode;
            costInput.dataset.original = cost.toFixed(2);
            priceInput.dataset.original = price.toFixed(2);
            stockInput.dataset.original = stock;
            row.dataset.sku = sku;

            const pickSwitch = row.querySelector('.field-picked-switch');
            if (pickSwitch) pickSwitch.checked = true;

            row.classList.remove('row-dirty');
            row.classList.add('row-saved');
            modifiedRows.delete(id);
            updateSaveAllBadge();

            updateTabCounters(res.not_picked_count, res.picked_count);
            showToast(res.message || 'Product saved & marked as Picked!');

            if (activeTab === 'not_picked') {
                setTimeout(() => removeRowSmoothly(row), 350);
            } else {
                setTimeout(() => {
                    btn.classList.remove('btn-saved');
                    btn.textContent = 'Save & Mark as Picked';
                    row.classList.remove('row-saved');
                }, 1500);
            }
            return true;
        } else {
            btn.classList.add('btn-error');
            btn.textContent = '✕ Error';
            showToast(res.message || 'Failed to save product', true);
            setTimeout(() => {
                btn.classList.remove('btn-error');
                btn.textContent = 'Save & Mark as Picked';
            }, 2200);
            return false;
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Save & Mark as Picked';
        showToast('Network error while saving product.', true);
        console.error(err);
        return false;
    });
}

async function saveAllModified() {
    if (modifiedRows.size === 0) return;
    const ids = Array.from(modifiedRows);
    for (const id of ids) {
        await saveProduct(id);
    }
}

function togglePickStatus(id, checkboxEl) {
    const newState = checkboxEl.checked ? 1 : 0;
    const previousState = !checkboxEl.checked;
    const row = document.getElementById('row_' + id);
    checkboxEl.disabled = true;

    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'toggle_pick');
    formData.append('id', id);
    formData.append('is_picked', newState);

    fetch('quick_products.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        checkboxEl.disabled = false;
        if (!res.success) {
            checkboxEl.checked = previousState;
            showToast(res.message || 'Failed to update pick status', true);
            return;
        }

        updateTabCounters(res.not_picked_count, res.picked_count);
        showToast(res.message || 'Pick status updated');

        if ((activeTab === 'not_picked' && newState === 1) || (activeTab === 'picked' && newState === 0)) {
            modifiedRows.delete(id);
            updateSaveAllBadge();
            removeRowSmoothly(row);
        }
    })
    .catch(err => {
        checkboxEl.disabled = false;
        checkboxEl.checked = previousState;
        showToast('Network error while updating pick status.', true);
        console.error(err);
    });
}

function resetAllPicked() {
    const pickedCount = parseInt(document.getElementById('badgePicked').textContent || '0', 10);
    if (pickedCount === 0) {
        showToast('All products are already in Not Picked.', false);
        return;
    }

    document.getElementById('untickModalCount').textContent = pickedCount;
    const input = document.getElementById('untickConfirmInput');
    const confirmBtn = document.getElementById('btnConfirmUntickAll');
    const errorEl = document.getElementById('untickConfirmError');

    input.value = '';
    errorEl.style.display = 'none';
    confirmBtn.disabled = true;
    confirmBtn.style.opacity = '0.5';
    confirmBtn.style.cursor = 'not-allowed';
    confirmBtn.textContent = 'Confirm Untick All';

    document.getElementById('modalConfirmUntickAll').classList.add('active');
    setTimeout(() => input.focus(), 100);
}

function validateUntickConfirmInput() {
    const input = document.getElementById('untickConfirmInput');
    const confirmBtn = document.getElementById('btnConfirmUntickAll');
    const errorEl = document.getElementById('untickConfirmError');
    const isValid = input.value.trim().toUpperCase() === 'RESET';

    confirmBtn.disabled = !isValid;
    confirmBtn.style.opacity = isValid ? '1' : '0.5';
    confirmBtn.style.cursor = isValid ? 'pointer' : 'not-allowed';
    if (isValid) {
        errorEl.style.display = 'none';
    }
}

function confirmResetAllPicked() {
    const input = document.getElementById('untickConfirmInput');
    const errorEl = document.getElementById('untickConfirmError');
    if (input.value.trim().toUpperCase() !== 'RESET') {
        errorEl.style.display = 'block';
        input.focus();
        return;
    }

    const confirmBtn = document.getElementById('btnConfirmUntickAll');
    const headerBtn = document.getElementById('btnResetAllPicked');
    confirmBtn.disabled = true;
    confirmBtn.textContent = 'Resetting...';
    headerBtn.disabled = true;

    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'reset_all_picked');

    fetch('quick_products.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        confirmBtn.disabled = false;
        confirmBtn.textContent = 'Confirm Untick All';
        headerBtn.disabled = false;

        if (res.success) {
            closeQeModal('modalConfirmUntickAll');
            updateTabCounters(res.not_picked_count, res.picked_count);
            showToast(res.message || 'All products reset to Not Picked!');
            fetchProductList(document.getElementById('qeSearchInput').value.trim(), 1);
        } else {
            showToast(res.message || 'Failed to reset picked status', true);
        }
    })
    .catch(err => {
        confirmBtn.disabled = false;
        confirmBtn.textContent = 'Confirm Untick All';
        headerBtn.disabled = false;
        showToast('Network error while resetting picked status.', true);
        console.error(err);
    });
}

// ─── Real-Time Search & Tab Fetch Engine ─────────────────────────────────────
const searchInput = document.getElementById('qeSearchInput');
const clearBtn = document.getElementById('qeClearBtn');

searchInput.addEventListener('input', function() {
    const q = this.value.trim();
    clearBtn.style.display = q.length > 0 ? 'inline-block' : 'none';

    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        currentPage = 1;
        fetchProductList(q, 1);
    }, 180);
});

searchInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        if (searchTimeout) clearTimeout(searchTimeout);
        fetchProductList(this.value.trim(), 1, true);
    }
});

function clearSearch() {
    searchInput.value = '';
    clearBtn.style.display = 'none';
    currentPage = 1;
    fetchProductList('', 1);
    searchInput.focus();
}

function fetchProductList(query, page = 1, fromEnter = false) {
    const url = `quick_products.php?action=search&tab=${encodeURIComponent(activeTab)}&q=${encodeURIComponent(query)}&page=${page}&limit=${currentLimit}`;
    fetch(url)
    .then(r => r.json())
    .then(res => {
        if (!res.success) return;
        updateTabCounters(res.not_picked_count, res.picked_count);
        updatePaginationUi(res);
        renderSearchResults(res.products, query);

        if (fromEnter && res.products.length === 1) {
            const firstStock = document.querySelector('#qeTableBody tr[data-id] .field-stock');
            if (firstStock) {
                firstStock.focus();
                firstStock.select();
            }
        }
    })
    .catch(err => {
        console.error(err);
    });
}

function buildProductRowHtml(p, extraClass = '') {
    const isDirty = modifiedRows.has(parseInt(p.id, 10));
    const isPicked = parseInt(p.is_picked || 0, 10) === 1;
    const cls = [extraClass, isDirty ? 'row-dirty' : ''].filter(Boolean).join(' ');

    return `
        <tr id="row_${p.id}" data-id="${p.id}" data-sku="${escapeHtml(p.sku || '')}" class="${cls}">
            <td>
                <span style="font-weight: 700; color: #475569;">#${p.id}</span>
            </td>
            <td>
                <input type="text" class="qe-input field-name" value="${escapeHtml(p.name)}"
                       data-original="${escapeHtml(p.name)}" oninput="markDirty(${p.id})" onkeydown="checkEnter(event, ${p.id})">
            </td>
            <td>
                <input type="text" class="qe-input field-sku" style="font-family: monospace;" value="${escapeHtml(p.sku || '')}"
                       data-original="${escapeHtml(p.sku || '')}" placeholder="SKU" oninput="markDirty(${p.id})" onkeydown="checkEnter(event, ${p.id})">
            </td>
            <td>
                <input type="text" class="qe-input field-barcode" style="font-family: monospace;" value="${escapeHtml(p.barcode)}"
                       data-original="${escapeHtml(p.barcode)}" oninput="markDirty(${p.id})" onkeydown="checkEnter(event, ${p.id})">
            </td>
            <td>
                <input type="number" step="0.01" min="0" class="qe-input qe-input-num field-cost" value="${parseFloat(p.cost || 0).toFixed(2)}"
                       data-original="${parseFloat(p.cost || 0).toFixed(2)}" oninput="markDirty(${p.id})" onkeydown="checkEnter(event, ${p.id})">
            </td>
            <td>
                <input type="number" step="0.01" min="0" class="qe-input qe-input-num field-price" value="${parseFloat(p.selling_price || 0).toFixed(2)}"
                       data-original="${parseFloat(p.selling_price || 0).toFixed(2)}" oninput="markDirty(${p.id})" onkeydown="checkEnter(event, ${p.id})">
            </td>
            <td>
                <input type="number" step="1" class="qe-input qe-input-num qe-input-stock field-stock" value="${parseFloat(p.stock || 0)}"
                       data-original="${parseFloat(p.stock || 0)}" oninput="markDirty(${p.id})" onkeydown="checkEnter(event, ${p.id})">
            </td>
            <td style="text-align: center;">
                <label class="erp-switch" title="${isPicked ? 'Picked (toggle off to move back to Not Picked)' : 'Not Picked (toggle on to mark Picked)'}">
                    <input type="checkbox" class="field-picked-switch" ${isPicked ? 'checked' : ''} onchange="togglePickStatus(${p.id}, this)">
                    <span class="erp-switch-slider"></span>
                </label>
            </td>
            <td style="text-align: center;">
                <div style="display: flex; align-items: center; justify-content: center; gap: 5px;">
                    <button type="button" class="qe-btn-update" id="btn_${p.id}" onclick="saveProduct(${p.id})">
                        Save &amp; Mark as Picked
                    </button>
                    <div style="display: flex; align-items: center; gap: 3px; border-left: 1px solid #e2e8f0; padding-left: 5px;">
                        <input type="number" step="1" min="1" max="999" class="qe-input field-label-qty" value="3"
                               title="Label Quantity to print (3 per row)" onkeydown="if(event.key==='Enter') printRowLabel(${p.id})">
                        <button type="button" class="qe-btn-print" onclick="printRowLabel(${p.id})" title="Print Full Barcode Label (3 stickers in row)">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            Print
                        </button>
                        <button type="button" class="qe-btn-price" onclick="printRowPriceOnly(${p.id})" title="Print Price Only Labels">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                            Price
                        </button>
                    </div>
                    <button type="button" class="qe-btn-delete" onclick="deleteProductFromRow(this, ${p.id})" title="Delete Product (Move to Trash Bin)">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                </div>
            </td>
        </tr>
    `;
}

function renderSearchResults(products, query) {
    const tbody = document.getElementById('qeTableBody');

    if (products.length === 0) {
        const emptyTitle = query
            ? 'No matching products found'
            : (activeTab === 'picked' ? 'No picked products yet' : 'All products have been picked!');
        const emptySub = query
            ? `No products match "${escapeHtml(query)}" in ${activeTab === 'picked' ? 'Picked' : 'Not Picked'}`
            : (activeTab === 'picked'
                ? 'Edit or scan a product in Not Picked and click Save & Mark as Picked.'
                : 'Switch to the Picked tab to review items, or click Untick All to start a fresh session.');

        tbody.innerHTML = `
            <tr id="noRowsNotice">
                <td colspan="9" style="padding: 3rem; text-align: center; color: #64748b;">
                    <div style="font-size: 1.05rem; font-weight: 700; color: #1e293b;">${emptyTitle}</div>
                    <div style="font-size: 0.82rem; margin-top: 4px;">${emptySub}</div>
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = products.map(p => buildProductRowHtml(p)).join('');
}

function showToast(msg, isError = false) {
    const toast = document.getElementById('qeToast');
    const icon = document.getElementById('qeToastIcon');
    const text = document.getElementById('qeToastMsg');

    text.textContent = msg;
    if (isError) {
        toast.style.background = '#dc2626';
        icon.textContent = '✕';
    } else {
        toast.style.background = '#0f172a';
        icon.textContent = '✓';
    }

    toast.style.display = 'flex';
    setTimeout(() => {
        toast.style.display = 'none';
    }, 2800);
}

function escapeHtml(text) {
    if (!text) return '';
    return text.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// ════════════════════════════════════════════════════════════════════════════
// 3-UP BARCODE LABEL PRINTING LOGIC (FALCON STATIONERY)
// ════════════════════════════════════════════════════════════════════════════

const DEFAULT_LABEL_CONFIG = {
    company_name: 'Falcon Stationery',
    show_company: true,
    show_sku: true,
    price_prefix: 'Rs.',
    label_width_mm: 30.0,
    label_height_mm: 15.0,
    row_width_mm: 99.0,
    gap_x_mm: 3.0,
    gap_y_mm: 0.0,
    direct_print: false
};

function getLabelConfig() {
    try {
        const stored = localStorage.getItem('falcon_3up_label_cfg');
        if (stored) {
            return Object.assign({}, DEFAULT_LABEL_CONFIG, JSON.parse(stored));
        }
    } catch (e) {}
    return Object.assign({}, DEFAULT_LABEL_CONFIG);
}

function applyLabelConfigCss() {
    const cfg = getLabelConfig();
    const root = document.documentElement;
    root.style.setProperty('--lbl-width', cfg.label_width_mm + 'mm');
    root.style.setProperty('--lbl-height', cfg.label_height_mm + 'mm');
    root.style.setProperty('--lbl-row-width', cfg.row_width_mm + 'mm');
    root.style.setProperty('--lbl-gap-x', cfg.gap_x_mm + 'mm');
    root.style.setProperty('--lbl-gap-y', cfg.gap_y_mm + 'mm');
}

applyLabelConfigCss();

let currentPrintPayload = null;

function printRowLabel(id) {
    initiateLabelPrint(id, 'barcode');
}

function printRowPriceOnly(id) {
    initiateLabelPrint(id, 'price_only');
}

function initiateLabelPrint(id, mode = 'barcode') {
    const row = document.getElementById('row_' + id);
    if (!row) return;

    const name = row.querySelector('.field-name').value.trim();
    const barcode = row.querySelector('.field-barcode').value.trim();
    const skuEl = row.querySelector('.field-sku');
    const sku = (skuEl && skuEl.value.trim()) ? skuEl.value.trim() : (row.dataset.sku || barcode || String(id).padStart(5, '0'));
    const price = parseFloat(row.querySelector('.field-price').value) || 0;
    const qtyInput = row.querySelector('.field-label-qty');
    const qty = Math.max(1, parseInt(qtyInput ? qtyInput.value : 3) || 3);

    if (mode === 'barcode' && !barcode) {
        showToast('Cannot print barcode label: Product has no barcode!', true);
        return;
    }

    currentPrintPayload = {
        id: id,
        name: name,
        barcode: barcode,
        price: price,
        code: sku,
        quantity: qty,
        mode: mode
    };

    const cfg = getLabelConfig();
    if (cfg.direct_print) {
        executeThermalPrint(currentPrintPayload);
    } else {
        openLabelPreviewModal(currentPrintPayload);
    }
}

function executeThermalPrint(payload) {
    const cfg = getLabelConfig();
    const totalQty = payload.quantity;
    const rowsNeeded = Math.ceil(totalQty / 3);
    const mode = payload.mode || 'barcode';

    let labelsCreated = 0;
    let rowsHtml = '';

    for (let r = 0; r < rowsNeeded; r++) {
        let itemsInRowHtml = '';
        for (let col = 0; col < 3; col++) {
            if (labelsCreated < totalQty) {
                if (mode === 'price_only') {
                    itemsInRowHtml += createPriceOnlyLabelHtml(payload, cfg);
                } else {
                    itemsInRowHtml += createSingleBarcodeLabelHtml(payload, cfg);
                }
                labelsCreated++;
            } else {
                itemsInRowHtml += '<div class="label-blank-3"></div>';
            }
        }
        rowsHtml += `<div class="label-row-3">${itemsInRowHtml}</div>`;
    }

    triggerThermalIframePrint(rowsHtml, cfg);
}

function createPriceOnlyLabelHtml(item, cfg) {
    const company = cfg.show_company ? escapeHtml(cfg.company_name) : '';
    const priceFormatted = `${cfg.price_prefix} ${item.price.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;

    return `
        <div class="label-item-3 label-item-price-only">
            ${company ? `<div class="lbl-company">${company}</div>` : ''}
            <div class="lbl-price-large">${priceFormatted}</div>
        </div>
    `;
}

function createSingleBarcodeLabelHtml(item, cfg) {
    const nameHtml = `<div class="lbl-name" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</div>`;

    let barcodeSvg = '';
    if (window.CurtissCode128 && typeof CurtissCode128.generateSVG === 'function') {
        barcodeSvg = CurtissCode128.generateSVG(item.barcode, {
            width: 1.1,
            height: 36,
            quietZone: 8,
            preserveAspectRatio: 'none',
            showText: false
        });
    } else {
        barcodeSvg = `<div style="font-family:monospace; font-weight:800; font-size:8pt;">*${escapeHtml(item.barcode)}*</div>`;
    }

    const skuHtml = (cfg.show_sku !== false)
        ? `<div class="lbl-sku">${escapeHtml(item.code)}</div>`
        : '';

    const priceFormatted = `${cfg.price_prefix} ${item.price.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;

    return `
        <div class="label-item-3">
            ${nameHtml}
            <div class="lbl-barcode">${barcodeSvg}</div>
            ${skuHtml}
            <div class="lbl-bottom">
                <span class="lbl-price">${priceFormatted}</span>
            </div>
        </div>
    `;
}

function triggerThermalIframePrint(rowsHtml, cfg) {
    let iframe = document.getElementById('thermalPrintFrame');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'thermalPrintFrame';
        iframe.style.position = 'fixed';
        iframe.style.top = '-9999px';
        iframe.style.left = '-9999px';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = 'none';
        document.body.appendChild(iframe);
    }

    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Falcon Thermal Print</title>
    <style>
        @page {
            size: ${cfg.row_width_mm}mm ${cfg.label_height_mm}mm;
            margin: 0mm !important;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            width: ${cfg.row_width_mm}mm !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
            overflow: hidden !important;
        }
        .label-row-3 {
            display: flex !important;
            flex-direction: row !important;
            width: ${cfg.row_width_mm}mm !important;
            height: ${cfg.label_height_mm}mm !important;
            max-height: ${cfg.label_height_mm}mm !important;
            margin: 0 !important;
            padding: 0 1.5mm !important;
            box-sizing: border-box !important;
            justify-content: space-between !important;
            overflow: hidden !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            page-break-after: always !important;
            break-after: page !important;
        }
        .label-row-3:last-child { page-break-after: avoid !important; break-after: avoid !important; }
        .label-item-3 {
            width: ${cfg.label_width_mm}mm !important;
            max-width: ${cfg.label_width_mm}mm !important;
            height: 14.8mm !important;
            max-height: 14.8mm !important;
            padding: 0.3mm 0.5mm !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: space-between !important;
            text-align: center !important;
            box-sizing: border-box !important;
            overflow: hidden !important;
            background: #ffffff !important;
            color: #000000 !important;
        }
        .label-item-price-only { justify-content: center !important; gap: 1mm !important; padding: 0.5mm 0.5mm !important; }
        .label-blank-3 { width: ${cfg.label_width_mm}mm !important; height: 14.8mm !important; visibility: hidden !important; }
        .lbl-company {
            font-family: Arial, Helvetica, sans-serif !important;
            font-size: 4.8pt !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            line-height: 1 !important;
            color: #000000 !important;
            width: 100% !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        .lbl-name {
            font-family: Arial, Helvetica, sans-serif !important;
            font-size: 7.2pt !important;
            font-weight: 800 !important;
            line-height: 1.1 !important;
            max-height: 3.2mm !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            white-space: nowrap !important;
            width: 100% !important;
            color: #000000 !important;
        }
        .lbl-barcode {
            width: 96% !important;
            height: 6.2mm !important;
            max-height: 6.2mm !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0.2mm auto !important;
            overflow: hidden !important;
        }
        .lbl-barcode svg { width: 100% !important; height: 100% !important; max-height: 6.2mm !important; }
        .lbl-sku {
            font-family: 'Courier New', Courier, monospace !important;
            font-size: 7.5pt !important;
            font-weight: 900 !important;
            color: #000000 !important;
            width: 100% !important;
            text-align: center !important;
            line-height: 1 !important;
            margin: 0.2mm 0 0 0 !important;
            letter-spacing: 0.3px !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        .lbl-bottom { width: 100% !important; display: flex !important; justify-content: center !important; align-items: center !important; line-height: 1 !important; }
        .lbl-price { font-family: Arial, Helvetica, sans-serif !important; font-size: 8.5pt !important; font-weight: 900 !important; color: #000000 !important; white-space: nowrap !important; }
        .lbl-price-large { font-family: Arial, Helvetica, sans-serif !important; font-size: 13pt !important; font-weight: 900 !important; color: #000000 !important; line-height: 1.1 !important; white-space: nowrap !important; }
    </style>
</head>
<body>
    ${rowsHtml}
</body>
</html>`);
    doc.close();

    setTimeout(() => {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    }, 160);
}

// ── Preview Modal Handler ─────────────────────────────────────────────────────
function openLabelPreviewModal(payload) {
    const modal = document.getElementById('modalLabelPreview');
    const cfg = getLabelConfig();

    const titleEl = document.getElementById('prevModalTitle');
    if (titleEl) {
        titleEl.textContent = (payload.mode === 'price_only')
            ? '3-Up Price Label Preview (Price & Company)'
            : '3-Up Barcode Label Preview';
    }

    document.getElementById('prevProdName').textContent = payload.name;
    document.getElementById('prevProdBarcode').textContent = payload.barcode || 'N/A';
    document.getElementById('prevModalQty').value = payload.quantity;

    renderPreviewSheet(payload, cfg);
    modal.classList.add('active');
}

function renderPreviewSheet(payload, cfg) {
    const container = document.getElementById('previewSheetWrapper');
    container.innerHTML = '';

    const totalQty = parseInt(document.getElementById('prevModalQty').value) || payload.quantity || 3;
    payload.quantity = totalQty;

    const rowsNeeded = Math.ceil(totalQty / 3);
    const modeLabel = (payload.mode === 'price_only') ? 'Price Tag (Company & Price)' : 'Barcode Label';
    document.getElementById('prevStatsText').innerHTML =
        `Mode: <strong>${modeLabel}</strong> &bull; Total Labels: <strong>${totalQty}</strong> &bull; Total Rows: <strong>${rowsNeeded}</strong>`;

    let labelsRendered = 0;
    for (let r = 0; r < rowsNeeded; r++) {
        const rowDiv = document.createElement('div');
        rowDiv.style.display = 'flex';
        rowDiv.style.gap = '8px';
        rowDiv.style.justifyContent = 'center';
        rowDiv.style.marginBottom = '8px';

        for (let col = 0; col < 3; col++) {
            if (labelsRendered < totalQty) {
                rowDiv.appendChild(createPreviewCardElement(payload, cfg));
                labelsRendered++;
            } else {
                const blankCard = document.createElement('div');
                blankCard.style.width = '160px';
                blankCard.style.height = '85px';
                blankCard.style.border = '1.5px dashed #cbd5e1';
                blankCard.style.borderRadius = '6px';
                blankCard.style.display = 'flex';
                blankCard.style.alignItems = 'center';
                blankCard.style.justifyContent = 'center';
                blankCard.style.color = '#94a3b8';
                blankCard.style.fontSize = '10px';
                blankCard.style.fontWeight = '700';
                blankCard.textContent = '[Blank Spacer]';
                rowDiv.appendChild(blankCard);
            }
        }
        container.appendChild(rowDiv);
    }
}

function createPreviewCardElement(item, cfg) {
    const card = document.createElement('div');
    card.style.width = '160px';
    card.style.height = '85px';
    card.style.background = '#ffffff';
    card.style.border = '1px solid #0f172a';
    card.style.borderRadius = '6px';
    card.style.padding = '5px 6px';
    card.style.display = 'flex';
    card.style.flexDirection = 'column';
    card.style.alignItems = 'center';
    card.style.textAlign = 'center';
    card.style.boxSizing = 'border-box';
    card.style.boxShadow = '0 1px 4px rgba(0,0,0,0.06)';

    const priceFormatted = `${cfg.price_prefix} ${item.price.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;

    if (item.mode === 'price_only') {
        card.style.justifyContent = 'center';
        card.style.gap = '6px';
        card.innerHTML = `
            <div style="width: 100%; font-size: 9px; font-weight: 900; letter-spacing: 0.3px; text-transform: uppercase; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1;">
                ${escapeHtml(cfg.company_name)}
            </div>
            <div style="font-family: Arial, Helvetica, sans-serif; font-weight: 900; color: #0f172a; font-size: 20px; line-height: 1;">
                ${priceFormatted}
            </div>
        `;
        return card;
    }

    card.style.justifyContent = 'space-between';
    let barcodeSvg = '';
    if (window.CurtissCode128 && typeof CurtissCode128.generateSVG === 'function') {
        barcodeSvg = CurtissCode128.generateSVG(item.barcode, {
            width: 1.1,
            height: 28,
            quietZone: 8,
            preserveAspectRatio: 'none',
            showText: false
        });
    }

    const skuHtml = (cfg.show_sku !== false)
        ? `<div style="width: 100%; font-family: 'Courier New', Courier, monospace; font-size: 10px; font-weight: 900; color: #000000; letter-spacing: 0.5px; line-height: 1; text-align: center;">${escapeHtml(item.code)}</div>`
        : '';

    card.innerHTML = `
        <div style="width: 100%; font-size: 10px; font-weight: 800; margin: 0 0 1px 0; max-height: 20px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #0f172a;">
            ${escapeHtml(item.name)}
        </div>
        <div style="width: 96%; height: 28px; display: flex; align-items: center; justify-content: center; overflow: hidden; margin: 0 auto;">
            ${barcodeSvg}
        </div>
        ${skuHtml}
        <div style="width: 100%; text-align: center; line-height: 1;">
            <span style="font-weight: 900; color: #0f172a; font-size: 12px;">${priceFormatted}</span>
        </div>
    `;

    return card;
}

function updateModalPreviewQty() {
    if (!currentPrintPayload) return;
    const cfg = getLabelConfig();
    const qty = parseInt(document.getElementById('prevModalQty').value) || 1;
    currentPrintPayload.quantity = Math.max(1, qty);
    renderPreviewSheet(currentPrintPayload, cfg);
}

function adjustModalQty(delta) {
    const input = document.getElementById('prevModalQty');
    let q = parseInt(input.value) || 3;
    q = Math.max(1, q + delta);
    input.value = q;
    updateModalPreviewQty();
}

function executeModalPrint() {
    if (!currentPrintPayload) return;
    const qty = parseInt(document.getElementById('prevModalQty').value) || currentPrintPayload.quantity || 3;
    currentPrintPayload.quantity = qty;

    const directChk = document.getElementById('chkSkipPreview');
    if (directChk && directChk.checked) {
        const cfg = getLabelConfig();
        cfg.direct_print = true;
        localStorage.setItem('falcon_3up_label_cfg', JSON.stringify(cfg));
    }

    closeQeModal('modalLabelPreview');
    executeThermalPrint(currentPrintPayload);
}

// ── Configuration Modal ───────────────────────────────────────────────────────
function openLabelConfigModal() {
    const cfg = getLabelConfig();
    document.getElementById('cfgCompanyName').value = cfg.company_name;
    document.getElementById('cfgShowCompany').checked = cfg.show_company;
    document.getElementById('cfgShowSku').checked = (cfg.show_sku !== false);
    document.getElementById('cfgPricePrefix').value = cfg.price_prefix;
    document.getElementById('cfgLabelWidth').value = cfg.label_width_mm;
    document.getElementById('cfgLabelHeight').value = cfg.label_height_mm;
    document.getElementById('cfgRowWidth').value = cfg.row_width_mm;
    document.getElementById('cfgGapX').value = cfg.gap_x_mm;
    document.getElementById('cfgGapY').value = cfg.gap_y_mm;
    document.getElementById('cfgDirectPrint').checked = cfg.direct_print;

    document.getElementById('modalLabelConfig').classList.add('active');
}

function saveLabelConfigFromModal() {
    const cfg = {
        company_name: document.getElementById('cfgCompanyName').value.trim() || 'Falcon Stationery',
        show_company: document.getElementById('cfgShowCompany').checked,
        show_sku: document.getElementById('cfgShowSku').checked,
        price_prefix: document.getElementById('cfgPricePrefix').value.trim() || 'Rs.',
        label_width_mm: parseFloat(document.getElementById('cfgLabelWidth').value) || 30.0,
        label_height_mm: parseFloat(document.getElementById('cfgLabelHeight').value) || 15.0,
        row_width_mm: parseFloat(document.getElementById('cfgRowWidth').value) || 99.0,
        gap_x_mm: parseFloat(document.getElementById('cfgGapX').value) || 3.0,
        gap_y_mm: parseFloat(document.getElementById('cfgGapY').value) || 0.0,
        direct_print: document.getElementById('cfgDirectPrint').checked
    };

    localStorage.setItem('falcon_3up_label_cfg', JSON.stringify(cfg));
    applyLabelConfigCss();
    closeQeModal('modalLabelConfig');
    showToast('Label setup calibrated successfully!');
}

function resetLabelConfigDefaults() {
    if (confirm('Reset label dimensions and settings back to factory defaults (30x15mm, 3 per row)?')) {
        localStorage.removeItem('falcon_3up_label_cfg');
        applyLabelConfigCss();
        openLabelConfigModal();
        showToast('Reset to 3-Up thermal defaults!');
    }
}

// ─── Delete Product (Move to Trash Bin) ──────────────────────────────────────
function deleteProductFromRow(btnEl, id) {
    const row = btnEl ? btnEl.closest('tr') : document.getElementById('row_' + id);
    const nameInput = row ? row.querySelector('.field-name') : null;
    const name = nameInput ? nameInput.value.trim() : `#${id}`;

    if (!confirm(`Are you sure you want to delete "${name}"?\nThis will move the product to the Trash Bin.`)) {
        return;
    }

    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'delete_product');
    formData.append('id', id);

    fetch('quick_products.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            modifiedRows.delete(id);
            updateSaveAllBadge();
            updateTabCounters(res.not_picked_count, res.picked_count);
            removeRowSmoothly(row);
            showToast(res.message || 'Product moved to Trash Bin');
        } else {
            showToast(res.message || 'Failed to delete product', true);
        }
    })
    .catch(err => {
        showToast('Network error while deleting product.', true);
        console.error(err);
    });
}

// ─── Quick Add Product Modal & Submission ─────────────────────────────────────
function openAddProductModal() {
    document.getElementById('add_name').value = '';
    document.getElementById('add_sku').value = '';
    document.getElementById('add_barcode').value = '';
    document.getElementById('add_cost').value = '0.00';
    document.getElementById('add_selling_price').value = '0.00';
    document.getElementById('add_stock').value = '0';

    document.getElementById('modalAddProduct').classList.add('active');
    setTimeout(() => {
        document.getElementById('add_name').focus();
    }, 100);
}

function generateAutoBarcode() {
    const ts = Date.now().toString().slice(-7);
    const rnd = Math.floor(10000 + Math.random() * 90000).toString();
    document.getElementById('add_barcode').value = ts + rnd;
}

function submitAddProduct(keepOpen = false) {
    const nameInput = document.getElementById('add_name');
    const skuInput = document.getElementById('add_sku');
    const barcodeInput = document.getElementById('add_barcode');
    const costInput = document.getElementById('add_cost');
    const priceInput = document.getElementById('add_selling_price');
    const stockInput = document.getElementById('add_stock');

    const name = nameInput.value.trim();
    const sku = skuInput ? skuInput.value.trim() : '';
    const barcode = barcodeInput.value.trim();
    const cost = parseFloat(costInput.value) || 0;
    const price = parseFloat(priceInput.value) || 0;
    const stock = parseFloat(stockInput.value) || 0;

    if (!name) {
        showToast('Product Name is required!', true);
        nameInput.focus();
        return;
    }

    if (!barcode) {
        showToast('Barcode is required!', true);
        barcodeInput.focus();
        return;
    }

    const btn = keepOpen ? document.getElementById('btnSubmitAddAndAnother') : document.getElementById('btnSubmitAdd');
    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = 'Saving...';

    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'add_product');
    formData.append('name', name);
    formData.append('sku', sku);
    formData.append('barcode', barcode);
    formData.append('cost', cost);
    formData.append('selling_price', price);
    formData.append('stock', stock);

    fetch('quick_products.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = origText;

        if (res.success && res.product) {
            const p = res.product;
            updateTabCounters(res.not_picked_count, res.picked_count);

            if (activeTab === 'picked') {
                prependProductRow(p);
            }

            showToast(res.message || `Product '${p.name}' created & marked as Picked!`);

            if (keepOpen) {
                nameInput.value = '';
                if (skuInput) skuInput.value = '';
                barcodeInput.value = '';
                costInput.value = '0.00';
                priceInput.value = '0.00';
                stockInput.value = '0';
                nameInput.focus();
            } else {
                closeQeModal('modalAddProduct');
            }
        } else {
            showToast(res.message || 'Failed to add product', true);
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = origText;
        showToast('Network error while creating product.', true);
        console.error(err);
    });
}

function prependProductRow(p) {
    const tbody = document.getElementById('qeTableBody');
    const noRows = document.getElementById('noRowsNotice');
    if (noRows) noRows.remove();

    tbody.insertAdjacentHTML('afterbegin', buildProductRowHtml(p, 'row-saved'));

    const rowCount = document.getElementById('qeRowCount');
    const filteredTotal = document.getElementById('qeFilteredTotal');
    if (rowCount) rowCount.textContent = parseInt(rowCount.textContent || 0, 10) + 1;
    if (filteredTotal) filteredTotal.textContent = parseInt(filteredTotal.textContent || 0, 10) + 1;

    setTimeout(() => {
        const addedRow = document.getElementById('row_' + p.id);
        if (addedRow) addedRow.classList.remove('row-saved');
    }, 2200);
}

function closeQeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.classList.remove('active');
}

function openExportModal() {
    const scopeSelect = document.getElementById('expScope');
    scopeSelect.value = (activeTab === 'picked') ? 'picked' : 'not_picked';

    const currentSearch = document.getElementById('qeSearchInput').value.trim();
    const searchChk = document.getElementById('expApplySearch');
    const searchPreview = document.getElementById('expSearchPreview');

    if (currentSearch.length > 0) {
        searchChk.disabled = false;
        searchChk.checked = true;
        searchPreview.textContent = `("${currentSearch}")`;
    } else {
        searchChk.checked = false;
        searchChk.disabled = true;
        searchPreview.textContent = '(no search active)';
    }

    document.getElementById('modalExportQuickProducts').classList.add('active');
}

function toggleAllExportColumns(checked) {
    document.querySelectorAll('.exp-col-chk').forEach(chk => {
        chk.checked = checked;
    });
}

function executeQuickExport() {
    const scope = document.getElementById('expScope').value;
    const stockFilter = document.getElementById('expStockFilter').value;
    const format = document.getElementById('expFormat').value;
    const preserveZeros = document.getElementById('expPreserveZeros').checked ? '1' : '0';
    const applySearch = document.getElementById('expApplySearch').checked;
    const query = applySearch ? document.getElementById('qeSearchInput').value.trim() : '';

    const selectedCols = [];
    document.querySelectorAll('.exp-col-chk:checked').forEach(chk => {
        selectedCols.push(chk.value);
    });

    if (selectedCols.length === 0) {
        showToast('Please select at least one column to export.', true);
        return;
    }

    const params = new URLSearchParams({
        action: 'export',
        scope: scope,
        stock_filter: stockFilter,
        format: format,
        preserve_zeros: preserveZeros,
        q: query,
        cols: selectedCols.join(',')
    });

    const url = 'quick_products.php?' + params.toString();
    closeQeModal('modalExportQuickProducts');

    if (format === 'print') {
        window.open(url, '_blank');
    } else {
        window.location.href = url;
        showToast(`Exporting ${format.toUpperCase()}...`);
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeQeModal('modalAddProduct');
        closeQeModal('modalLabelPreview');
        closeQeModal('modalLabelConfig');
        closeQeModal('modalConfirmUntickAll');
        closeQeModal('modalExportQuickProducts');
    }
});
</script>

<!-- Hidden Container for Printing Thermal 3-Up Labels -->
<div id="printLabelContainer"></div>

<!-- MODAL: QUICK ADD PRODUCT -->
<div class="qe-modal-overlay" id="modalAddProduct">
    <div class="qe-modal-box" style="width: 580px;">
        <div class="qe-modal-header">
            <div>
                <div style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">+ Add New Product</div>
                <div style="font-size: 0.79rem; color: #64748b; margin-top: 2px;">Creates product &amp; marks it as Picked automatically</div>
            </div>
            <button type="button" onclick="closeQeModal('modalAddProduct')" style="background:none; border:none; font-size:1.5rem; color:#64748b; cursor:pointer; line-height:1;">&times;</button>
        </div>

        <div class="qe-modal-body" style="background:#ffffff;">
            <form onsubmit="event.preventDefault(); submitAddProduct(false);">
                <div style="margin-bottom: 14px;">
                    <label style="display:block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Product Name *</label>
                    <input type="text" id="add_name" class="qe-input" placeholder="e.g. Atlas CR Exercise Book 120 Pages" required autofocus>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <label style="display:block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 4px;">SKU <span style="font-size: 0.72rem; color: #64748b; font-weight: 400;">(Optional)</span></label>
                        <input type="text" id="add_sku" class="qe-input" placeholder="e.g. PEN-BLU-001 (auto if blank)" style="font-family: monospace;">
                    </div>
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label style="font-size: 0.82rem; font-weight: 700; color: #334155;">Barcode *</label>
                            <button type="button" onclick="generateAutoBarcode()" style="background: none; border: none; font-size: 0.72rem; color: #2563eb; cursor: pointer; font-weight: 700; padding: 0;" title="Auto-generate numeric barcode">Generate</button>
                        </div>
                        <input type="text" id="add_barcode" class="qe-input" placeholder="Scan or enter barcode" style="font-family: monospace;" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-bottom: 8px;">
                    <div>
                        <label style="display:block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Cost (LKR)</label>
                        <input type="number" step="0.01" min="0" id="add_cost" class="qe-input qe-input-num" value="0.00" placeholder="0.00" onkeydown="if(event.key==='Enter') submitAddProduct(false)">
                    </div>
                    <div>
                        <label style="display:block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Selling Price (LKR) *</label>
                        <input type="number" step="0.01" min="0" id="add_selling_price" class="qe-input qe-input-num" value="0.00" placeholder="0.00" required onkeydown="if(event.key==='Enter') submitAddProduct(false)">
                    </div>
                    <div>
                        <label style="display:block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Stock (Live) *</label>
                        <input type="number" step="1" min="0" id="add_stock" class="qe-input qe-input-num qe-input-stock" value="0" placeholder="0" required onkeydown="if(event.key==='Enter') submitAddProduct(false)">
                    </div>
                </div>
            </form>
        </div>

        <div class="qe-modal-footer">
            <span style="font-size: 0.76rem; color: #94a3b8;">Enter submits form automatically</span>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="closeQeModal('modalAddProduct')" style="padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; border: 1px solid #cbd5e1; background: #ffffff; cursor: pointer;">
                    Cancel
                </button>
                <button type="button" id="btnSubmitAddAndAnother" onclick="submitAddProduct(true)" style="padding: 0.5rem 1.1rem; border-radius: 8px; font-weight: 700; background: #1e293b; color: #ffffff; border: none; cursor: pointer;">
                    Save &amp; Add Another
                </button>
                <button type="button" id="btnSubmitAdd" onclick="submitAddProduct(false)" style="padding: 0.5rem 1.3rem; border-radius: 8px; font-weight: 800; background: #0f172a; color: #ffffff; border: none; cursor: pointer;">
                    Save Product
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: LIVE PRINT PREVIEW (3 STICKERS PER ROW) -->
<div class="qe-modal-overlay" id="modalLabelPreview">
    <div class="qe-modal-box">
        <div class="qe-modal-header">
            <div>
                <div id="prevModalTitle" style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">3-Up Barcode Label Preview</div>
                <div style="font-size: 0.8rem; color: #64748b; margin-top: 2px;">
                    <span id="prevProdName" style="font-weight: 700; color: #0f172a;"></span> &bull; BC: <code id="prevProdBarcode" style="color:#0284c7;"></code>
                </div>
            </div>
            <button type="button" onclick="closeQeModal('modalLabelPreview')" style="background:none; border:none; font-size:1.5rem; color:#64748b; cursor:pointer; line-height:1;">&times;</button>
        </div>

        <div class="qe-modal-body">
            <div style="display: flex; justify-content: space-between; align-items: center; background: #ffffff; padding: 10px 14px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 14px;">
                <div id="prevStatsText" style="font-size: 0.85rem; color: #475569;">
                    Layout: <strong>3 stickers in row</strong>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <label style="font-size: 0.82rem; font-weight: 700; color: #334155;">Labels QTY:</label>
                    <div style="display: flex; align-items: center; border: 1.5px solid #cbd5e1; border-radius: 8px; overflow: hidden; background: #ffffff;">
                        <button type="button" onclick="adjustModalQty(-3)" style="border:none; background:#f1f5f9; padding: 4px 10px; font-weight:800; cursor:pointer;" title="Minus 1 Row (-3)">-3</button>
                        <input type="number" id="prevModalQty" min="1" max="999" value="3" onchange="updateModalPreviewQty()" style="width: 50px; border:none; text-align:center; font-weight:800; font-size:0.9rem; outline:none;">
                        <button type="button" onclick="adjustModalQty(3)" style="border:none; background:#f1f5f9; padding: 4px 10px; font-weight:800; cursor:pointer;" title="Plus 1 Row (+3)">+3</button>
                    </div>
                </div>
            </div>

            <div id="previewSheetWrapper" style="max-height: 400px; overflow-y: auto; padding: 6px;"></div>
        </div>

        <div class="qe-modal-footer">
            <label style="display: flex; align-items: center; gap: 6px; font-size: 0.82rem; color: #64748b; cursor: pointer;">
                <input type="checkbox" id="chkSkipPreview"> Skip preview and print directly on table button click
            </label>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="closeQeModal('modalLabelPreview')" style="padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; border: 1px solid #cbd5e1; background: #ffffff; cursor: pointer;">
                    Cancel
                </button>
                <button type="button" onclick="executeModalPrint()" style="display: inline-flex; align-items: center; gap: 6px; padding: 0.5rem 1.3rem; border-radius: 8px; font-weight: 800; background: #0f172a; color: #ffffff; border: none; cursor: pointer;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Print Labels Now
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: LABEL CALIBRATION & SETUP (3-UP) -->
<div class="qe-modal-overlay" id="modalLabelConfig">
    <div class="qe-modal-box" style="width: 580px;">
        <div class="qe-modal-header">
            <div>
                <div style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">3-Up Barcode Label Setup</div>
                <div style="font-size: 0.8rem; color: #64748b; margin-top: 2px;">Calibrate sticker roll sizing &amp; header text</div>
            </div>
            <button type="button" onclick="closeQeModal('modalLabelConfig')" style="background:none; border:none; font-size:1.5rem; color:#64748b; cursor:pointer; line-height:1;">&times;</button>
        </div>

        <div class="qe-modal-body" style="background:#ffffff;">
            <div style="margin-bottom: 14px;">
                <label style="display:block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Company Name Header</label>
                <input type="text" id="cfgCompanyName" class="qe-input" value="Falcon Stationery" placeholder="e.g. Falcon Stationery">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <label style="display: flex; align-items: center; gap: 8px; font-size: 0.82rem; color: #334155; cursor: pointer;">
                    <input type="checkbox" id="cfgShowCompany" checked> Print Company Header
                </label>
                <label style="display: flex; align-items: center; gap: 8px; font-size: 0.82rem; color: #334155; cursor: pointer;">
                    <input type="checkbox" id="cfgShowSku" checked> Print Product SKU Under Barcode
                </label>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display:block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Price Prefix</label>
                <input type="text" id="cfgPricePrefix" class="qe-input" value="Rs." style="width: 120px;">
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; margin-bottom: 14px;">
                <div style="font-weight: 800; font-size: 0.85rem; color: #0f172a; margin-bottom: 10px;">
                    Millimeter Calibration (Default 3-Up: 30mm x 15mm on 99mm / 3.90in Web)
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display:block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Sticker Width (mm)</label>
                        <input type="number" step="0.5" id="cfgLabelWidth" class="qe-input" value="30.0">
                    </div>
                    <div>
                        <label style="display:block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Sticker Length / Height (mm)</label>
                        <input type="number" step="0.5" id="cfgLabelHeight" class="qe-input" value="15.0">
                    </div>
                    <div>
                        <label style="display:block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Total Roll Web Width (mm)</label>
                        <input type="number" step="0.5" id="cfgRowWidth" class="qe-input" value="99.0">
                    </div>
                    <div>
                        <label style="display:block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Horizontal Gap (mm)</label>
                        <input type="number" step="0.5" id="cfgGapX" class="qe-input" value="3.0">
                    </div>
                </div>
                <div style="margin-top: 10px;">
                    <label style="display:block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Vertical Pitch / Row Gap (mm)</label>
                    <input type="number" step="0.5" id="cfgGapY" class="qe-input" value="0.0" style="width: 120px;">
                </div>
            </div>

            <div>
                <label style="display: flex; align-items: center; gap: 8px; font-size: 0.84rem; color: #0f172a; font-weight: 600; cursor: pointer;">
                    <input type="checkbox" id="cfgDirectPrint"> Direct 1-Click Print (Bypass Preview Modal)
                </label>
            </div>
        </div>

        <div class="qe-modal-footer">
            <button type="button" onclick="resetLabelConfigDefaults()" style="background:none; border:none; color:#dc2626; font-size:0.82rem; font-weight:700; cursor:pointer;">
                Reset Factory Defaults
            </button>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="closeQeModal('modalLabelConfig')" style="padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; border: 1px solid #cbd5e1; background: #ffffff; cursor: pointer;">
                    Cancel
                </button>
                <button type="button" onclick="saveLabelConfigFromModal()" style="padding: 0.5rem 1.25rem; border-radius: 8px; font-weight: 800; background: #0f172a; color: #ffffff; border: none; cursor: pointer;">
                    Save Settings
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: CONFIRM UNTICK ALL -->
<div class="qe-modal-overlay" id="modalConfirmUntickAll">
    <div class="qe-modal-box" style="width: 460px;">
        <div class="qe-modal-header">
            <div>
                <div style="font-weight: 800; font-size: 1.08rem; color: #b91c1c;">Untick All Picked Products</div>
                <div style="font-size: 0.79rem; color: #64748b; margin-top: 2px;">Start a fresh picking session</div>
            </div>
            <button type="button" onclick="closeQeModal('modalConfirmUntickAll')" style="background:none; border:none; font-size:1.5rem; color:#64748b; cursor:pointer; line-height:1;">&times;</button>
        </div>

        <div class="qe-modal-body" style="background: #ffffff;">
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 12px 14px; color: #991b1b; font-size: 0.85rem; line-height: 1.45; margin-bottom: 14px;">
                This will reset <strong id="untickModalCount">0</strong> <strong>Picked</strong> product(s) back to <strong>Not Picked</strong>. Product prices, barcodes, and stock quantities will not be changed.
            </div>

            <form onsubmit="event.preventDefault(); confirmResetAllPicked();">
                <label for="untickConfirmInput" style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 6px;">
                    Type <code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #b91c1c; font-weight: 800;">RESET</code> to confirm:
                </label>
                <input type="text" id="untickConfirmInput" class="qe-input" placeholder="Type RESET" autocomplete="off"
                       oninput="validateUntickConfirmInput()" onkeydown="if(event.key==='Enter'){ event.preventDefault(); confirmResetAllPicked(); }">
                <div id="untickConfirmError" style="display: none; color: #dc2626; font-size: 0.78rem; font-weight: 600; margin-top: 6px;">
                    Please type RESET to confirm unticking all products.
                </div>
            </form>
        </div>

        <div class="qe-modal-footer">
            <span style="font-size: 0.76rem; color: #94a3b8;">Action is logged in audit trail</span>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="closeQeModal('modalConfirmUntickAll')" style="padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; border: 1px solid #cbd5e1; background: #ffffff; cursor: pointer;">
                    Cancel
                </button>
                <button type="button" id="btnConfirmUntickAll" onclick="confirmResetAllPicked()" disabled style="padding: 0.5rem 1.2rem; border-radius: 8px; font-weight: 800; background: #dc2626; color: #ffffff; border: none; opacity: 0.5; cursor: not-allowed;">
                    Confirm Untick All
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: EXPORT QUICK PRODUCTS WITH OPTIONS -->
<div class="qe-modal-overlay" id="modalExportQuickProducts">
    <div class="qe-modal-box" style="width: 580px;">
        <div class="qe-modal-header">
            <div>
                <div style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">Export Quick Product List</div>
                <div style="font-size: 0.79rem; color: #64748b; margin-top: 2px;">Choose scope, filters, columns, and output format</div>
            </div>
            <button type="button" onclick="closeQeModal('modalExportQuickProducts')" style="background:none; border:none; font-size:1.5rem; color:#64748b; cursor:pointer; line-height:1;">&times;</button>
        </div>

        <div class="qe-modal-body" style="background: #ffffff;">
            <!-- Scope & Stock Filter -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div>
                    <label for="expScope" style="display: block; font-size: 0.81rem; font-weight: 700; color: #334155; margin-bottom: 5px;">Pick Status Scope</label>
                    <select id="expScope" class="qe-input">
                        <option value="not_picked">Not Picked Only</option>
                        <option value="picked">Picked Only</option>
                        <option value="all">All Products (Picked &amp; Not Picked)</option>
                    </select>
                </div>
                <div>
                    <label for="expStockFilter" style="display: block; font-size: 0.81rem; font-weight: 700; color: #334155; margin-bottom: 5px;">Stock Filter</label>
                    <select id="expStockFilter" class="qe-input">
                        <option value="all">All Stock Levels</option>
                        <option value="in_stock">In Stock Only (&gt; 0)</option>
                        <option value="out_of_stock">Out of Stock Only (&le; 0)</option>
                    </select>
                </div>
            </div>

            <!-- Format & Search Option -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div>
                    <label for="expFormat" style="display: block; font-size: 0.81rem; font-weight: 700; color: #334155; margin-bottom: 5px;">Export Format</label>
                    <select id="expFormat" class="qe-input">
                        <option value="csv">CSV Spreadsheet (.csv)</option>
                        <option value="xls">Excel Workbook (.xls)</option>
                        <option value="print">Print / Save PDF View</option>
                    </select>
                </div>
                <div style="display: flex; flex-direction: column; justify-content: flex-end; gap: 6px; padding-bottom: 4px;">
                    <label style="display: flex; align-items: center; gap: 7px; font-size: 0.81rem; color: #334155; font-weight: 600; cursor: pointer;">
                        <input type="checkbox" id="expApplySearch">
                        <span>Apply search filter <span id="expSearchPreview" style="color: #64748b; font-weight: 500;"></span></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 7px; font-size: 0.81rem; color: #334155; font-weight: 600; cursor: pointer;">
                        <input type="checkbox" id="expPreserveZeros" checked>
                        <span>Preserve leading zeros (Excel CSV)</span>
                    </label>
                </div>
            </div>

            <!-- Columns Selection -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #0f172a;">Columns to Include</span>
                    <div style="display: flex; gap: 10px;">
                        <button type="button" onclick="toggleAllExportColumns(true)" style="background:none; border:none; font-size:0.76rem; font-weight:700; color:#2563eb; cursor:pointer; padding:0;">Select All</button>
                        <button type="button" onclick="toggleAllExportColumns(false)" style="background:none; border:none; font-size:0.76rem; font-weight:700; color:#64748b; cursor:pointer; padding:0;">Clear All</button>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; font-size: 0.81rem; color: #334155;">
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="id" checked> # ID</label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="name" checked> Product Name</label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="sku" checked> SKU</label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="barcode" checked> Barcode</label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="cost" checked> Cost (LKR)</label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="selling_price" checked> Selling Price</label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="stock" checked> Stock (Live)</label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="pick_status" checked> Pick Status</label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;"><input type="checkbox" class="exp-col-chk" value="picked_at" checked> Picked At</label>
                </div>
            </div>
        </div>

        <div class="qe-modal-footer">
            <span style="font-size: 0.76rem; color: #94a3b8;">Exports all matching rows (ignores page limit)</span>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="closeQeModal('modalExportQuickProducts')" style="padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; border: 1px solid #cbd5e1; background: #ffffff; cursor: pointer;">
                    Cancel
                </button>
                <button type="button" onclick="executeQuickExport()" style="display: inline-flex; align-items: center; gap: 6px; padding: 0.5rem 1.25rem; border-radius: 8px; font-weight: 800; background: #0f172a; color: #ffffff; border: none; cursor: pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Export Now
                </button>
            </div>
        </div>
    </div>
</div>

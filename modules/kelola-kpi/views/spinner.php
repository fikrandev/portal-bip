<?php
/**
 * Spinner Tampilan KPI + Stage Presentasi Slide Canva & Timer Dalam Web
 * Route: GET /kelola-kpi/spinner/{id}
 */
$appName   = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Portal BIP';
$folderId  = (int)($folder['id'] ?? 0);
$csrfToken = CSRF::token();
$pickUrl   = url('kelola-kpi/spinner/' . $folderId . '/pick');
$resetUrl  = url('kelola-kpi/spinner/' . $folderId . '/reset');
$durUrl     = url('kelola-kpi/spinner/' . $folderId . '/duration');
$resolveUrl = url('kelola-kpi/spinner/' . $folderId . '/resolve');
$backUrl    = url('kelola-kpi?tab=data&folder_id=' . $folderId);

$participantsJson = json_encode(array_values($participants ?? []), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$unitsJson        = json_encode(array_values($unitsList ?? []), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spinner Tampilan KPI — <?= e($folder['nama_folder'] ?? '') ?> | <?= e($appName) ?></title>
    <?= CSRF::meta() ?>
    <style>
        :root {
            --bg-0: #090d1a;
            --bg-1: #0f172a;
            --bg-2: #162036;
            --card: rgba(15, 23, 42, 0.78);
            --border: rgba(148, 163, 184, 0.18);
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #7c3aed;
            --accent-2: #06b6d4;
            --emerald: #10b981;
            --amber: #f59e0b;
            --rose: #f43f5e;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            height: 100%;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: radial-gradient(circle at 18% 15%, #1e1b4b 0%, #0b1120 45%, #060913 100%);
            color: var(--text);
            overflow-x: hidden;
        }
        button, select, input { font-family: inherit; }
        .hidden { display: none !important; }

        /* ================= VIEW 1: WHEEL STAGE ================= */
        .wheel-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 14px 18px 18px;
            gap: 12px;
            max-width: 1480px;
            margin: 0 auto;
        }
        .topbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: var(--card);
            border: 1px solid var(--border);
            backdrop-filter: blur(12px);
            border-radius: 18px;
            padding: 12px 16px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .brand-ico {
            width: 42px;
            height: 42px;
            border-radius: 13px;
            background: linear-gradient(135deg, #7c3aed, #2563eb);
            display: grid;
            place-items: center;
            font-size: 21px;
            box-shadow: 0 8px 20px rgba(124, 58, 237, 0.35);
            flex-shrink: 0;
        }
        .brand-title {
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -0.01em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .brand-sub {
            font-size: 12px;
            color: var(--muted);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            margin-top: 2px;
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            background: rgba(99, 102, 241, 0.16);
            border: 1px solid rgba(129, 140, 248, 0.32);
            color: #c7d2fe;
        }
        .topbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .stat-chip {
            padding: 6px 12px;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.85);
            border: 1px solid var(--border);
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .stat-chip b { font-size: 14px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 13px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: rgba(30, 41, 59, 0.85);
            color: #f1f5f9;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.12s ease, background 0.15s ease, border-color 0.15s ease;
        }
        .btn:hover { background: rgba(51, 65, 85, 0.95); transform: translateY(-1px); }
        .btn:active { transform: translateY(0); }
        .btn:disabled { opacity: 0.48; cursor: not-allowed; transform: none; }
        .btn-primary {
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            border-color: rgba(167, 139, 250, 0.45);
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(124, 58, 237, 0.35);
        }
        .btn-primary:hover { background: linear-gradient(135deg, #6d28d9, #4338ca); }
        .btn-emerald {
            background: linear-gradient(135deg, #059669, #10b981);
            border-color: rgba(52, 211, 153, 0.45);
            color: #ffffff;
        }
        .btn-rose {
            background: rgba(244, 63, 94, 0.16);
            border-color: rgba(244, 63, 94, 0.4);
            color: #fda4af;
        }
        .btn-rose:hover { background: rgba(244, 63, 94, 0.28); color: #fff; }
        .btn-amber {
            background: rgba(245, 158, 11, 0.16);
            border-color: rgba(245, 158, 11, 0.4);
            color: #fcd34d;
        }
        .btn-amber:hover { background: rgba(245, 158, 11, 0.28); color: #fff; }

        .controls-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 10px 14px;
            font-size: 12px;
        }
        .ctrl-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .ctrl-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .ctrl-select, .ctrl-input {
            background: rgba(15, 23, 42, 0.92);
            color: #f8fafc;
            border: 1px solid rgba(148, 163, 184, 0.28);
            border-radius: 10px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 700;
            outline: none;
        }
        .ctrl-select:focus, .ctrl-input:focus { border-color: #818cf8; }
        .preset-group {
            display: inline-flex;
            align-items: center;
            background: rgba(15, 23, 42, 0.9);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 2px;
            gap: 2px;
        }
        .preset-btn {
            padding: 4px 8px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
        }
        .preset-btn.active {
            background: #6366f1;
            color: #ffffff;
        }
        .toggle-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 10px;
            background: rgba(15, 23, 42, 0.85);
            border: 1px solid var(--border);
            cursor: pointer;
            font-size: 11.5px;
            font-weight: 700;
            user-select: none;
        }
        .toggle-chip input { accent-color: #8b5cf6; cursor: pointer; }

        .stage-grid {
            flex: 1;
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(320px, 0.85fr);
            gap: 14px;
            align-items: stretch;
        }
        @media (max-width: 1024px) {
            .stage-grid { grid-template-columns: 1fr; }
        }

        .wheel-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            min-height: 510px;
            overflow: hidden;
        }
        .wheel-wrap {
            position: relative;
            width: min(470px, 82vw);
            height: min(470px, 82vw);
            display: grid;
            place-items: center;
            user-select: none;
        }
        #wheelCanvas {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            filter: drop-shadow(0 18px 42px rgba(0, 0, 0, 0.55));
        }
        .wheel-pointer {
            position: absolute;
            right: -14px;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border-top: 18px solid transparent;
            border-bottom: 18px solid transparent;
            border-right: 34px solid #facc15;
            filter: drop-shadow(0 4px 10px rgba(250, 204, 21, 0.55));
            z-index: 4;
        }
        .wheel-pointer::after {
            content: '';
            position: absolute;
            right: -36px;
            top: -8px;
            width: 12px;
            height: 16px;
            border-radius: 99px;
            background: #fef08a;
        }
        .wheel-center-btn {
            position: absolute;
            width: 88px;
            height: 88px;
            border-radius: 50%;
            border: 4px solid #ffffff;
            background: radial-gradient(circle at 30% 30%, #a855f7, #4f46e5);
            color: #ffffff;
            font-weight: 900;
            font-size: 14px;
            letter-spacing: 0.04em;
            cursor: pointer;
            z-index: 5;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.5), 0 0 0 6px rgba(139, 92, 246, 0.25);
            transition: transform 0.14s ease, box-shadow 0.2s ease;
        }
        .wheel-center-btn:hover:not(:disabled) {
            transform: scale(1.06);
            box-shadow: 0 14px 32px rgba(124, 58, 237, 0.65), 0 0 0 8px rgba(139, 92, 246, 0.35);
        }
        .wheel-center-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .wheel-hint {
            margin-top: 14px;
            font-size: 12px;
            color: var(--muted);
            text-align: center;
        }
        .wheel-empty {
            position: absolute;
            inset: 18px;
            background: rgba(15, 23, 42, 0.92);
            border: 1px dashed rgba(148, 163, 184, 0.35);
            border-radius: 18px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-align: center;
            padding: 24px;
            z-index: 8;
        }

        .side-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 22px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            max-height: 620px;
        }
        .side-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-bottom: 1px solid var(--border);
            background: rgba(15, 23, 42, 0.7);
        }
        .side-tab {
            padding: 12px 10px;
            border: none;
            background: transparent;
            color: var(--muted);
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            border-bottom: 2px solid transparent;
        }
        .side-tab.active {
            color: #ffffff;
            background: rgba(124, 58, 237, 0.14);
            border-bottom-color: #8b5cf6;
        }
        .side-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }
        .roster-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 11px;
            border-radius: 14px;
            background: rgba(30, 41, 59, 0.58);
            border: 1px solid rgba(148, 163, 184, 0.14);
            font-size: 12px;
        }
        .roster-item:hover { background: rgba(30, 41, 59, 0.88); border-color: rgba(129, 140, 248, 0.35); }
        .roster-name { font-weight: 800; color: #f8fafc; line-height: 1.3; }
        .roster-meta { font-size: 11px; color: var(--muted); display: flex; flex-wrap: wrap; align-items: center; gap: 5px; margin-top: 2px; }
        .badge-mini {
            padding: 1px 6px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            border: 1px solid transparent;
        }
        .b-canva { background: rgba(139, 92, 246, 0.2); color: #ddd6fe; border-color: rgba(167, 139, 250, 0.38); }
        .b-pdf   { background: rgba(244, 63, 94, 0.18); color: #fecdd3; border-color: rgba(251, 113, 133, 0.35); }
        .b-unit  { background: rgba(14, 165, 233, 0.18); color: #bae6fd; border-color: rgba(56, 189, 248, 0.35); }
        .b-warn  { background: rgba(245, 158, 11, 0.16); color: #fde68a; border-color: rgba(251, 191, 36, 0.3); }

        /* ================= WINNER OVERLAY ================= */
        .winner-overlay {
            position: fixed;
            inset: 0;
            z-index: 70;
            background: rgba(2, 6, 23, 0.82);
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .winner-card {
            width: 100%;
            max-width: 520px;
            background: linear-gradient(160deg, #1e1b4b 0%, #0f172a 100%);
            border: 2px solid rgba(167, 139, 250, 0.55);
            border-radius: 26px;
            padding: 28px 24px;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
            animation: popIn 0.28s cubic-bezier(0.22, 1, 0.36, 1);
        }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.88); }
            to { opacity: 1; transform: scale(1); }
        }
        .winner-order {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 999px;
            background: linear-gradient(135deg, #facc15, #f59e0b);
            color: #0f172a;
            font-weight: 900;
            font-size: 12px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .winner-name {
            margin-top: 12px;
            font-size: clamp(22px, 3.6vw, 30px);
            font-weight: 900;
            line-height: 1.2;
        }
        .winner-meta { margin-top: 6px; font-size: 13px; color: #cbd5e1; }
        .winner-auto-msg {
            margin-top: 14px;
            padding: 10px 14px;
            border-radius: 14px;
            background: rgba(16, 185, 129, 0.16);
            border: 1px solid rgba(52, 211, 153, 0.4);
            color: #a7f3d0;
            font-size: 12.5px;
            font-weight: 700;
        }
        .winner-actions {
            margin-top: 18px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }

        /* ================= VIEW 2: CANVA PRESENTATION STAGE + TIMER ================= */
        .stage-shell {
            position: fixed;
            inset: 0;
            z-index: 40;
            background: #050814;
            display: flex;
            flex-direction: column;
        }
        .stage-hud {
            position: relative;
            background: linear-gradient(90deg, #0f172a 0%, #1e1b4b 55%, #0f172a 100%);
            border-bottom: 1px solid rgba(148, 163, 184, 0.24);
            padding: 8px 14px 10px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            z-index: 50;
        }
        .stage-progress-track {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 4px;
            background: rgba(148, 163, 184, 0.2);
        }
        .stage-progress-fill {
            height: 100%;
            width: 100%;
            background: linear-gradient(90deg, #10b981, #06b6d4);
            transition: width 0.35s linear, background 0.25s ease;
        }
        .presenter-box {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .presenter-num {
            padding: 5px 10px;
            border-radius: 10px;
            background: linear-gradient(135deg, #facc15, #f59e0b);
            color: #0f172a;
            font-weight: 900;
            font-size: 13px;
            flex-shrink: 0;
        }
        .presenter-name { font-size: 14px; font-weight: 800; color: #ffffff; }
        .presenter-sub { font-size: 11px; color: #cbd5e1; }

        .hud-timer-box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 14px;
            border-radius: 14px;
            background: rgba(2, 6, 23, 0.72);
            border: 1px solid rgba(56, 189, 248, 0.38);
        }
        .hud-timer-box.warn {
            border-color: rgba(251, 191, 36, 0.75);
            background: rgba(120, 53, 15, 0.55);
            animation: pulseSoft 1.2s infinite;
        }
        .hud-timer-box.over {
            border-color: rgba(244, 63, 94, 0.9);
            background: rgba(136, 19, 55, 0.72);
            animation: pulseSoft 0.8s infinite;
        }
        @keyframes pulseSoft {
            0%, 100% { box-shadow: 0 0 0 0 rgba(251, 191, 36, 0.35); }
            50% { box-shadow: 0 0 0 8px rgba(251, 191, 36, 0); }
        }
        .timer-digits {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: clamp(22px, 2.8vw, 32px);
            font-weight: 900;
            letter-spacing: 0.03em;
            color: #34d399;
            line-height: 1;
        }
        .hud-timer-box.warn .timer-digits { color: #fde047; }
        .hud-timer-box.over .timer-digits { color: #fda4af; }
        .timer-status-lbl {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
        }
        .hud-timer-box.warn .timer-status-lbl { color: #fef08a; }
        .hud-timer-box.over .timer-status-lbl { color: #fecdd3; }

        .stage-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }
        .btn-xs { padding: 6px 10px; font-size: 11.5px; border-radius: 10px; }

        .stage-viewport {
            flex: 1;
            position: relative;
            background: #0b1120;
            overflow: hidden;
        }
        #stageIframe {
            width: 100%;
            height: 100%;
            border: 0;
            background: #ffffff;
        }
        .stage-loading {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.88);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            z-index: 5;
            font-size: 13px;
            font-weight: 700;
            color: #e2e8f0;
        }
        .spin-ring {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 4px solid rgba(148, 163, 184, 0.25);
            border-top-color: #8b5cf6;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .stage-fallback {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 12px;
            padding: 28px;
            background: radial-gradient(circle at center, #1e293b 0%, #0f172a 100%);
            z-index: 6;
        }
        .stage-notice {
            background: linear-gradient(90deg, rgba(120, 53, 15, 0.92), rgba(76, 29, 149, 0.92));
            border-bottom: 1px solid rgba(251, 191, 36, 0.45);
            padding: 8px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            color: #fef3c7;
            z-index: 48;
        }
        .stage-bottom-help {
            background: rgba(15, 23, 42, 0.96);
            border-top: 1px solid rgba(148, 163, 184, 0.2);
            padding: 6px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11.5px;
            color: #cbd5e1;
            z-index: 48;
        }

        /* ================= FLOATING DRAGGABLE TIMER PILL (OVERLAY INSIDE CANVA) ================= */
        .floating-timer {
            position: fixed;
            top: 16px;
            right: 16px;
            z-index: 65;
            width: 270px;
            background: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(14px);
            border: 2px solid rgba(56, 189, 248, 0.55);
            border-radius: 18px;
            box-shadow: 0 18px 44px rgba(0, 0, 0, 0.58);
            color: #f8fafc;
            padding: 10px 12px;
            touch-action: none;
            user-select: none;
        }
        .floating-timer.warn { border-color: rgba(251, 191, 36, 0.88); }
        .floating-timer.over { border-color: rgba(244, 63, 94, 0.95); background: rgba(76, 5, 25, 0.92); }
        .ft-drag {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: grab;
            padding-bottom: 6px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
            font-size: 11px;
            font-weight: 800;
            color: #cbd5e1;
        }
        .ft-drag:active { cursor: grabbing; }
        .ft-time-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin: 8px 0;
        }
        .ft-digits {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 34px;
            font-weight: 900;
            line-height: 1;
            color: #34d399;
        }
        .floating-timer.warn .ft-digits { color: #fde047; }
        .floating-timer.over .ft-digits { color: #fda4af; }
        .ft-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
        }
        .ft-btn {
            padding: 6px 4px;
            border-radius: 9px;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: rgba(30, 41, 59, 0.9);
            color: #ffffff;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
        }
        .ft-btn:hover { background: rgba(51, 65, 85, 1); }
        .ft-btn-wide {
            grid-column: span 2;
            background: rgba(124, 58, 237, 0.85);
            border-color: rgba(167, 139, 250, 0.6);
        }

        #confettiCanvas {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 80;
        }
    </style>
</head>
<body>
<canvas id="confettiCanvas" class="hidden"></canvas>

<!-- ==================== VIEW 1: RODA PUTAR PENAMPIL ==================== -->
<div id="viewWheel" class="wheel-shell">
    <div class="topbar">
        <div class="brand">
            <div class="brand-ico">🎡</div>
            <div style="min-width: 0;">
                <div class="brand-title">Spinner Tampilan KPI — <?= e($folder['nama_folder'] ?? '') ?></div>
                <div class="brand-sub">
                    <span class="pill"><?= e($folder['unit'] ?? 'Semua Unit') ?></span>
                    <span>Semester <?= e($folder['semester'] ?? '-') ?> &bull; Tahun <?= (int)($folder['tahun'] ?? date('Y')) ?></span>
                    <span>&bull; Klik <strong>PUTAR</strong> atau tekan <strong>Spasi</strong></span>
                </div>
            </div>
        </div>
        <div class="topbar-actions">
            <div class="stat-chip">🎯 Tersisa <b id="statRemaining" style="color:#38bdf8;">0</b></div>
            <div class="stat-chip">✅ Sudah Tampil <b id="statPicked" style="color:#34d399;">0</b></div>
            <div class="stat-chip">👥 Total Filter <b id="statTotal">0</b></div>
            <button type="button" onclick="togglePageFullscreen()" class="btn" title="Mode Layar Penuh Proyektor">⛶ Layar Penuh</button>
            <a href="<?= e($backUrl) ?>" class="btn">← Data KPI</a>
        </div>
    </div>

    <div class="controls-bar">
        <div class="ctrl-group">
            <span class="ctrl-label">Peserta:</span>
            <select id="selEligibleMode" onchange="onFilterChanged()" class="ctrl-select">
                <option value="has_link">🎨 Ada Link Canva / Dokumen</option>
                <option value="submitted">📄 Semua Sudah Kumpul KPI</option>
                <option value="approved">✓ Hanya Status Disetujui</option>
                <option value="all">👥 Semua Pegawai di Folder</option>
            </select>

            <select id="selUnitFilter" onchange="onFilterChanged()" class="ctrl-select hidden">
                <option value="">Semua Unit</option>
            </select>

            <span class="ctrl-label" style="margin-left:4px;">Timer Slide:</span>
            <div class="preset-group" id="durationPresets">
                <button type="button" class="preset-btn" data-min="3" onclick="setDefaultMinutes(3)">3m</button>
                <button type="button" class="preset-btn active" data-min="5" onclick="setDefaultMinutes(5)">5m</button>
                <button type="button" class="preset-btn" data-min="7" onclick="setDefaultMinutes(7)">7m</button>
                <button type="button" class="preset-btn" data-min="10" onclick="setDefaultMinutes(10)">10m</button>
                <button type="button" class="preset-btn" data-min="15" onclick="setDefaultMinutes(15)">15m</button>
            </div>
            <input type="number" id="inpCustomMinutes" min="1" max="120" value="5" onchange="setDefaultMinutes(this.value)"
                   class="ctrl-input" style="width:60px; text-align:center;" title="Durasi presentasi (menit)">
            <span style="font-size:11px; color:var(--muted); font-weight:700;">menit</span>
        </div>

        <div class="ctrl-group">
            <label class="toggle-chip" title="Langsung tampilkan slide Canva begitu nama terpilih">
                <input type="checkbox" id="chkAutoOpen" checked onchange="savePrefs()">
                <span>⚡ Langsung Buka Canva</span>
            </label>
            <label class="toggle-chip" title="Mulai hitung mundur timer otomatis saat slide terbuka">
                <input type="checkbox" id="chkAutoTimer" checked onchange="savePrefs()">
                <span>⏱️ Auto-Mulai Timer</span>
            </label>
            <label class="toggle-chip">
                <input type="checkbox" id="chkSound" checked onchange="savePrefs()">
                <span>🔊 Suara</span>
            </label>
            <button type="button" id="btnResetAllSpinner" onclick="resetAllSpinnerTurns()" class="btn btn-rose"
                    title="Reset daftar penampil untuk mode test/ulang tanpa menghapus file KPI pegawai">
                🔄 Reset Penampil (Test)
            </button>
        </div>
    </div>

    <div class="stage-grid">
        <!-- Roda Putar -->
        <div class="wheel-card">
            <div class="wheel-wrap">
                <canvas id="wheelCanvas"></canvas>
                <div class="wheel-pointer" aria-hidden="true"></div>
                <button type="button" id="btnCenterSpin" onclick="spinWheel()" class="wheel-center-btn">PUTAR!</button>
            </div>
            <div style="margin-top:16px; display:flex; flex-wrap:wrap; gap:10px; justify-content:center;">
                <button type="button" id="btnMainSpin" onclick="spinWheel()" class="btn btn-primary" style="padding:11px 26px; font-size:14px;">
                    🎡 PUTAR UNDIAN PENAMPIL
                </button>
            </div>
            <p class="wheel-hint">
                Nama yang sudah tampil otomatis ditandai tersimpan sehingga tidak terundi ulang. Klik <strong>Reset Penampil (Test)</strong> jika ingin mengulang semua dari awal.
            </p>

            <div id="wheelEmptyBox" class="wheel-empty hidden">
                <div style="font-size:36px;">🎉</div>
                <div id="wheelEmptyTitle" style="font-size:16px; font-weight:800;">Semua peserta pada filter ini sudah tampil!</div>
                <div id="wheelEmptySub" style="font-size:12.5px; color:var(--muted); max-width:380px;">
                    Anda dapat menekan tombol Reset Penampil di bawah untuk menguji ulang atau memulai putaran baru.
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:8px; justify-content:center; margin-top:6px;">
                    <button type="button" onclick="resetAllSpinnerTurns()" class="btn btn-rose">🔄 Reset Penampil (Test)</button>
                    <button type="button" onclick="switchToAllFilter()" class="btn">👥 Tampilkan Semua Pegawai</button>
                </div>
            </div>
        </div>

        <!-- Daftar Belum Tampil & Sudah Tampil -->
        <div class="side-card">
            <div class="side-tabs">
                <button type="button" id="tabBtnPending" onclick="switchSideTab('pending')" class="side-tab active">
                    🎯 Belum Tampil (<span id="cntPendingTab">0</span>)
                </button>
                <button type="button" id="tabBtnPicked" onclick="switchSideTab('picked')" class="side-tab">
                    ✅ Sudah Tampil (<span id="cntPickedTab">0</span>)
                </button>
            </div>
            <div id="listPending" class="side-list"></div>
            <div id="listPicked" class="side-list hidden"></div>
        </div>
    </div>
</div>

<!-- ==================== OVERLAY PEMENANG UNDIAN ==================== -->
<div id="winnerOverlay" class="winner-overlay hidden">
    <div class="winner-card">
        <div id="winOrderBadge" class="winner-order">PENAMPIL KE-#1</div>
        <div id="winName" class="winner-name">-</div>
        <div id="winMeta" class="winner-meta">-</div>
        <div id="winSourceRow" style="margin-top:12px; display:flex; justify-content:center; gap:8px; flex-wrap:wrap;"></div>
        <div id="winAutoMsg" class="winner-auto-msg hidden"></div>
        <div class="winner-actions">
            <button type="button" onclick="confirmOpenWinnerStage()" class="btn btn-emerald" style="padding:10px 20px; font-size:13px;">
                ▶ Buka Slide Canva &amp; Timer Sekarang
            </button>
            <button type="button" onclick="cancelWinnerOverlay()" class="btn">Tutup</button>
        </div>
    </div>
</div>

<!-- ==================== VIEW 2: STAGE SLIDE CANVA + TIMER DALAM WEB ==================== -->
<div id="viewStage" class="stage-shell hidden">
    <!-- Top HUD Bar (bisa disembunyikan ke Mode Melayang 100% Slide) -->
    <div id="stageHud" class="stage-hud">
        <div class="presenter-box">
            <div id="hudPresenterNum" class="presenter-num">#1</div>
            <div style="min-width:0;">
                <div id="hudPresenterName" class="presenter-name">-</div>
                <div id="hudPresenterMeta" class="presenter-sub">-</div>
            </div>
            <div id="hudDocTabs" style="display:flex; gap:5px; margin-left:6px;"></div>
        </div>

        <div id="hudTimerBox" class="hud-timer-box">
            <div>
                <div id="hudTimerLabel" class="timer-status-lbl">SISA WAKTU TAMPIL</div>
                <div id="hudTimerDisplay" class="timer-digits">05:00</div>
            </div>
            <button type="button" id="btnToggleMode" onclick="toggleTimerCountMode()" class="btn btn-xs" title="Ganti mode Hitung Mundur / Stopwatch">⏱️ Mundur</button>
        </div>

        <div class="stage-controls">
            <button type="button" id="btnTimerPlayPause" onclick="toggleTimerPlayPause()" class="btn btn-xs btn-emerald">⏸ Jeda</button>
            <button type="button" onclick="resetStageTimer()" class="btn btn-xs" title="Reset timer presentasi">↺ Reset</button>
            <button type="button" onclick="adjustStageSeconds(-60)" class="btn btn-xs">-1m</button>
            <button type="button" onclick="adjustStageSeconds(60)" class="btn btn-xs">+1m</button>
            <button type="button" onclick="reloadStageIframe()" class="btn btn-xs" title="Muat ulang slide Canva / PDF">🔄 Muat Ulang</button>
            <a id="btnOpenRawNewTab" href="#" target="_blank" rel="noopener" class="btn btn-xs" title="Buka link asli di tab baru">↗ Tab Baru</a>
            <button type="button" id="btnOpenPip" onclick="openPipTimerWindow()" class="btn btn-xs btn-primary" title="Munculkan jendela kecil Timer Mengambang (Always-on-Top) saat presentasi di tab Canva">🪟 Timer PiP</button>
            <button type="button" onclick="setFloatingTimerMode(true)" class="btn btn-xs btn-amber" title="Sembunyikan toolbar agar Canva tampil 100% layar penuh dengan timer melayang">🖼️ Mode Melayang</button>
            <button type="button" onclick="finishStageAndBackToWheel()" class="btn btn-xs btn-primary">🎡 Selesai &amp; Putar Lagi</button>
        </div>

        <div class="stage-progress-track">
            <div id="hudProgressFill" class="stage-progress-fill"></div>
        </div>
    </div>

    <!-- Banner Pemberitahuan jika Iframe Diblokir / Auto Fallback PDF -->
    <div id="stageEmbedNotice" class="stage-notice hidden">
        <div style="display:flex; align-items:center; gap:8px; min-width:0;">
            <span style="font-size:16px;">⚠️</span>
            <span id="stageEmbedNoticeText">Link Canva belum mengizinkan tampilan iframe langsung.</span>
        </div>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
            <button type="button" onclick="openCanvaWithPipTimer()" class="btn btn-xs btn-emerald">🎨 Buka Canva + 🪟 Timer Mengambang ↗</button>
            <button type="button" onclick="forceLoadCanvaIframe()" class="btn btn-xs">Coba Tetap Muat Iframe</button>
        </div>
    </div>

    <!-- Floating Draggable Timer Overlay (tampil di atas Canva saat Mode Melayang) -->
    <div id="floatingTimer" class="floating-timer hidden">
        <div id="floatingTimerDrag" class="ft-drag">
            <span id="ftPresenterTitle">⋮⋮ #1 Penampil</span>
            <span id="ftStatusBadge">BERJALAN</span>
        </div>
        <div class="ft-time-row">
            <div id="ftTimerDisplay" class="ft-digits">05:00</div>
            <div style="text-align:right; font-size:10px; color:#cbd5e1;">
                <div id="ftModeText">Hitung Mundur</div>
                <div>Geser kotak ini</div>
            </div>
        </div>
        <div class="ft-actions">
            <button type="button" id="ftBtnPlayPause" onclick="toggleTimerPlayPause()" class="ft-btn">⏸</button>
            <button type="button" onclick="resetStageTimer()" class="ft-btn" title="Reset Timer">↺</button>
            <button type="button" onclick="adjustStageSeconds(60)" class="ft-btn" title="Tambah 1 Menit">+1m</button>
            <button type="button" onclick="setFloatingTimerMode(false)" class="ft-btn" title="Tampilkan Toolbar Atas">Toolbar</button>
            <button type="button" onclick="finishStageAndBackToWheel()" class="ft-btn ft-btn-wide" style="grid-column: span 4; margin-top:2px;">🎡 Selesai &amp; Putar Lagi</button>
        </div>
    </div>

    <!-- Viewport Canva / PDF -->
    <div class="stage-viewport">
        <div id="stageLoading" class="stage-loading hidden">
            <div class="spin-ring"></div>
            <span id="stageLoadingText">Membuka slide Canva presentasi...</span>
        </div>
        <iframe id="stageIframe" onload="hideStageLoading()" src="about:blank"
                allow="fullscreen; autoplay; clipboard-write" allowfullscreen title="Slide Presentasi KPI"></iframe>
        <div id="stageFallback" class="stage-fallback hidden">
            <div style="font-size:44px;">📂</div>
            <div id="stageFallbackTitle" style="font-size:18px; font-weight:800;">Pegawai ini belum melampirkan Link Canva atau PDF</div>
            <div id="stageFallbackDesc" style="font-size:13px; color:#94a3b8; max-width:460px;">
                Timer presentasi di atas tetap berjalan untuk memantau waktu tampil peserta.
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap; justify-content:center;">
                <button type="button" id="stageFallbackCanvaPipBtn" onclick="openCanvaWithPipTimer()" class="btn btn-primary hidden">🎨 Buka Canva + 🪟 Timer Mengambang ↗</button>
                <a id="stageFallbackNewTab" href="#" target="_blank" rel="noopener" class="btn hidden">↗ Buka Link di Tab Baru</a>
                <button type="button" onclick="finishStageAndBackToWheel()" class="btn btn-emerald">🎡 Selesai &amp; Kembali ke Roda Putar</button>
            </div>
        </div>
    </div>

    <!-- Slim Bottom Helper Strip -->
    <div id="stageBottomHelp" class="stage-bottom-help hidden">
        <span>💡 Jika layar Canva tampil ikon abu-abu / diblokir Canva (karena desain belum di-set <em>Bagikan → Sematkan/Embed</em>), gunakan tombol di samping:</span>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
            <button type="button" id="btnBottomCanvaPip" onclick="openCanvaWithPipTimer()" class="btn btn-xs btn-emerald hidden">🎨 Buka Canva + 🪟 Timer Mengambang ↗</button>
            <button type="button" id="btnBottomSwitchPdf" onclick="switchStageDoc('pdf')" class="btn btn-xs btn-rose hidden">📄 Beralih ke PDF</button>
        </div>
    </div>
</div>

<script>
const KPI_FOLDER_ID = <?= $folderId ?>;
const KPI_CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
const KPI_PICK_URL = <?= json_encode($pickUrl) ?>;
const KPI_RESET_URL = <?= json_encode($resetUrl) ?>;
const KPI_DUR_URL = <?= json_encode($durUrl) ?>;
const KPI_RESOLVE_URL = <?= json_encode($resolveUrl) ?>;
const INITIAL_PARTICIPANTS = <?= $participantsJson ?>;
const AVAILABLE_UNITS = <?= $unitsJson ?>;

const SLICE_PALETTE = [
    '#6366f1', '#ec4899', '#0ea5e9', '#10b981',
    '#f59e0b', '#8b5cf6', '#ef4444', '#14b8a6',
    '#3b82f6', '#f97316', '#84cc16', '#d946ef'
];

const PREFS_KEY = 'kpi_spinner_prefs_v1';
let participants = Array.isArray(INITIAL_PARTICIPANTS) ? INITIAL_PARTICIPANTS.map(p => ({ ...p })) : [];

const state = {
    eligibleMode: 'has_link',
    unitFilter: '',
    defaultMinutes: 5,
    autoOpen: true,
    autoStartTimer: true,
    soundOn: true,
    isSpinning: false,
    wheelAngle: 0,
    lastTickWedge: -1,
    sideTab: 'pending',
    winner: null,
    winnerTimer: null,
    stage: {
        presenter: null,
        docMode: 'canva',
        countMode: 'countdown', // 'countdown' | 'stopwatch'
        totalSeconds: 300,
        remainingSeconds: 300,
        elapsedSeconds: 0,
        running: false,
        intervalId: null,
        loadTimer: null,
        warnedMinute: false,
        alarmedZero: false,
        floatingMode: false,
        loadSeq: 0,
        pipWin: null
    }
};

let audioCtx = null;
function ensureAudio() {
    if (!state.soundOn) return null;
    try {
        if (!audioCtx) {
            const AC = window.AudioContext || window.webkitAudioContext;
            if (AC) audioCtx = new AC();
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
        return audioCtx;
    } catch (e) {
        return null;
    }
}

function playTone(freq, dur, type = 'sine', vol = 0.08, delay = 0) {
    const ctx = ensureAudio();
    if (!ctx) return;
    try {
        const t0 = ctx.currentTime + delay;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, t0);
        gain.gain.setValueAtTime(vol, t0);
        gain.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(t0);
        osc.stop(t0 + dur + 0.02);
    } catch (e) {}
}

function playSpinTick() { playTone(760, 0.032, 'triangle', 0.06); }
function playWinnerFanfare() {
    playTone(523.25, 0.14, 'triangle', 0.11, 0.00);
    playTone(659.25, 0.14, 'triangle', 0.11, 0.10);
    playTone(783.99, 0.16, 'triangle', 0.12, 0.20);
    playTone(1046.5, 0.36, 'triangle', 0.13, 0.32);
}
function playWarningChime() {
    playTone(660, 0.16, 'sine', 0.12, 0.00);
    playTone(880, 0.22, 'sine', 0.12, 0.16);
}
function playTimeUpAlarm() {
    playTone(880, 0.18, 'square', 0.09, 0.00);
    playTone(880, 0.18, 'square', 0.09, 0.24);
    playTone(987.77, 0.35, 'square', 0.10, 0.48);
}

function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function formatMMSS(sec) {
    const neg = sec < 0;
    const abs = Math.abs(Math.floor(sec));
    const m = Math.floor(abs / 60);
    const s = abs % 60;
    return (neg ? '+' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
}

function formatDurationReadable(sec) {
    if (sec === null || sec === undefined) return '';
    const abs = Math.max(0, Math.floor(Number(sec)));
    const m = Math.floor(abs / 60);
    const s = abs % 60;
    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
}

function loadPrefs() {
    try {
        const raw = localStorage.getItem(PREFS_KEY);
        if (raw) {
            const p = JSON.parse(raw);
            if (typeof p.defaultMinutes === 'number' && p.defaultMinutes >= 1 && p.defaultMinutes <= 120) {
                state.defaultMinutes = p.defaultMinutes;
            }
            if (typeof p.autoOpen === 'boolean') state.autoOpen = p.autoOpen;
            if (typeof p.autoStartTimer === 'boolean') state.autoStartTimer = p.autoStartTimer;
            if (typeof p.soundOn === 'boolean') state.soundOn = p.soundOn;
        }
    } catch (e) {}
    document.getElementById('chkAutoOpen').checked = state.autoOpen;
    document.getElementById('chkAutoTimer').checked = state.autoStartTimer;
    document.getElementById('chkSound').checked = state.soundOn;
    setDefaultMinutes(state.defaultMinutes, false);
}

function savePrefs() {
    state.autoOpen = document.getElementById('chkAutoOpen').checked;
    state.autoStartTimer = document.getElementById('chkAutoTimer').checked;
    state.soundOn = document.getElementById('chkSound').checked;
    try {
        localStorage.setItem(PREFS_KEY, JSON.stringify({
            defaultMinutes: state.defaultMinutes,
            autoOpen: state.autoOpen,
            autoStartTimer: state.autoStartTimer,
            soundOn: state.soundOn
        }));
    } catch (e) {}
}

function setDefaultMinutes(val, persist = true) {
    const mins = Math.max(1, Math.min(120, parseInt(val, 10) || 5));
    state.defaultMinutes = mins;
    const inp = document.getElementById('inpCustomMinutes');
    if (inp) inp.value = mins;
    document.querySelectorAll('#durationPresets .preset-btn').forEach(btn => {
        btn.classList.toggle('active', Number(btn.dataset.min) === mins);
    });
    if (persist) savePrefs();
}

function matchesFilter(p) {
    if (state.unitFilter && p.unit !== state.unitFilter) return false;
    if (state.eligibleMode === 'has_link') return !!p.has_link;
    if (state.eligibleMode === 'approved') return p.status === 'disetujui';
    if (state.eligibleMode === 'submitted') return p.status !== 'belum' || !!p.has_link || !!p.pdf_url;
    return true;
}

function getFilteredList() {
    return participants.filter(matchesFilter);
}
function getPendingList() {
    return getFilteredList().filter(p => !p.already_picked);
}
function getPickedList() {
    return participants
        .filter(p => !!p.already_picked)
        .sort((a, b) => Number(a.urutan || 9999) - Number(b.urutan || 9999));
}

function initFilters() {
    const unitSel = document.getElementById('selUnitFilter');
    if (AVAILABLE_UNITS.length > 1) {
        unitSel.classList.remove('hidden');
        AVAILABLE_UNITS.forEach(u => {
            const opt = document.createElement('option');
            opt.value = u;
            opt.textContent = 'Unit: ' + u;
            unitSel.appendChild(opt);
        });
    }
    const modeSel = document.getElementById('selEligibleMode');
    const hasLinkCnt = participants.filter(p => !!p.has_link).length;
    const subCnt = participants.filter(p => p.status !== 'belum' || !!p.has_link || !!p.pdf_url).length;
    if (hasLinkCnt > 0) {
        state.eligibleMode = 'has_link';
    } else if (subCnt > 0) {
        state.eligibleMode = 'submitted';
    } else {
        state.eligibleMode = 'all';
    }
    modeSel.value = state.eligibleMode;
}

function onFilterChanged() {
    state.eligibleMode = document.getElementById('selEligibleMode').value;
    state.unitFilter = document.getElementById('selUnitFilter').value || '';
    refreshAllViews();
}

function switchToAllFilter() {
    state.eligibleMode = 'all';
    state.unitFilter = '';
    document.getElementById('selEligibleMode').value = 'all';
    document.getElementById('selUnitFilter').value = '';
    refreshAllViews();
}

function switchSideTab(tab) {
    state.sideTab = tab;
    document.getElementById('tabBtnPending').classList.toggle('active', tab === 'pending');
    document.getElementById('tabBtnPicked').classList.toggle('active', tab === 'picked');
    document.getElementById('listPending').classList.toggle('hidden', tab !== 'pending');
    document.getElementById('listPicked').classList.toggle('hidden', tab !== 'picked');
}

function refreshAllViews() {
    const pending = getPendingList();
    const picked = getPickedList();
    const filtered = getFilteredList();

    document.getElementById('statRemaining').textContent = pending.length;
    document.getElementById('statPicked').textContent = picked.length;
    document.getElementById('statTotal').textContent = filtered.length;
    document.getElementById('cntPendingTab').textContent = pending.length;
    document.getElementById('cntPickedTab').textContent = picked.length;

    const btnCenter = document.getElementById('btnCenterSpin');
    const btnMain = document.getElementById('btnMainSpin');
    const canSpin = !state.isSpinning && pending.length > 0;
    btnCenter.disabled = !canSpin;
    btnMain.disabled = !canSpin;

    const emptyBox = document.getElementById('wheelEmptyBox');
    if (pending.length === 0) {
        emptyBox.classList.remove('hidden');
        if (filtered.length === 0) {
            document.getElementById('wheelEmptyTitle').textContent = 'Belum ada peserta yang cocok dengan filter ini';
            document.getElementById('wheelEmptySub').textContent = 'Ubah filter ke "Semua Pegawai di Folder" atau tunggu pegawai mengumpulkan link Canva KPI.';
        } else {
            document.getElementById('wheelEmptyTitle').textContent = 'Semua peserta pada filter ini sudah tampil!';
            document.getElementById('wheelEmptySub').textContent = 'Klik "Reset Penampil (Test)" jika ingin mengulang giliran undian lagi.';
        }
    } else {
        emptyBox.classList.add('hidden');
    }

    renderSideLists(pending, picked);
    drawWheel(pending);
}

function renderSideLists(pending, picked) {
    const elPending = document.getElementById('listPending');
    const elPicked = document.getElementById('listPicked');

    if (pending.length === 0) {
        elPending.innerHTML = '<div style="padding:26px 12px; text-align:center; color:#64748b; font-size:12px;">Tidak ada peserta tersisa pada filter ini.</div>';
    } else {
        elPending.innerHTML = pending.map((p, idx) => `
            <div class="roster-item">
                <div style="min-width:0;">
                    <div class="roster-name">${idx + 1}. ${escHtml(p.nama)}</div>
                    <div class="roster-meta">
                        <span class="badge-mini b-unit">${escHtml(p.unit)}</span>
                        ${p.is_canva ? '<span class="badge-mini b-canva">🎨 Canva</span>' : (p.has_link ? '<span class="badge-mini b-canva">🔗 Link</span>' : '')}
                        ${p.pdf_url ? '<span class="badge-mini b-pdf">📄 PDF</span>' : ''}
                        ${(!p.has_link && !p.pdf_url) ? '<span class="badge-mini b-warn">Belum lampiran</span>' : ''}
                    </div>
                </div>
                <button type="button" onclick="manualPickPresenter(${Number(p.pegawai_id)})" class="btn btn-xs btn-primary" title="Pilih & buka slide sekarang">▶ Tampil</button>
            </div>
        `).join('');
    }

    if (picked.length === 0) {
        elPicked.innerHTML = '<div style="padding:26px 12px; text-align:center; color:#64748b; font-size:12px;">Belum ada penampil yang terpilih. Putar roda untuk memulai!</div>';
    } else {
        elPicked.innerHTML = picked.map(p => `
            <div class="roster-item">
                <div style="min-width:0;">
                    <div class="roster-name"><span style="color:#facc15;">#${Number(p.urutan || 0)}</span> ${escHtml(p.nama)}</div>
                    <div class="roster-meta">
                        <span class="badge-mini b-unit">${escHtml(p.unit)}</span>
                        ${p.durasi_detik !== null ? `<span class="badge-mini b-canva">⏱️ ${formatDurationReadable(p.durasi_detik)}</span>` : ''}
                        ${p.is_canva ? '<span class="badge-mini b-canva">🎨 Canva</span>' : ''}
                    </div>
                </div>
                <div style="display:flex; gap:5px; flex-shrink:0;">
                    <button type="button" onclick="openStageForPegawai(${Number(p.pegawai_id)})" class="btn btn-xs btn-emerald" title="Buka kembali slide Canva & timer">▶ Slide</button>
                    <button type="button" onclick="resetSinglePresenter(${Number(p.pegawai_id)})" class="btn btn-xs btn-rose" title="Kembalikan ke daftar belum tampil">↩</button>
                </div>
            </div>
        `).join('');
    }
}

function drawWheel(pending) {
    const canvas = document.getElementById('wheelCanvas');
    if (!canvas) return;
    const rect = canvas.getBoundingClientRect();
    const size = Math.max(300, Math.round(rect.width || 460));
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = size * dpr;
    canvas.height = size * dpr;

    const ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, size, size);

    const cx = size / 2;
    const cy = size / 2;
    const radius = size / 2 - 14;

    // Outer decorative rim
    ctx.beginPath();
    ctx.arc(cx, cy, radius + 10, 0, Math.PI * 2);
    ctx.fillStyle = '#0f172a';
    ctx.fill();
    ctx.lineWidth = 4;
    ctx.strokeStyle = 'rgba(167, 139, 250, 0.55)';
    ctx.stroke();

    const n = pending.length;
    if (n === 0) {
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.fillStyle = '#1e293b';
        ctx.fill();
        return;
    }

    const arc = (Math.PI * 2) / n;
    for (let i = 0; i < n; i++) {
        const a0 = state.wheelAngle + i * arc;
        const a1 = a0 + arc;
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, radius, a0, a1);
        ctx.closePath();
        ctx.fillStyle = SLICE_PALETTE[i % SLICE_PALETTE.length];
        ctx.fill();
        ctx.lineWidth = 2;
        ctx.strokeStyle = 'rgba(15, 23, 42, 0.65)';
        ctx.stroke();

        // Text inside slice
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(a0 + arc / 2);
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#ffffff';
        const fontSize = n > 24 ? 10 : (n > 14 ? 11.5 : 13.5);
        ctx.font = `800 ${fontSize}px -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`;
        ctx.shadowColor = 'rgba(0,0,0,0.45)';
        ctx.shadowBlur = 3;

        let label = String(pending[i].nama || '');
        const maxChars = n > 22 ? 14 : 20;
        if (label.length > maxChars) label = label.slice(0, maxChars - 1) + '…';
        ctx.fillText(label, radius - 14, 0);
        ctx.restore();
    }

    // Rim pegs
    for (let i = 0; i < n; i++) {
        const a = state.wheelAngle + i * arc;
        const px = cx + Math.cos(a) * (radius + 4);
        const py = cy + Math.sin(a) * (radius + 4);
        ctx.beginPath();
        ctx.arc(px, py, 3.2, 0, Math.PI * 2);
        ctx.fillStyle = i % 2 === 0 ? '#fde047' : '#ffffff';
        ctx.fill();
    }
}

function getWedgeIndexAtPointer(angle, count) {
    const arc = (Math.PI * 2) / count;
    // Pointer is at angle 0 (right 3 o'clock). Find which slice covers angle 0.
    const norm = ((-angle) % (Math.PI * 2) + Math.PI * 2) % (Math.PI * 2);
    return Math.floor(norm / arc) % count;
}

async function postJson(url, data) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': KPI_CSRF_TOKEN,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ ...data, csrf_token: KPI_CSRF_TOKEN })
    });
    const json = await res.json().catch(() => ({ ok: false, message: 'Respons server tidak valid.' }));
    if (!res.ok || !json.ok) {
        throw new Error(json.message || 'Gagal menghubungi server.');
    }
    return json;
}

function spinWheel() {
    if (state.isSpinning) return;
    const pending = getPendingList();
    if (pending.length === 0) return;

    ensureAudio();
    state.isSpinning = true;
    document.getElementById('btnCenterSpin').disabled = true;
    document.getElementById('btnMainSpin').disabled = true;

    const startAngle = state.wheelAngle;
    const n = pending.length;
    const chosenIdx = Math.floor(Math.random() * n);
    const arc = (Math.PI * 2) / n;
    // Land near the center (jittered ±30%) of chosenIdx at angle 0
    const jitter = (Math.random() - 0.5) * arc * 0.6;
    const desiredFinalMod = (-(chosenIdx + 0.5) * arc + jitter);
    const extraSpins = (6 + Math.floor(Math.random() * 3)) * Math.PI * 2;
    const curMod = ((startAngle % (Math.PI * 2)) + Math.PI * 2) % (Math.PI * 2);
    const targetMod = ((desiredFinalMod % (Math.PI * 2)) + Math.PI * 2) % (Math.PI * 2);
    let deltaMod = targetMod - curMod;
    if (deltaMod < 0) deltaMod += Math.PI * 2;
    const totalDelta = extraSpins + deltaMod;

    const durationMs = 4800;
    const tStart = performance.now();
    state.lastTickWedge = getWedgeIndexAtPointer(state.wheelAngle, n);

    function frame(now) {
        const t = Math.min(1, (now - tStart) / durationMs);
        const eased = 1 - Math.pow(1 - t, 3.2);
        state.wheelAngle = startAngle + totalDelta * eased;
        drawWheel(pending);

        const curWedge = getWedgeIndexAtPointer(state.wheelAngle, n);
        if (curWedge !== state.lastTickWedge) {
            state.lastTickWedge = curWedge;
            playSpinTick();
        }

        if (t < 1) {
            requestAnimationFrame(frame);
        } else {
            state.isSpinning = false;
            const winIdx = getWedgeIndexAtPointer(state.wheelAngle, n);
            const pickedPerson = pending[winIdx] || pending[0];
            handleWinnerSelected(pickedPerson);
        }
    }
    requestAnimationFrame(frame);
}

async function handleWinnerSelected(person) {
    if (!person) {
        refreshAllViews();
        return;
    }
    try {
        const res = await postJson(KPI_PICK_URL, { pegawai_id: person.pegawai_id });
        const turn = res.turn || {};
        person.already_picked = true;
        person.urutan = Number(turn.urutan || (getPickedList().length + 1));
        person.picked_at = turn.picked_at || '';
    } catch (e) {
        person.already_picked = true;
        person.urutan = getPickedList().length + 1;
        console.warn('Mark spinner fail:', e);
    }

    refreshAllViews();
    playWinnerFanfare();
    launchConfetti();
    showWinnerOverlay(person);
}

async function manualPickPresenter(pegawaiId) {
    const person = participants.find(p => Number(p.pegawai_id) === Number(pegawaiId));
    if (!person) return;
    if (!person.already_picked) {
        try {
            const res = await postJson(KPI_PICK_URL, { pegawai_id: person.pegawai_id });
            person.already_picked = true;
            person.urutan = Number((res.turn && res.turn.urutan) || (getPickedList().length + 1));
        } catch (e) {
            person.already_picked = true;
            person.urutan = getPickedList().length + 1;
        }
        refreshAllViews();
    }
    openStageForPegawai(person.pegawai_id);
}

function showWinnerOverlay(person) {
    state.winner = person;
    if (state.winnerTimer) {
        clearTimeout(state.winnerTimer);
        state.winnerTimer = null;
    }
    document.getElementById('winOrderBadge').textContent = `PENAMPIL KE-#${person.urutan || 1}`;
    document.getElementById('winName').textContent = person.nama || '-';
    document.getElementById('winMeta').textContent = `${person.unit || '-'} • ${person.jabatan || '-'}`;

    const srcRow = document.getElementById('winSourceRow');
    srcRow.innerHTML = [
        person.has_link ? `<span class="badge-mini b-canva" style="font-size:12px; padding:4px 10px;">${person.is_canva ? '🎨 Slide Canva Tersedia' : '🔗 Link Dokumen Tersedia'}</span>` : '',
        person.pdf_url ? '<span class="badge-mini b-pdf" style="font-size:12px; padding:4px 10px;">📄 File PDF Tersedia</span>' : '',
        (!person.has_link && !person.pdf_url) ? '<span class="badge-mini b-warn" style="font-size:12px; padding:4px 10px;">⚠️ Belum ada lampiran Canva/PDF</span>' : ''
    ].join('');

    const autoMsg = document.getElementById('winAutoMsg');
    if (state.autoOpen) {
        autoMsg.classList.remove('hidden');
        autoMsg.textContent = person.has_link
            ? '⚡ Langsung membuka slide Canva & timer presentasi di web...'
            : '⚡ Langsung membuka panggung presentasi & timer tampil...';
        state.winnerTimer = setTimeout(() => {
            confirmOpenWinnerStage();
        }, 1600);
    } else {
        autoMsg.classList.add('hidden');
    }

    document.getElementById('winnerOverlay').classList.remove('hidden');
}

function cancelWinnerOverlay() {
    if (state.winnerTimer) {
        clearTimeout(state.winnerTimer);
        state.winnerTimer = null;
    }
    document.getElementById('winnerOverlay').classList.add('hidden');
}

function confirmOpenWinnerStage() {
    const p = state.winner;
    cancelWinnerOverlay();
    if (p) openStageForPegawai(p.pegawai_id);
}

async function resetSinglePresenter(pegawaiId) {
    const p = participants.find(x => Number(x.pegawai_id) === Number(pegawaiId));
    if (!p) return;
    try {
        await postJson(KPI_RESET_URL, { pegawai_id: pegawaiId });
        p.already_picked = false;
        p.urutan = null;
        p.durasi_detik = null;
        p.picked_at = null;
        refreshAllViews();
    } catch (e) {
        alert(e.message || 'Gagal mereset penampil.');
    }
}

async function resetAllSpinnerTurns() {
    const pickedCnt = getPickedList().length;
    if (pickedCnt > 0 && !confirm(`Reset seluruh urutan ${pickedCnt} penampil agar bisa diundi ulang?\n(Aman: file Canva/PDF KPI pegawai TIDAK akan terhapus)`)) {
        return;
    }
    try {
        await postJson(KPI_RESET_URL, {});
        participants.forEach(p => {
            p.already_picked = false;
            p.urutan = null;
            p.durasi_detik = null;
            p.picked_at = null;
        });
        state.wheelAngle = 0;
        refreshAllViews();
    } catch (e) {
        alert(e.message || 'Gagal mereset penampil.');
    }
}

/* ================= VIEW 2: STAGE CANVA + TIMER ================= */
function openStageForPegawai(pegawaiId) {
    const person = participants.find(p => Number(p.pegawai_id) === Number(pegawaiId));
    if (!person) return;

    stopStageTimerInterval();
    state.stage.presenter = person;
    state.stage.docMode = person.has_link ? 'canva' : (person.pdf_url ? 'pdf' : 'none');
    state.stage.countMode = 'countdown';
    state.stage.totalSeconds = state.defaultMinutes * 60;
    state.stage.remainingSeconds = state.stage.totalSeconds;
    state.stage.elapsedSeconds = 0;
    state.stage.warnedMinute = false;
    state.stage.alarmedZero = false;
    state.stage.running = false;

    document.getElementById('hudPresenterNum').textContent = `#${person.urutan || 1}`;
    document.getElementById('hudPresenterName').textContent = person.nama || '-';
    document.getElementById('hudPresenterMeta').textContent = `${person.unit || '-'} • ${person.jabatan || '-'}`;
    document.getElementById('ftPresenterTitle').textContent = `⋮⋮ #${person.urutan || 1} ${person.nama || ''}`;

    const docTabs = document.getElementById('hudDocTabs');
    docTabs.innerHTML = '';
    if (person.has_link && person.pdf_url) {
        docTabs.innerHTML = `
            <button type="button" id="stTabCanva" onclick="switchStageDoc('canva')" class="btn btn-xs btn-primary">${person.is_canva ? '🎨 Canva' : '🔗 Link'}</button>
            <button type="button" id="stTabPdf" onclick="switchStageDoc('pdf')" class="btn btn-xs">📄 PDF</button>
        `;
    }

    document.getElementById('viewWheel').classList.add('hidden');
    document.getElementById('viewStage').classList.remove('hidden');
    setFloatingTimerMode(false);
    loadStageDocument();
    updateStageTimerUI();

    if (state.autoStartTimer) {
        startStageTimer();
    }
}

function hideStageLoading() {
    if (state.stage.loadTimer) {
        clearTimeout(state.stage.loadTimer);
        state.stage.loadTimer = null;
    }
    document.getElementById('stageLoading').classList.add('hidden');
}

function updateBottomHelpStrip(person) {
    const strip = document.getElementById('stageBottomHelp');
    const pipBtn = document.getElementById('btnBottomCanvaPip');
    const pdfBtn = document.getElementById('btnBottomSwitchPdf');
    if (!strip) return;

    const showStrip = !!person && !state.stage.floatingMode && state.stage.docMode === 'canva' && !!person.has_link;
    strip.classList.toggle('hidden', !showStrip);
    if (pipBtn) pipBtn.classList.toggle('hidden', !person || !person.has_link);
    if (pdfBtn) pdfBtn.classList.toggle('hidden', !person || !person.pdf_url);
}

function showEmbedNotice(reasonText) {
    const box = document.getElementById('stageEmbedNotice');
    const txt = document.getElementById('stageEmbedNoticeText');
    if (!box || !txt) return;
    txt.textContent = reasonText || 'Link ini belum mengizinkan embed iframe langsung.';
    box.classList.remove('hidden');
}

function hideEmbedNotice() {
    const box = document.getElementById('stageEmbedNotice');
    if (box) box.classList.add('hidden');
}

async function ensureResolvedLink(person) {
    if (!person || !person.has_link) return null;
    if (person._resolvedInfo) return person._resolvedInfo;
    try {
        const res = await postJson(KPI_RESOLVE_URL, { pegawai_id: person.pegawai_id });
        const info = res.info || null;
        if (info) {
            person._resolvedInfo = info;
            if (info.embed_url) person.canva_embed_url = info.embed_url;
            person.is_canva = !!info.is_canva;
            const tCanva = document.getElementById('stTabCanva');
            if (tCanva) tCanva.textContent = person.is_canva ? '🎨 Canva' : '🔗 Link';
        }
        return info;
    } catch (e) {
        return null;
    }
}

function forceLoadCanvaIframe() {
    const p = state.stage.presenter;
    if (!p || !p.has_link) return;
    hideEmbedNotice();
    state.stage.docMode = 'canva';
    const tCanva = document.getElementById('stTabCanva');
    const tPdf = document.getElementById('stTabPdf');
    if (tCanva) tCanva.className = 'btn btn-xs btn-primary';
    if (tPdf) tPdf.className = 'btn btn-xs';
    loadStageDocument(true);
}

function switchStageDoc(mode) {
    state.stage.docMode = mode;
    const tCanva = document.getElementById('stTabCanva');
    const tPdf = document.getElementById('stTabPdf');
    if (tCanva) tCanva.className = mode === 'canva' ? 'btn btn-xs btn-primary' : 'btn btn-xs';
    if (tPdf) tPdf.className = mode === 'pdf' ? 'btn btn-xs btn-rose' : 'btn btn-xs';
    loadStageDocument(mode === 'canva');
}

async function loadStageDocument(forceEmbed = false) {
    const p = state.stage.presenter;
    const iframe = document.getElementById('stageIframe');
    const fallback = document.getElementById('stageFallback');
    const loading = document.getElementById('stageLoading');
    const loadTxt = document.getElementById('stageLoadingText');
    const rawBtn = document.getElementById('btnOpenRawNewTab');
    const fbNewTab = document.getElementById('stageFallbackNewTab');
    const fbPipBtn = document.getElementById('stageFallbackCanvaPipBtn');
    const fbTitle = document.getElementById('stageFallbackTitle');
    const fbDesc = document.getElementById('stageFallbackDesc');

    if (!p) return;
    const seq = ++state.stage.loadSeq;

    if (!forceEmbed) {
        hideEmbedNotice();
    }

    if (state.stage.docMode === 'canva' && p.has_link && !forceEmbed) {
        fallback.classList.add('hidden');
        iframe.classList.add('hidden');
        loadTxt.textContent = 'Memeriksa & menyiapkan tautan slide presentasi...';
        loading.classList.remove('hidden');

        const info = await ensureResolvedLink(p);
        if (seq !== state.stage.loadSeq || state.stage.presenter !== p) return;

        if (info && info.embeddable === 'no') {
            showEmbedNotice(info.reason || 'Link Canva ini memblokir tampilan iframe langsung.');
            if (p.pdf_url) {
                state.stage.docMode = 'pdf';
                const tCanva = document.getElementById('stTabCanva');
                const tPdf = document.getElementById('stTabPdf');
                if (tCanva) tCanva.className = 'btn btn-xs';
                if (tPdf) tPdf.className = 'btn btn-xs btn-rose';
            } else {
                hideStageLoading();
                iframe.src = 'about:blank';
                iframe.classList.add('hidden');
                rawBtn.href = (info.resolved_url || p.file_link);
                rawBtn.classList.remove('hidden');
                fbNewTab.href = (info.resolved_url || p.file_link);
                fbNewTab.classList.remove('hidden');
                if (fbPipBtn) fbPipBtn.classList.remove('hidden');
                fbTitle.textContent = p.is_canva
                    ? 'Slide Canva belum mengizinkan tampilan iframe'
                    : 'Tautan tidak mengizinkan tampilan iframe di dalam frame';
                fbDesc.textContent = (info.reason || '') + ' Klik "Buka Canva + Timer Mengambang" agar presentasi terbuka di tab baru dengan Timer Mengambang selalu di atas layar.';
                fallback.classList.remove('hidden');
                updateBottomHelpStrip(p);
                return;
            }
        }
    }

    let embedUrl = '';
    let rawUrl = '';
    if (state.stage.docMode === 'canva' && p.has_link) {
        embedUrl = p.canva_embed_url || p.file_link;
        rawUrl = (p._resolvedInfo && p._resolvedInfo.resolved_url) ? p._resolvedInfo.resolved_url : p.file_link;
        loadTxt.textContent = p.is_canva ? 'Membuka slide presentasi Canva...' : 'Membuka dokumen KPI...';
    } else if (state.stage.docMode === 'pdf' && p.pdf_url) {
        embedUrl = p.pdf_url + '#toolbar=1&navpanes=0';
        rawUrl = p.has_link ? p.file_link : p.pdf_url;
        loadTxt.textContent = 'Membuka berkas PDF KPI...';
    }

    if (rawUrl) {
        rawBtn.href = rawUrl;
        rawBtn.classList.remove('hidden');
        fbNewTab.href = rawUrl;
        fbNewTab.classList.remove('hidden');
        if (fbPipBtn) fbPipBtn.classList.toggle('hidden', !p.has_link);
    } else {
        rawBtn.classList.add('hidden');
        fbNewTab.classList.add('hidden');
        if (fbPipBtn) fbPipBtn.classList.add('hidden');
    }

    updateBottomHelpStrip(p);

    if (!embedUrl) {
        hideStageLoading();
        iframe.src = 'about:blank';
        iframe.classList.add('hidden');
        fbTitle.textContent = 'Pegawai ini belum melampirkan Link Canva atau PDF';
        fbDesc.textContent = 'Timer presentasi di atas tetap berjalan untuk memantau waktu tampil peserta.';
        fallback.classList.remove('hidden');
        return;
    }

    fallback.classList.add('hidden');
    iframe.classList.remove('hidden');
    loading.classList.remove('hidden');
    if (state.stage.loadTimer) clearTimeout(state.stage.loadTimer);
    state.stage.loadTimer = setTimeout(hideStageLoading, 5500);
    iframe.src = embedUrl;
}

function reloadStageIframe() {
    const iframe = document.getElementById('stageIframe');
    if (!iframe) return;
    iframe.src = 'about:blank';
    setTimeout(() => loadStageDocument(state.stage.docMode === 'canva'), 100);
}

function startStageTimer() {
    if (state.stage.running) return;
    state.stage.running = true;
    stopStageTimerInterval();
    state.stage.intervalId = setInterval(() => {
        state.stage.elapsedSeconds += 1;
        if (state.stage.countMode === 'countdown') {
            state.stage.remainingSeconds -= 1;
            if (state.stage.remainingSeconds === 60 && !state.stage.warnedMinute) {
                state.stage.warnedMinute = true;
                playWarningChime();
            }
            if (state.stage.remainingSeconds === 0 && !state.stage.alarmedZero) {
                state.stage.alarmedZero = true;
                playTimeUpAlarm();
            }
        }
        updateStageTimerUI();
    }, 1000);
    updateStageTimerUI();
}

function pauseStageTimer() {
    state.stage.running = false;
    stopStageTimerInterval();
    updateStageTimerUI();
}

function toggleTimerPlayPause() {
    if (state.stage.running) pauseStageTimer();
    else startStageTimer();
}

function stopStageTimerInterval() {
    if (state.stage.intervalId) {
        clearInterval(state.stage.intervalId);
        state.stage.intervalId = null;
    }
}

function resetStageTimer() {
    state.stage.remainingSeconds = state.defaultMinutes * 60;
    state.stage.totalSeconds = state.defaultMinutes * 60;
    state.stage.elapsedSeconds = 0;
    state.stage.warnedMinute = false;
    state.stage.alarmedZero = false;
    updateStageTimerUI();
}

function adjustStageSeconds(delta) {
    if (state.stage.countMode === 'countdown') {
        state.stage.remainingSeconds += delta;
        if (state.stage.remainingSeconds > state.stage.totalSeconds) {
            state.stage.totalSeconds = state.stage.remainingSeconds;
        }
        if (state.stage.remainingSeconds > 60) state.stage.warnedMinute = false;
        if (state.stage.remainingSeconds > 0) state.stage.alarmedZero = false;
    } else {
        state.stage.elapsedSeconds = Math.max(0, state.stage.elapsedSeconds + delta);
    }
    updateStageTimerUI();
}

function toggleTimerCountMode() {
    state.stage.countMode = state.stage.countMode === 'countdown' ? 'stopwatch' : 'countdown';
    document.getElementById('btnToggleMode').textContent = state.stage.countMode === 'countdown' ? '⏱️ Mundur' : '⏱️ Naik';
    updateStageTimerUI();
}

function setFloatingTimerMode(enabled) {
    state.stage.floatingMode = !!enabled;
    document.getElementById('stageHud').classList.toggle('hidden', state.stage.floatingMode);
    document.getElementById('floatingTimer').classList.toggle('hidden', !state.stage.floatingMode);
    updateBottomHelpStrip(state.stage.presenter);
}

function closePipTimerWindow() {
    if (state.stage.pipWin && !state.stage.pipWin.closed) {
        try { state.stage.pipWin.close(); } catch (e) {}
    }
    state.stage.pipWin = null;
}

async function openPipTimerWindow() {
    const p = state.stage.presenter;
    if (state.stage.pipWin && !state.stage.pipWin.closed) {
        try { state.stage.pipWin.focus(); } catch (e) {}
        syncPipWindow();
        return;
    }

    let pip = null;
    if (window.documentPictureInPicture && typeof window.documentPictureInPicture.requestWindow === 'function') {
        try {
            pip = await window.documentPictureInPicture.requestWindow({ width: 320, height: 185 });
        } catch (e) {
            pip = null;
        }
    }
    if (!pip) {
        pip = window.open('', 'kpi_timer_pip_' + KPI_FOLDER_ID, 'width=320,height=195,menubar=no,toolbar=no,location=no,status=no,resizable=yes');
    }
    if (!pip) {
        alert('Popup Timer Mengambang diblokir browser. Aktifkan izin popup untuk menampilkan timer di atas Canva.');
        return;
    }

    state.stage.pipWin = pip;
    const doc = pip.document;
    doc.open();
    doc.write(`<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Timer Tampil KPI</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;}
        body{background:#090d1a;color:#f8fafc;padding:10px 12px;height:100vh;display:flex;flex-direction:column;justify-content:space-between;border:2px solid #38bdf8;overflow:hidden;}
        body.warn{border-color:#f59e0b;background:#271506;}
        body.over{border-color:#f43f5e;background:#2f0713;}
        .hdr{display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:11px;font-weight:800;color:#cbd5e1;}
        .name{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .badge{padding:2px 7px;border-radius:99px;font-size:9.5px;background:rgba(16,185,129,0.2);color:#6ee7b7;flex-shrink:0;}
        body.warn .badge{background:rgba(245,158,11,0.25);color:#fde047;}
        body.over .badge{background:rgba(244,63,94,0.3);color:#fda4af;}
        .digits{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:44px;font-weight:900;line-height:1;text-align:center;color:#34d399;margin:4px 0;}
        body.warn .digits{color:#fde047;}
        body.over .digits{color:#fda4af;}
        .bar-bg{height:4px;background:rgba(148,163,184,0.22);border-radius:99px;overflow:hidden;margin-bottom:6px;}
        .bar-fill{height:100%;width:100%;background:linear-gradient(90deg,#10b981,#06b6d4);transition:width 0.35s linear;}
        .btns{display:grid;grid-template-columns:repeat(4,1fr);gap:5px;}
        button{padding:6px 4px;border-radius:8px;border:1px solid rgba(148,163,184,0.3);background:#1e293b;color:#fff;font-size:11px;font-weight:800;cursor:pointer;}
        button:hover{background:#334155;}
        .done{background:#6d28d9;border-color:#a78bfa;}
    </style></head><body>
        <div class="hdr">
            <div class="name" id="pipName">#${p ? (p.urutan || 1) : 1} ${escHtml(p ? p.nama : '')}</div>
            <div class="badge" id="pipBadge">BERJALAN</div>
        </div>
        <div class="digits" id="pipDigits">05:00</div>
        <div class="bar-bg"><div class="bar-fill" id="pipBar"></div></div>
        <div class="btns">
            <button id="pipPlay">⏸ Jeda</button>
            <button id="pipReset">↺</button>
            <button id="pipPlus">+1m</button>
            <button id="pipDone" class="done">Selesai</button>
        </div>
    </body></html>`);
    doc.close();

    doc.getElementById('pipPlay').onclick = () => toggleTimerPlayPause();
    doc.getElementById('pipReset').onclick = () => resetStageTimer();
    doc.getElementById('pipPlus').onclick = () => adjustStageSeconds(60);
    doc.getElementById('pipDone').onclick = () => {
        closePipTimerWindow();
        finishStageAndBackToWheel();
        try { window.focus(); } catch (e) {}
    };
    pip.addEventListener('pagehide', () => { state.stage.pipWin = null; });
    syncPipWindow();
}

function openCanvaWithPipTimer() {
    const p = state.stage.presenter;
    if (!p) return;
    const targetUrl = (p._resolvedInfo && p._resolvedInfo.resolved_url) ? p._resolvedInfo.resolved_url : (p.file_link || p.pdf_url);
    // Panggil PiP sinkron di click event sebelum/bersamaan membuka tab Canva baru
    openPipTimerWindow();
    if (targetUrl) {
        window.open(targetUrl, '_blank', 'noopener');
    }
}

function syncPipWindow() {
    const pip = state.stage.pipWin;
    if (!pip || pip.closed) return;
    try {
        const doc = pip.document;
        const p = state.stage.presenter;
        const isCountdown = state.stage.countMode === 'countdown';
        const shownSec = isCountdown ? state.stage.remainingSeconds : state.stage.elapsedSeconds;
        const textVal = isCountdown && shownSec < 0
            ? '+' + formatMMSS(Math.abs(shownSec)).replace(/^\+/, '')
            : formatMMSS(Math.max(0, shownSec));

        const nameEl = doc.getElementById('pipName');
        const digEl = doc.getElementById('pipDigits');
        const badgeEl = doc.getElementById('pipBadge');
        const barEl = doc.getElementById('pipBar');
        const playEl = doc.getElementById('pipPlay');
        if (nameEl && p) nameEl.textContent = `#${p.urutan || 1} ${p.nama || ''}`;
        if (digEl) digEl.textContent = textVal;
        if (playEl) playEl.textContent = state.stage.running ? '⏸ Jeda' : '▶ Mulai';

        doc.body.classList.remove('warn', 'over');
        if (isCountdown) {
            if (shownSec <= 0) {
                doc.body.classList.add('over');
                if (badgeEl) badgeEl.textContent = 'WAKTU HABIS';
                if (barEl) { barEl.style.width = '100%'; barEl.style.background = '#f43f5e'; }
            } else if (shownSec <= 60) {
                doc.body.classList.add('warn');
                if (badgeEl) badgeEl.textContent = 'HAMPIR HABIS';
                const pct = Math.max(0, Math.min(100, (shownSec / Math.max(1, state.stage.totalSeconds)) * 100));
                if (barEl) { barEl.style.width = pct + '%'; barEl.style.background = '#f59e0b'; }
            } else {
                if (badgeEl) badgeEl.textContent = state.stage.running ? 'BERJALAN' : 'JEDA';
                const pct = Math.max(0, Math.min(100, (shownSec / Math.max(1, state.stage.totalSeconds)) * 100));
                if (barEl) { barEl.style.width = pct + '%'; barEl.style.background = 'linear-gradient(90deg, #10b981, #06b6d4)'; }
            }
        } else {
            if (badgeEl) badgeEl.textContent = state.stage.running ? 'STOPWATCH' : 'JEDA';
            if (barEl) { barEl.style.width = '100%'; barEl.style.background = 'linear-gradient(90deg, #6366f1, #06b6d4)'; }
        }
    } catch (e) {}
}

function updateStageTimerUI() {
    const hudBox = document.getElementById('hudTimerBox');
    const hudLbl = document.getElementById('hudTimerLabel');
    const hudDig = document.getElementById('hudTimerDisplay');
    const hudBar = document.getElementById('hudProgressFill');
    const btnPlay = document.getElementById('btnTimerPlayPause');

    const ftBox = document.getElementById('floatingTimer');
    const ftDig = document.getElementById('ftTimerDisplay');
    const ftBadge = document.getElementById('ftStatusBadge');
    const ftMode = document.getElementById('ftModeText');
    const ftPlay = document.getElementById('ftBtnPlayPause');

    const isCountdown = state.stage.countMode === 'countdown';
    const shownSec = isCountdown ? state.stage.remainingSeconds : state.stage.elapsedSeconds;
    const textVal = isCountdown && shownSec < 0
        ? '+' + formatMMSS(Math.abs(shownSec)).replace(/^\+/, '')
        : formatMMSS(Math.max(0, shownSec));

    hudDig.textContent = textVal;
    ftDig.textContent = textVal;

    hudBox.classList.remove('warn', 'over');
    ftBox.classList.remove('warn', 'over');

    if (isCountdown) {
        if (shownSec <= 0) {
            hudBox.classList.add('over');
            ftBox.classList.add('over');
            hudLbl.textContent = '⏰ WAKTU HABIS (LEWAT)';
            ftBadge.textContent = 'WAKTU HABIS';
            hudBar.style.width = '100%';
            hudBar.style.background = '#f43f5e';
        } else if (shownSec <= 60) {
            hudBox.classList.add('warn');
            ftBox.classList.add('warn');
            hudLbl.textContent = '⚠️ KURANG DARI 1 MENIT';
            ftBadge.textContent = 'HAMPIR HABIS';
            const pct = Math.max(0, Math.min(100, (shownSec / Math.max(1, state.stage.totalSeconds)) * 100));
            hudBar.style.width = pct + '%';
            hudBar.style.background = '#f59e0b';
        } else {
            hudLbl.textContent = state.stage.running ? 'SISA WAKTU TAMPIL' : 'TIMER DIJEDA';
            ftBadge.textContent = state.stage.running ? 'BERJALAN' : 'JEDA';
            const pct = Math.max(0, Math.min(100, (shownSec / Math.max(1, state.stage.totalSeconds)) * 100));
            hudBar.style.width = pct + '%';
            hudBar.style.background = 'linear-gradient(90deg, #10b981, #06b6d4)';
        }
        ftMode.textContent = 'Hitung Mundur';
    } else {
        hudLbl.textContent = state.stage.running ? 'DURASI BERJALAN' : 'STOPWATCH JEDA';
        ftBadge.textContent = state.stage.running ? 'BERJALAN' : 'JEDA';
        ftMode.textContent = 'Stopwatch';
        hudBar.style.width = '100%';
        hudBar.style.background = 'linear-gradient(90deg, #6366f1, #06b6d4)';
    }

    btnPlay.textContent = state.stage.running ? '⏸ Jeda' : '▶ Mulai';
    ftPlay.textContent = state.stage.running ? '⏸' : '▶';
    syncPipWindow();
}

async function finishStageAndBackToWheel() {
    const p = state.stage.presenter;
    const elapsed = Math.max(0, Math.floor(state.stage.elapsedSeconds));
    pauseStageTimer();
    hideStageLoading();
    closePipTimerWindow();

    const iframe = document.getElementById('stageIframe');
    if (iframe) iframe.src = 'about:blank';

    if (p && p.pegawai_id) {
        p.durasi_detik = elapsed;
        try {
            await postJson(KPI_DUR_URL, { pegawai_id: p.pegawai_id, durasi_detik: elapsed });
        } catch (e) {
            console.warn('Simpan durasi gagal:', e);
        }
    }

    document.getElementById('viewStage').classList.add('hidden');
    document.getElementById('viewWheel').classList.remove('hidden');
    refreshAllViews();
}

function togglePageFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(() => {});
    } else {
        document.exitFullscreen().catch(() => {});
    }
}

/* Drag support for Floating Timer inside Canva */
(function setupFloatingDrag() {
    const box = document.getElementById('floatingTimer');
    const handle = document.getElementById('floatingTimerDrag');
    if (!box || !handle) return;

    let dragging = false, startX = 0, startY = 0, origLeft = 0, origTop = 0;
    handle.addEventListener('pointerdown', (e) => {
        dragging = true;
        const rect = box.getBoundingClientRect();
        startX = e.clientX;
        startY = e.clientY;
        origLeft = rect.left;
        origTop = rect.top;
        box.style.right = 'auto';
        box.style.left = origLeft + 'px';
        box.style.top = origTop + 'px';
        handle.setPointerCapture(e.pointerId);
    });
    handle.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        const dx = e.clientX - startX;
        const dy = e.clientY - startY;
        const maxLeft = Math.max(8, window.innerWidth - box.offsetWidth - 8);
        const maxTop = Math.max(8, window.innerHeight - box.offsetHeight - 8);
        box.style.left = Math.min(maxLeft, Math.max(8, origLeft + dx)) + 'px';
        box.style.top = Math.min(maxTop, Math.max(8, origTop + dy)) + 'px';
    });
    const endDrag = () => { dragging = false; };
    handle.addEventListener('pointerup', endDrag);
    handle.addEventListener('pointercancel', endDrag);
})();

/* Lightweight Confetti Burst */
function launchConfetti() {
    const canvas = document.getElementById('confettiCanvas');
    if (!canvas) return;
    canvas.classList.remove('hidden');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    const ctx = canvas.getContext('2d');
    const pieces = Array.from({ length: 90 }, () => ({
        x: Math.random() * canvas.width,
        y: -20 - Math.random() * 140,
        vx: (Math.random() - 0.5) * 5,
        vy: 3 + Math.random() * 4,
        r: 4 + Math.random() * 5,
        c: SLICE_PALETTE[Math.floor(Math.random() * SLICE_PALETTE.length)],
        rot: Math.random() * Math.PI * 2,
        vr: (Math.random() - 0.5) * 0.2
    }));

    let ticks = 0;
    function step() {
        ticks++;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        pieces.forEach(p => {
            p.x += p.vx;
            p.y += p.vy;
            p.rot += p.vr;
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.fillStyle = p.c;
            ctx.fillRect(-p.r, -p.r * 0.5, p.r * 2, p.r);
            ctx.restore();
        });
        if (ticks < 110) {
            requestAnimationFrame(step);
        } else {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            canvas.classList.add('hidden');
        }
    }
    requestAnimationFrame(step);
}

document.addEventListener('keydown', (e) => {
    const stageVisible = !document.getElementById('viewStage').classList.contains('hidden');
    const overlayVisible = !document.getElementById('winnerOverlay').classList.contains('hidden');
    if (e.code === 'Escape' && stageVisible && state.stage.floatingMode) {
        setFloatingTimerMode(false);
        return;
    }
    if (e.code === 'Space' && !stageVisible && !overlayVisible) {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
        if (tag !== 'INPUT' && tag !== 'SELECT' && tag !== 'TEXTAREA' && tag !== 'BUTTON') {
            e.preventDefault();
            spinWheel();
        }
    }
});

window.addEventListener('resize', () => {
    if (!document.getElementById('viewWheel').classList.contains('hidden')) {
        drawWheel(getPendingList());
    }
});

// Boot
loadPrefs();
initFilters();
refreshAllViews();
</script>
</body>
</html>

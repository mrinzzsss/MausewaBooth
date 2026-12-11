#!/usr/bin/env node

/**
 * Create GitHub labels, milestones, PRD Open Issues (OI-xx), and TASKS.md issues
 * via GitHub CLI (`gh`).
 *
 * Usage:
 *   node scripts/create-issues.mjs --dry-run
 *   node scripts/create-issues.mjs --open-issues-only
 *   node scripts/create-issues.mjs --tasks-only
 *   node scripts/create-issues.mjs --sync-links
 *   node scripts/create-issues.mjs
 *
 * Task line format expected in docs/TASKS.md (do not change format in TASKS.md):
 *   - [ ] **<ID>** — <Title> (Module: <Module>)[ · <meta>]
 *     - Acceptance: ...
 *     - Depends on: ...
 *     - Catatan: ...
 *
 * Tasks under "## Perbaikan dan penyempurnaan" (BUG-xx, UPD-xx) carry their
 * priority inline ("· W1 · P0 · FR-09"), so their milestone follows that priority.
 */

import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT_DIR = path.resolve(__dirname, '..');
const TASKS_PATH = path.join(ROOT_DIR, 'docs', 'TASKS.md');

const args = new Set(process.argv.slice(2));
const DRY_RUN = args.has('--dry-run');
const OPEN_ISSUES_ONLY = args.has('--open-issues-only');
const TASKS_ONLY = args.has('--tasks-only');
const SYNC_LINKS = args.has('--sync-links');

const LABELS = [
    {
        name: 'W0',
        color: '1D76DB',
        description: 'Workstream 0: Setup proyek, auth, skema, dan dokumen',
    },
    {
        name: 'W1',
        color: '0E8A16',
        description: 'Workstream 1: Portal penyewa, pemesanan, dan laporan',
    },
    {
        name: 'W2',
        color: '5319E7',
        description: 'Workstream 2: Kalender stok, validasi, dan dokumen PDF',
    },
    {
        name: 'P0',
        color: 'B60205',
        description: 'Prioritas wajib (Must Have / mendesak)',
    },
    {
        name: 'P1',
        color: 'D93F0B',
        description: 'Prioritas menengah (Should Have)',
    },
    {
        name: 'P2',
        color: 'FBCA04',
        description: 'Prioritas tambahan (Nice to Have)',
    },
    {
        name: 'open-issue',
        color: 'C5DEF5',
        description: 'Keputusan terbuka (OI-xx di docs/PRD.md)',
    },
    {
        name: 'qa',
        color: '006B75',
        description: 'Pengujian, NFR lintas workstream, dan QA',
    },
    {
        name: 'blocked',
        color: 'E11D48',
        description: 'Tertahan task lain atau Open Issue yang belum diputuskan',
    },
];

const MILESTONES = [
    {
        title: 'W0 Setup',
        due_on: '2026-12-05T23:59:59Z',
        description: 'Setup repo, starter kit, skema, seeder, auth, dan peran',
    },
    {
        title: 'P0 Must Have',
        due_on: '2026-12-22T23:59:59Z',
        description: 'Semua fitur P0 selesai dan ter-merge ke dev',
    },
    {
        title: 'P1 Should Have',
        due_on: '2026-12-25T23:59:59Z',
        description:
            'Dashboard, laporan keuangan, pembatalan, dan tandai selesai',
    },
    {
        title: 'QA & UAT',
        due_on: '2026-12-28T23:59:59Z',
        description: 'Pengujian black-box, concurrency, UAT, dan laporan akhir',
    },
];

// Active, On Hold, and Deferred Open Issues synced with docs/PRD.md v1.2 & docs/catatan.md.
const OPEN_ISSUES = [
    {
        id: 'OI-10',
        title: '[OI-10] Paket PDF dan Excel final untuk Laravel 13',
        labels: ['open-issue', 'P0'],
        milestone: 'P0 Must Have',
        boardStatus: 'Todo',
        question:
            'Menentukan paket PDF dan ekspor Excel final yang kompatibel dengan Laravel 13 (stack `SETUP-02`).',
        assumption:
            '- PDF: `barryvdh/laravel-dompdf`\n- Excel: `maatwebsite/excel` (alternatif `phpoffice/phpspreadsheet` bila `maatwebsite/excel` belum mendukung Laravel 13)',
        blocks: '`FR-17` (Invoice digital), `FR-18` (Surat jalan), `FR-22` (Laporan keuangan & ekspor)',
        deadline: 'Sebelum 18 Desember 2026',
        refs: '`docs/PRD.md` bagian 9 (`OI-10`), `docs/catatan.md` bagian 7 (`K-05`), `docs/adr/ADR-001-arsitektur.md`',
    },
    {
        id: 'OI-08',
        title: '[OI-08] Cara pembuatan akun Admin/Owner',
        labels: ['open-issue', 'P0'],
        milestone: 'W0 Setup',
        boardStatus: 'Todo',
        question:
            'Memastikan cara pembuatan akun Admin/Owner: lewat seeder (`README.md`, `FR-03`) atau registrasi yang dilindungi kode otorisasi (catatan Sequence di `db-schema.md`).',
        assumption:
            '`FR-03` memakai **seeder** sebagai asumsi saat ini; tidak ada registrasi publik untuk peran `admin`.',
        blocks: '`FR-03` (Akun Admin/Owner lewat seeder), `SETUP-06`',
        deadline: 'Sebelum `SETUP-06`',
        refs: '`docs/PRD.md` bagian 9 (`OI-08`), `docs/catatan.md` bagian 7 (`K-10`), `docs/db-schema.md` (tabel `users`)',
    },
    {
        id: 'OI-07',
        title: '[OI-07] Kebijakan pembatalan/perubahan pesanan approved',
        labels: ['open-issue', 'P0'],
        milestone: 'P0 Must Have',
        boardStatus: 'Todo',
        question:
            'Menentukan kebijakan jika ada permintaan pembatalan atau perubahan jadwal pada pesanan yang sudah berstatus `approved` (stok sudah terkunci di `stock_locks`).',
        assumption:
            'Belum ada di proposal, UML, maupun skema; **tidak didukung di MVP** (masuk Out of Scope PRD bagian 10).',
        blocks: 'Edge case validasi (`PRD` bagian 8) dan skenario UAT (`QA-03`)',
        deadline: 'Sebelum 22 Desember 2026',
        refs: '`docs/PRD.md` bagian 9 (`OI-07`) & bagian 10, `docs/catatan.md` bagian 7 (`K-08`)',
    },
    {
        id: 'OI-11',
        title: '[OI-11] Penandaan completed dan pelaporan teardown logistik',
        labels: ['open-issue', 'P1'],
        milestone: 'P1 Should Have',
        boardStatus: 'Todo',
        question:
            'Menentukan siapa yang menandai pesanan `completed` dan bagaimana tim logistik melaporkan bahwa pembongkaran (*teardown*) sudah selesai.',
        assumption:
            'Asumsi `FR-16`: Admin/Owner menandai manual menjadi `completed` setelah menerima laporan dari tim logistik (di luar sistem, karena tim logistik tanpa akun).',
        blocks: '`FR-16` (Tandai pesanan selesai)',
        deadline: 'Sebelum 25 Desember 2026',
        refs: '`docs/PRD.md` bagian 9 (`OI-11`), `docs/catatan.md` bagian 7 (`K-12`)',
    },
    {
        id: 'OI-05',
        title: '[OI-05] Konfirmasi business rule BR-04 s.d. BR-08 dengan Owner',
        labels: ['open-issue', 'P1'],
        milestone: 'QA & UAT',
        boardStatus: 'Todo',
        question:
            'Mengonfirmasi aturan bisnis `BR-04` (pesanan/pembayaran tidak dihapus), `BR-05` (batas konfirmasi 1×24 jam), `BR-06` (pembatalan penyewa hanya saat `pending_confirmation`), `BR-07` (tolak wajib beralasan), dan `BR-08` (tim logistik tanpa akun) dengan Owner MAU SEWA BOOTH.',
        assumption:
            'Berstatus sementara mengikuti keputusan perancangan di `docs/catatan.md` dan `docs/PRD.md` bagian 3.',
        blocks: 'Semua FR terkait sebelum UAT (`QA-03`)',
        deadline: 'Sebelum UAT (26 Desember 2026)',
        refs: '`docs/PRD.md` bagian 3 & bagian 9 (`OI-05`), `docs/catatan.md` bagian 7 (`K-07`)',
    },
    {
        id: 'OI-06',
        title: '[OI-06] Kebijakan pengembalian dana (refund) bila ditolak/kedaluwarsa',
        labels: ['open-issue', 'P1'],
        milestone: 'QA & UAT',
        boardStatus: 'Todo',
        question:
            'Menentukan kebijakan dan prosedur pengembalian dana apabila pesanan ditolak (`rejected`) atau kedaluwarsa (`expired`) setelah penyewa terlanjur melakukan transfer.',
        assumption:
            'Dilakukan di luar sistem secara manual oleh Owner; perlu dipastikan dan dicantumkan di SOP operasional.',
        blocks: 'SOP manual operasional di `QA-05`',
        deadline: 'Sebelum 29 Desember 2026',
        refs: '`docs/PRD.md` bagian 9 (`OI-06`), `docs/catatan.md` bagian 7 (`K-09`) & bagian 8.1 (`K-25`)',
    },
    {
        id: 'OI-04',
        title: '[OI-04] Penugasan logistik di surat jalan (DB-OI-04)',
        labels: ['open-issue', 'P2'],
        milestone: null,
        boardStatus: 'Todo',
        question:
            'Memastikan penanganan relasi surat jalan (`delivery_notes`) ke tim logistik (`logistics_crews`), karena surat jalan terbit otomatis saat persetujuan sebelum tim ditugaskan.',
        assumption:
            'Pilihan A: kolom `delivery_notes.logistics_crew_id` boleh kosong (`NULL`) dan diisi Admin/Owner saat menyerahkan surat jalan (`db-schema.md` v1.0 sudah memakai pilihan A).',
        blocks: '`FR-20` (Data tim logistik dan penugasan, P2)',
        deadline: 'Bila `FR-20` dikerjakan',
        refs: '`docs/PRD.md` bagian 9 (`OI-04`), `docs/catatan.md` bagian 2 (`DB-OI-04`) & bagian 7 (`K-06`), `docs/db-schema.md` bagian 5',
    },
    {
        id: 'OI-09',
        title: '[OI-09] Reset password yang lupa (On Hold)',
        labels: ['open-issue', 'P0'],
        milestone: 'W0 Setup',
        boardStatus: 'Backlog',
        question:
            'Menentukan apakah fitur lupa/reset password bawaan Laravel Fortify dipertahankan (membutuhkan konfigurasi email) atau dipangkas pada MVP.',
        assumption:
            '**Di-hold per 11 Desember 2026:** belum diputuskan apakah dipertahankan atau dipangkas saat `SETUP-03`/`FR-02`. Status papan: `Backlog`.',
        blocks: '`SETUP-03` (Pangkas starter kit), `FR-02` (Login & akses berbasis peran)',
        deadline: 'Di-hold (sebelum `FR-02`)',
        refs: '`docs/PRD.md` bagian 9 (`OI-09`), `docs/catatan.md` bagian 7 (`K-11`)',
    },
    {
        id: 'OI-02',
        title: '[OI-02] Lokasi hosting staging dan produksi (Ditangguhkan / LAN)',
        labels: ['open-issue', 'P2'],
        milestone: null,
        boardStatus: 'Backlog',
        question:
            'Menentukan lokasi hosting staging dan produksi (VPS atau hosting PHP yang mendukung cron). Proposal menyebut Vercel/Railway, padahal Vercel kurang cocok untuk Laravel.',
        assumption:
            '**Ditangguhkan/opsional per 11 Desember 2026:** aplikasi dipakai lewat **localhost jaringan (LAN)** sehingga tidak menahan `SETUP-02` (`SETUP-07` dan `deploy.yml` ikut opsional). Status papan: `Backlog`.',
        blocks: 'Opsional — `SETUP-07`, `deploy.yml`, `NFR-03` (bila pindah ke VPS/hosting)',
        deadline: 'Opsional (bila pindah ke hosting/VPS)',
        refs: '`docs/PRD.md` bagian 9 (`OI-02`) & `NFR-03`, `docs/catatan.md` bagian 7 (`K-01`), `docs/adr/ADR-001-arsitektur.md`',
    },
    {
        id: 'OI-03',
        title: '[OI-03] Kebijakan backup database dan bukti transfer (Ditangguhkan / LAN)',
        labels: ['open-issue', 'P2'],
        milestone: null,
        boardStatus: 'Backlog',
        question:
            'Menentukan frekuensi, penyimpanan, dan retensi backup database serta berkas bukti transfer untuk memenuhi `NFR-04`.',
        assumption:
            '**Ditangguhkan/opsional per 11 Desember 2026** bersamaan `OI-02` selama memakai localhost jaringan (LAN); tidak menahan `SETUP-02`. Status papan: `Backlog`.',
        blocks: 'Opsional — `SETUP-07`, `NFR-04` (bersamaan `OI-02`)',
        deadline: 'Opsional (bersamaan `OI-02`)',
        refs: '`docs/PRD.md` bagian 9 (`OI-03`) & `NFR-04`, `docs/catatan.md` bagian 7 (`K-02`), `docs/adr/ADR-001-arsitektur.md`',
    },
];

function sleep(ms) {
    const end = Date.now() + ms;
    while (Date.now() < end) {
        // Intentional short synchronous pause to avoid GitHub secondary rate limits.
    }
}

function runGh(ghArgs) {
    return execFileSync('gh', ghArgs, {
        encoding: 'utf8',
        stdio: ['pipe', 'pipe', 'pipe'],
    }).trim();
}

function getRepoSlug() {
    const raw = runGh(['repo', 'view', '--json', 'nameWithOwner']);
    return JSON.parse(raw).nameWithOwner;
}

/**
 * Parse docs/TASKS.md into structured task items with labels and milestones.
 */
function parseTasks(markdown) {
    const lines = markdown.split(/\r?\n/);
    const tasks = [];

    let section = null; // 'W0' | 'P0' | 'P1' | 'P2' | 'QA' | 'FIX'
    let subsection = null; // 'W1' | 'W2' | 'ALL'
    let current = null;

    for (const line of lines) {
        if (/^## W0\b/.test(line)) {
            section = 'W0';
            subsection = null;
            continue;
        }
        if (/^## P0\b/.test(line)) {
            section = 'P0';
            subsection = null;
            continue;
        }
        if (/^## P1\b/.test(line)) {
            section = 'P1';
            subsection = null;
            continue;
        }
        if (/^## P2\b/.test(line)) {
            section = 'P2';
            subsection = null;
            continue;
        }
        if (line.startsWith('## Lintas modul')) {
            section = 'QA';
            subsection = null;
            continue;
        }
        if (line.startsWith('## Perbaikan')) {
            section = 'FIX';
            subsection = null;
            continue;
        }
        if (line.startsWith('## Riwayat versi')) {
            section = null;
            subsection = null;
            continue;
        }

        if (section === 'P0') {
            if (/^### W1\b/.test(line)) {
                subsection = 'W1';
                continue;
            }
            if (/^### W2\b/.test(line)) {
                subsection = 'W2';
                continue;
            }
            if (line.startsWith('### Semua workstream')) {
                subsection = 'ALL';
                continue;
            }
        }

        const taskMatch = line.match(
            /^- \[([ xX])\] \*\*([A-Z]+-\d+)\*\* — (.+)$/,
        );
        if (taskMatch && section) {
            if (current) {
                tasks.push(current);
            }

            const checked = taskMatch[1].toLowerCase() === 'x';
            const id = taskMatch[2];
            const rest = taskMatch[3].trim();

            // Extract title, Module, and trailing metadata (e.g. "· W1 · BR-06" or "· W1 · P0 · FR-09").
            const modMatch = rest.match(/^(.+?)\s*\(Module:\s*([^)]+)\)(.*)$/);
            const shortTitle = modMatch ? modMatch[1].trim() : rest;
            const moduleName = modMatch ? modMatch[2].trim() : 'Umum';
            const meta = modMatch ? modMatch[3].trim() : '';

            const coveredByMatch = meta.match(/sebagai (SETUP-\d+)/);
            const coveredBy = coveredByMatch ? coveredByMatch[1] : null;

            const labels = new Set();
            let milestone = null;
            let skipReason = coveredBy ? `covered by ${coveredBy}` : null;

            if (section === 'W0') {
                labels.add('W0');
                labels.add('P0');
                milestone = 'W0 Setup';
            } else if (section === 'P0') {
                labels.add('P0');
                milestone = 'P0 Must Have';
                if (subsection === 'W1') {
                    labels.add('W1');
                } else if (subsection === 'W2') {
                    labels.add('W2');
                } else if (subsection === 'ALL') {
                    // Per T-04 in docs/catatan.md: NFR-07 & NFR-11 have P0 + qa without W1/W2.
                    labels.add('qa');
                }
            } else if (section === 'P1') {
                labels.add('P1');
                milestone = 'P1 Should Have';
                const wsMatch = meta.match(/\b(W1|W2)\b/);
                if (wsMatch) {
                    labels.add(wsMatch[1]);
                }
            } else if (section === 'P2') {
                labels.add('P2');
                milestone = null;
                const wsMatch = meta.match(/\b(W1|W2)\b/);
                if (wsMatch) {
                    labels.add(wsMatch[1]);
                }
            } else if (section === 'QA') {
                // Per T-04 in docs/catatan.md: NFR-01, NFR-02, NFR-08, QA-01..05 only have qa + QA milestone.
                labels.add('qa');
                milestone = 'QA & UAT';
            } else if (section === 'FIX') {
                const wsMatch = meta.match(/\b(W0|W1|W2)\b/);
                const prioMatch = meta.match(/\b(P0|P1|P2)\b/);
                if (wsMatch) {
                    labels.add(wsMatch[1]);
                }
                if (id.startsWith('BUG')) {
                    labels.add('bug');
                }
                if (prioMatch) {
                    labels.add(prioMatch[1]);
                    if (prioMatch[1] === 'P0') {
                        milestone = 'P0 Must Have';
                    } else if (prioMatch[1] === 'P1') {
                        milestone = 'P1 Should Have';
                    }
                } else if (!skipReason) {
                    skipReason = 'no priority (P0/P1/P2) on its line';
                }
            }

            current = {
                id,
                checked,
                shortTitle,
                moduleName,
                meta,
                skipReason,
                title: `${id} ${shortTitle}`,
                labels: [...labels],
                milestone,
                acceptance: '',
                dependsOn: '',
                notes: [],
            };
            continue;
        }

        if (current) {
            const fieldMatch = line.match(
                /^\s{2,4}- (Acceptance|Depends on|Catatan):\s*(.+)$/,
            );
            if (fieldMatch) {
                if (fieldMatch[1] === 'Acceptance') {
                    current.acceptance = fieldMatch[2].trim();
                } else if (fieldMatch[1] === 'Depends on') {
                    current.dependsOn = fieldMatch[2].trim();
                } else {
                    current.notes.push(fieldMatch[2].trim());
                }
                continue;
            }
            if (line.startsWith('---')) {
                tasks.push(current);
                current = null;
            }
        }
    }

    if (current) {
        tasks.push(current);
    }

    return tasks;
}

function linkIds(text, idToNumber) {
    if (!text) {
        return '—';
    }
    return text.replace(
        /(?<![A-Za-z0-9-])(`?)((?:OI|SETUP|FR|NFR|QA|BUG|UPD)-\d+)\1(?![A-Za-z0-9-])(?!\s*\(#\d+\))/g,
        (match, tick, id) => {
            const num = idToNumber.get(id);
            if (!num) {
                return match;
            }
            return tick ? `\`${id}\` (#${num})` : `${id} (#${num})`;
        },
    );
}

function buildOpenIssueBody(oi, idToNumber = new Map()) {
    return [
        '### Pertanyaan / Keputusan yang Dibutuhkan',
        linkIds(oi.question, idToNumber),
        '',
        '### Pilihan / Asumsi Saat Ini',
        linkIds(oi.assumption, idToNumber),
        '',
        '### Dampak & Task yang Tertahan',
        `- Menahan: ${linkIds(oi.blocks, idToNumber)}`,
        `- Tenggat: ${linkIds(oi.deadline, idToNumber)}`,
        `- Status papan disarankan: \`${oi.boardStatus}\``,
        '',
        '### Referensi',
        oi.refs,
        '',
        '### Kriteria Selesai',
        '- [ ] Keputusan final disepakati tim / PM / Owner',
        `- [ ] Status \`${oi.id}\` di \`docs/PRD.md\` dan \`docs/catatan.md\` diperbarui`,
    ].join('\n');
}

function buildTaskBody(task, idToNumber = new Map()) {
    const lines = [
        '### Requirement terkait',
        `${task.id} (Module: ${task.moduleName})${task.meta ? ` ${task.meta}` : ''} — acuan lengkap di \`docs/PRD.md\` dan \`docs/TASKS.md\`.`,
        '',
        '### Acceptance',
        task.acceptance || 'Lihat `docs/TASKS.md` dan `docs/PRD.md`.',
        '',
        '### Depends on',
        linkIds(task.dependsOn || '—', idToNumber),
    ];

    if (task.notes.length > 0) {
        lines.push('', '### Catatan');
        if (task.notes.length === 1) {
            lines.push(linkIds(task.notes[0], idToNumber));
        } else {
            for (const note of task.notes) {
                lines.push(`- ${linkIds(note, idToNumber)}`);
            }
        }
    }

    lines.push(
        '',
        '### Rencana',
        '- [ ] Baca acceptance criteria di `docs/PRD.md` dan isi checklist rencana saat mulai dikerjakan',
    );

    return lines.join('\n');
}

function editIssueBodyViaGh(number, body) {
    const tmpFile = path.join(
        os.tmpdir(),
        `mausewabooth-edit-${number}-${Date.now()}.md`,
    );
    fs.writeFileSync(tmpFile, body, 'utf8');

    try {
        runGh(['issue', 'edit', String(number), '--body-file', tmpFile]);
    } finally {
        if (fs.existsSync(tmpFile)) {
            fs.unlinkSync(tmpFile);
        }
    }
}

function createIssueViaGh({ title, labels, milestone, body }) {
    const tmpFile = path.join(
        os.tmpdir(),
        `mausewabooth-issue-${Date.now()}-${Math.random().toString(36).slice(2)}.md`,
    );
    fs.writeFileSync(tmpFile, body, 'utf8');

    try {
        const ghArgs = [
            'issue',
            'create',
            '--title',
            title,
            '--body-file',
            tmpFile,
        ];
        if (labels.length > 0) {
            ghArgs.push('--label', labels.join(','));
        }
        if (milestone) {
            ghArgs.push('--milestone', milestone);
        }
        const url = runGh(ghArgs);
        const match = url.match(/\/issues\/(\d+)$/);
        return { url, number: match ? Number(match[1]) : null };
    } finally {
        if (fs.existsSync(tmpFile)) {
            fs.unlinkSync(tmpFile);
        }
    }
}

function extractIdFromTitle(title) {
    const match = title.match(/^\[?((?:OI|SETUP|FR|NFR|QA|BUG|UPD)-\d+)\]?\b/);
    return match ? match[1] : null;
}

function normalizeNewlines(str) {
    return (str || '').replace(/\r\n/g, '\n').trim();
}

function main() {
    if (!fs.existsSync(TASKS_PATH)) {
        console.error(`File not found: ${TASKS_PATH}`);
        process.exit(1);
    }

    const tasksMarkdown = fs.readFileSync(TASKS_PATH, 'utf8');
    const tasks = parseTasks(tasksMarkdown);

    console.log(
        `Parsed ${tasks.length} tasks from docs/TASKS.md and ${OPEN_ISSUES.length} Open Issues.`,
    );

    if (DRY_RUN) {
        console.log('\n=== [DRY RUN] Labels ===');
        for (const l of LABELS) {
            console.log(`  - ${l.name} (#${l.color}): ${l.description}`);
        }

        console.log('\n=== [DRY RUN] Milestones ===');
        for (const m of MILESTONES) {
            console.log(`  - ${m.title} (due ${m.due_on})`);
        }

        if (!TASKS_ONLY) {
            console.log(
                `\n=== [DRY RUN] Open Issues (${OPEN_ISSUES.length}) ===`,
            );
            for (const oi of OPEN_ISSUES) {
                console.log(
                    `  - ${oi.title} | labels=[${oi.labels.join(', ')}] | milestone=${oi.milestone ?? '-'} | board=${oi.boardStatus}`,
                );
            }
        }

        if (!OPEN_ISSUES_ONLY) {
            console.log(`\n=== [DRY RUN] Tasks (${tasks.length}) ===`);
            for (const t of tasks) {
                if (t.skipReason) {
                    console.log(`  - SKIP ${t.id}: ${t.skipReason}`);
                    continue;
                }
                console.log(
                    `  - ${t.title} | labels=[${t.labels.join(', ')}] | milestone=${t.milestone ?? '-'} | depends=${t.dependsOn || '-'}`,
                );
            }
        }
        return;
    }

    const repoSlug = getRepoSlug();
    console.log(`Target repo: ${repoSlug}`);

    // Load existing issues (including body for --sync-links comparison).
    const existingIssuesRaw = runGh([
        'issue',
        'list',
        '--state',
        'all',
        '--limit',
        '500',
        '--json',
        'number,title,state,body',
    ]);
    const existingIssues = JSON.parse(existingIssuesRaw);
    const idToNumber = new Map();
    const numberToBody = new Map();
    for (const issue of existingIssues) {
        numberToBody.set(issue.number, issue.body || '');
        const id = extractIdFromTitle(issue.title);
        if (id) {
            idToNumber.set(id, issue.number);
        }
    }

    const createdOpenIssues = [];
    const createdTasks = [];

    if (!SYNC_LINKS) {
        // 1. Ensure labels exist.
        console.log('\n[1/5] Creating/updating labels...');
        for (const label of LABELS) {
            runGh([
                'label',
                'create',
                label.name,
                '--color',
                label.color,
                '--description',
                label.description,
                '--force',
            ]);
            console.log(`  OK label: ${label.name}`);
        }

        // 2. Ensure milestones exist.
        console.log('\n[2/5] Creating missing milestones...');
        const existingMilestonesRaw = runGh([
            'api',
            `repos/${repoSlug}/milestones?state=all&per_page=100`,
        ]);
        const existingMilestones = new Set(
            JSON.parse(existingMilestonesRaw).map((m) => m.title),
        );

        for (const m of MILESTONES) {
            if (existingMilestones.has(m.title)) {
                console.log(`  SKIP milestone (already exists): ${m.title}`);
                continue;
            }
            runGh([
                'api',
                `repos/${repoSlug}/milestones`,
                '-f',
                `title=${m.title}`,
                '-f',
                `due_on=${m.due_on}`,
                '-f',
                `description=${m.description}`,
            ]);
            console.log(`  OK milestone: ${m.title}`);
        }

        // 3. Create Open Issues first so tasks can cross-link their #number.
        if (!TASKS_ONLY) {
            console.log(
                `\n[3/5] Creating Open Issues (${OPEN_ISSUES.length})...`,
            );
            for (const oi of OPEN_ISSUES) {
                if (idToNumber.has(oi.id)) {
                    console.log(
                        `  SKIP ${oi.id} (already exists as #${idToNumber.get(oi.id)})`,
                    );
                    continue;
                }
                const body = buildOpenIssueBody(oi, idToNumber);
                const res = createIssueViaGh({
                    title: oi.title,
                    labels: oi.labels,
                    milestone: oi.milestone,
                    body,
                });
                if (res.number) {
                    idToNumber.set(oi.id, res.number);
                    numberToBody.set(res.number, body);
                    createdOpenIssues.push(oi);
                }
                console.log(`  OK ${oi.id} -> #${res.number} (${res.url})`);
                sleep(350);
            }
        }

        // 4. Create Tasks from docs/TASKS.md.
        if (!OPEN_ISSUES_ONLY) {
            console.log(`\n[4/5] Creating Tasks (${tasks.length})...`);
            for (const task of tasks) {
                if (task.skipReason) {
                    console.log(`  SKIP ${task.id}: ${task.skipReason}`);
                    continue;
                }
                if (idToNumber.has(task.id)) {
                    console.log(
                        `  SKIP ${task.id} (already exists as #${idToNumber.get(task.id)})`,
                    );
                    continue;
                }
                const body = buildTaskBody(task, idToNumber);
                const res = createIssueViaGh({
                    title: task.title,
                    labels: task.labels,
                    milestone: task.milestone,
                    body,
                });
                if (res.number) {
                    idToNumber.set(task.id, res.number);
                    numberToBody.set(res.number, body);
                    createdTasks.push(task);
                }
                console.log(`  OK ${task.id} -> #${res.number} (${res.url})`);
                sleep(350);
            }
        }
    }

    // 5. Second pass: link forward-referenced IDs in Open Issues and Tasks.
    const oiTargets = SYNC_LINKS
        ? TASKS_ONLY
            ? []
            : OPEN_ISSUES
        : createdOpenIssues;
    const taskTargets = SYNC_LINKS
        ? OPEN_ISSUES_ONLY
            ? []
            : tasks.filter((t) => !t.skipReason)
        : createdTasks;

    if (oiTargets.length > 0 || taskTargets.length > 0) {
        console.log(
            '\n[5/5] Second pass: linking cross-referenced issue numbers...',
        );
        let updatedCount = 0;

        for (const oi of oiTargets) {
            const num = idToNumber.get(oi.id);
            if (!num) continue;
            const nextBody = buildOpenIssueBody(oi, idToNumber);
            if (
                normalizeNewlines(numberToBody.get(num)) ===
                normalizeNewlines(nextBody)
            )
                continue;
            editIssueBodyViaGh(num, nextBody);
            numberToBody.set(num, nextBody);
            updatedCount++;
            console.log(`  LINKED ${oi.id} (#${num})`);
            sleep(300);
        }

        for (const task of taskTargets) {
            const num = idToNumber.get(task.id);
            if (!num) continue;
            const nextBody = buildTaskBody(task, idToNumber);
            if (
                normalizeNewlines(numberToBody.get(num)) ===
                normalizeNewlines(nextBody)
            )
                continue;
            editIssueBodyViaGh(num, nextBody);
            numberToBody.set(num, nextBody);
            updatedCount++;
            console.log(`  LINKED ${task.id} (#${num})`);
            sleep(300);
        }

        console.log(`  Updated ${updatedCount} issue bodies with cross-links.`);
    }

    console.log('\nDone! Summary of ID -> #issue:');
    for (const [id, num] of idToNumber.entries()) {
        console.log(`  ${id}: #${num}`);
    }
}

main();

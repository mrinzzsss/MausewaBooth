#!/usr/bin/env node
/**
 * Creates GitHub labels, milestones and one issue per task in docs/TASKS.md.
 *
 * Requirements: GitHub CLI (`gh`) installed and authenticated (`gh auth login`),
 * run from the repository root.
 *
 * Usage:
 *   node scripts/create-issues.mjs --dry-run   # print what would be created, no changes
 *   node scripts/create-issues.mjs             # create labels, milestones and issues
 *
 * The script is idempotent: labels are upserted, existing milestones are reused,
 * and a task whose ID already appears at the start of an issue title is skipped.
 * After creating issues it rewrites each "Depends on" line so task IDs link to
 * their issue numbers (e.g. "FR-14" becomes "FR-14 (#23)").
 *
 * Tasks under "## Perbaikan dan penyempurnaan" (BUG-xx, UPD-xx) carry their
 * priority inline ("· W1 · P0 · FR-09"), so their milestone follows that priority.
 */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const DRY_RUN = process.argv.includes('--dry-run');
const TASKS_PATH = 'docs/TASKS.md';

const LABELS = [
    { name: 'W0', color: '6e7781', description: 'Setup (bersama)' },
    {
        name: 'W1',
        color: '0969da',
        description: 'Portal penyewa, pemesanan & laporan',
    },
    {
        name: 'W2',
        color: '8250df',
        description: 'Kalender stok, validasi & dokumen',
    },
    { name: 'P0', color: 'cf222e', description: 'Must have, target 22 Des' },
    { name: 'P1', color: 'fb8500', description: 'Should have, target 25 Des' },
    { name: 'P2', color: 'd4a72c', description: 'Nice to have' },
    { name: 'feature', color: 'a2eeef', description: 'Fitur dari PRD (FR)' },
    {
        name: 'chore',
        color: 'ededed',
        description: 'Setup, konfigurasi, dokumentasi',
    },
    {
        name: 'qa',
        color: 'c5def5',
        description: 'Pengujian dan non-functional requirement',
    },
    { name: 'bug', color: 'd73a4a', description: 'Perilaku tidak sesuai PRD' },
    {
        name: 'blocked',
        color: '000000',
        description: 'Menunggu task lain atau keputusan',
    },
];

const MILESTONES = {
    W0: { title: 'Setup · 5 Des', due: '2026-12-05' },
    P0: { title: 'P0 · 22 Des', due: '2026-12-22' },
    P1: { title: 'P1 · 25 Des', due: '2026-12-25' },
    P2: { title: 'P2', due: null },
    QA: { title: 'QA · 28 Des', due: '2026-12-28' },
};

/** Parses docs/TASKS.md into task objects using its section headings for context. */
function parseTasks(markdown) {
    const tasks = [];
    let section = null; // W0 | P0 | P1 | P2 | QA | FIX
    let workstream = null;
    let current = null;

    for (const line of markdown.split('\n')) {
        if (line.startsWith('## ')) {
            if (line.startsWith('## W0')) section = 'W0';
            else if (line.startsWith('## P0')) section = 'P0';
            else if (line.startsWith('## P1')) section = 'P1';
            else if (line.startsWith('## P2')) section = 'P2';
            else if (line.startsWith('## Lintas modul')) section = 'QA';
            else if (line.startsWith('## Perbaikan')) section = 'FIX';
            else section = null;
            workstream = section === 'W0' ? 'W0' : null;
            continue;
        }
        const wsHeading = line.match(/^### (W\d) /);
        if (wsHeading) {
            workstream = wsHeading[1];
            continue;
        }
        if (line.startsWith('### ')) {
            workstream = null;
            continue;
        }

        const head = line.match(/^- \[[ x]\] \*\*([A-Z]+-\d+)\*\* — (.+)$/);
        if (head && section) {
            const rest = head[2];
            const titleMatch =
                rest.match(/^(.+?)\s*\(Module: ([^)]+)\)(.*)$/) ??
                rest.match(/^(.+?)\s*\(([^)]+)\)(.*)$/);
            const title = titleMatch ? titleMatch[1].trim() : rest.trim();
            const module =
                titleMatch && rest.includes('(Module:')
                    ? titleMatch[2].trim()
                    : null;
            const extras = titleMatch ? titleMatch[3] : '';
            const inlineWs = (extras.match(/· (W\d)/) ??
                rest.match(/\((W\d)[ ,)+]/) ??
                [])[1];
            const id = head[1];
            const inlinePriority = (extras.match(/· (P\d)\b/) ?? [])[1];
            current = {
                id,
                title,
                module,
                // Workstream and priority already appear in labels and the Info line.
                extras: extras
                    .replace(/·\s*[WP]\d\b/g, '')
                    .replace(/^\s*·\s*/, '')
                    .trim(),
                section,
                workstream: inlineWs ?? workstream,
                priority: ['P0', 'P1', 'P2'].includes(section)
                    ? section
                    : section === 'W0'
                      ? 'P0'
                      : section === 'FIX'
                        ? (inlinePriority ?? null)
                        : null,
                type: id.startsWith('FR')
                    ? 'feature'
                    : id.startsWith('SETUP')
                      ? 'chore'
                      : id.startsWith('BUG')
                        ? 'bug'
                        : id.startsWith('UPD')
                          ? 'feature'
                          : 'qa',
                acceptance: '',
                dependsOn: '',
                notes: [],
            };
            tasks.push(current);
            continue;
        }

        if (current) {
            const field = line.match(
                // The Markdown formatter indents nested list items by 4 spaces; older copies used 2.
                /^ {2,4}- (Acceptance|Depends on|Catatan): (.*)$/,
            );
            if (field) {
                if (field[1] === 'Acceptance') current.acceptance = field[2];
                else if (field[1] === 'Depends on')
                    current.dependsOn = field[2];
                else current.notes.push(field[2]);
            } else if (line.trim() === '' || line.startsWith('---')) {
                current = null;
            }
        }
    }
    return tasks;
}

function issueBody(task, idToNumber = {}) {
    const linkIds = (text) =>
        text.replace(/\b((?:FR|SETUP|NFR|QA|BUG|UPD)-\d+)\b/g, (id) =>
            idToNumber[id] ? `${id} (#${idToNumber[id]})` : id,
        );
    const meta = [
        task.workstream,
        task.priority,
        task.module && `Module: ${task.module}`,
        task.extras,
    ]
        .filter(Boolean)
        .join(' · ');

    return [
        `**Task:** ${task.id} ${task.title}`,
        meta && `**Info:** ${meta}`,
        '',
        `**Acceptance:** ${task.acceptance || '-'}`,
        `**Depends on:** ${linkIds(task.dependsOn || '—')}`,
        ...task.notes.map((note) => `**Catatan:** ${note}`),
        '',
        `Detail requirement: \`docs/PRD.md\` (${task.id.startsWith('FR') || task.id.startsWith('NFR') ? task.id : 'lihat ID terkait'}), urutan dan kontrak antar workstream: \`docs/TASKS.md\`.`,
        '',
        '### Rencana',
        '_Diisi saat task mulai dikerjakan (misal hasil plan mode Claude Code), dalam bentuk checklist._',
        '',
        '- [ ] ',
    ]
        .filter((part) => part !== false && part !== null && part !== undefined)
        .join('\n');
}

function gh(args) {
    if (DRY_RUN) {
        console.log(
            `[dry-run] gh ${args.map((a) => (a.includes(' ') || a.includes('\n') ? JSON.stringify(a.slice(0, 60) + (a.length > 60 ? '…' : '')) : a)).join(' ')}`,
        );
        return '';
    }
    return execFileSync('gh', args, { encoding: 'utf8' }).trim();
}

function main() {
    const tasks = parseTasks(readFileSync(TASKS_PATH, 'utf8'));
    console.log(`Parsed ${tasks.length} tasks from ${TASKS_PATH}.`);

    for (const label of LABELS) {
        gh([
            'label',
            'create',
            label.name,
            '--color',
            label.color,
            '--description',
            label.description,
            '--force',
        ]);
    }

    const existingMilestones = DRY_RUN
        ? []
        : JSON.parse(
              gh([
                  'api',
                  'repos/{owner}/{repo}/milestones?state=all&per_page=100',
              ]),
          ).map((m) => m.title);
    for (const milestone of Object.values(MILESTONES)) {
        if (existingMilestones.includes(milestone.title)) continue;
        const args = [
            'api',
            'repos/{owner}/{repo}/milestones',
            '-f',
            `title=${milestone.title}`,
        ];
        if (milestone.due) args.push('-f', `due_on=${milestone.due}T23:59:59Z`);
        gh(args);
    }

    const existingIssues = DRY_RUN
        ? []
        : JSON.parse(
              gh([
                  'issue',
                  'list',
                  '--state',
                  'all',
                  '--limit',
                  '500',
                  '--json',
                  'number,title',
              ]),
          );
    const idToNumber = {};
    for (const issue of existingIssues) {
        const id = issue.title.split(' ')[0];
        if (/^[A-Z]+-\d+$/.test(id)) idToNumber[id] = issue.number;
    }

    const created = [];
    for (const task of tasks) {
        if (idToNumber[task.id]) {
            console.log(
                `Skip ${task.id}: already issue #${idToNumber[task.id]}`,
            );
            continue;
        }
        const coveredBy = task.extras.match(/sebagai (SETUP-\d+)/);
        if (coveredBy) {
            console.log(`Skip ${task.id}: covered by ${coveredBy[1]}`);
            continue;
        }
        const labels = [task.workstream, task.priority, task.type].filter(
            Boolean,
        );
        const milestoneKey =
            task.section === 'FIX' ? task.priority : task.section;
        if (!MILESTONES[milestoneKey]) {
            console.log(`Skip ${task.id}: no priority (P0/P1/P2) on its line`);
            continue;
        }
        const milestone = MILESTONES[milestoneKey].title;
        const url = gh([
            'issue',
            'create',
            '--title',
            `${task.id} ${task.title}`,
            '--body',
            issueBody(task),
            '--label',
            labels.join(','),
            '--milestone',
            milestone,
        ]);
        const number = Number(url.split('/').pop());
        if (number) idToNumber[task.id] = number;
        created.push(task);
        if (DRY_RUN)
            console.log(
                `  → ${task.id} | labels: ${labels.join(',')} | milestone: ${milestone}`,
            );
    }

    // Second pass: now that every task has a number, link the IDs in "Depends on".
    for (const task of created) {
        if (!idToNumber[task.id] || !task.dependsOn) continue;
        gh([
            'issue',
            'edit',
            String(idToNumber[task.id]),
            '--body',
            issueBody(task, idToNumber),
        ]);
    }

    console.log(
        `${DRY_RUN ? 'Would create' : 'Created'} ${created.length} issues.`,
    );
}

main();

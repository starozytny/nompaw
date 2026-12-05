# Nompaw — Design System (MASTER)

Direction: **Minimalism / Swiss Style**, dense app-shell (sidebar + filter bar + KPI strip + data table + detail panel).
Dials: variance 2 · motion 2 · density 9. Source: ui-ux-pro-max `--design-system`, then reconciled with the existing code.

## 0. Principle: evolve, don't replace

The repo already ships the right foundation: shadcn/ui (zinc, CSS variables, `darkMode: class`), Tailwind 3, Radix, lucide, recharts, a navy sidebar, domain colour tokens (`--cat-*`, `--status-*`, `--series-*`). The generated palette (blue `#1E40AF` + amber, Fira) is **not adopted**: it would restyle every page and fight the existing semantic tokens for no gain. Business logic, props and `data-*` hydration are untouched; this spec only changes tokens and shared UI primitives.

## 1. Tokens

Keep the zinc shadcn variables in `assets/theme/tailwind/css/app.scss` (`:root` / `.dark`). Swiss rule: neutrals do the work, colour only carries meaning.

| Role | Rule |
|---|---|
| Surfaces | `background` page, `card` panels, 1px `border`, **no shadows** except popovers/dialogs |
| Primary | near-black zinc (`--primary`); one filled primary button per view |
| Radius | `--radius: 0.375rem` (down from 0.5rem) for denser, sharper look; tables/inputs `rounded-md` |
| Numbers | `tabular-nums` + right-aligned on every money/quantity cell |
| Color use | domain/status colour = meaning only (income, expense, saving, crypto, invest, good, critical); never decorative |

### WCAG AA fixes (measured on current tokens)

| Token | Today | Problem | Fix |
|---|---|---|---|
| `--muted-foreground` on `--muted`/`--secondary` | 4.39:1 | fails 4.5 | `240 3.8% 40%` → 6.0 on white, 5.5 on muted |
| `--destructive` as text on white / white on destructive | 3.76:1 | fails | `0 72% 51%` (≈`#dc2626`) → 4.83 |
| `--cat-expense` `#eb6834` as text | 3.2:1 | fails | keep as fill/bar; add `--cat-expense-text: #c2410c` (5.2) |
| `--cat-saving` `#eda100` as text | 2.2:1 | fails | add `--cat-saving-text: #8a5a00` (5.9) |
| `--cat-income` `#2a78d6` as text | 4.42:1 | borderline | add `--cat-income-text: #1f6bc4` (5.3) |
| `--status-good` `#0ca30c` as text | 3.35:1 | fails | add `--status-good-text: #0a7a0a` (5.5) |

Rules: fills/bars/chart marks (non-text, need 3:1) may use the bright tokens; **any text or number uses the `-text` variants**. Never convey state by colour alone: pair with an icon or sign (▲/▼, +/−). Dark mode values already pass (muted-fg 7.8:1); re-verify the new `-text` tokens in `.dark` (use the existing dark brights, they are lighter).

## 2. Typography

Keep the system sans stack already in use (no new webfont: avoids layout shift and bundle weight). Optional upgrade only if desired: Inter with `font-feature-settings: "tnum","cv11"`.

| Use | Size / weight |
|---|---|
| Page title | 20px / 600, tracking-tight |
| Section title | 14px / 600 |
| Body, table cell, input | **13px** / 400, line-height 1.4 (dense) |
| Label, column header | 12px / 500, `muted-foreground`, no uppercase shouting |
| KPI value | 24px / 600, `tabular-nums` |
| Floor | never below 12px |

## 3. Spacing and density (8px grid, compact scale)

`4 · 8 · 12 · 16 · 24 · 32`. Page padding 16 (mobile) / 24 (≥lg). Card padding 12–16. Gap between cards 12. Section gap 24.

| Control | Height |
|---|---|
| Table row | 36px (compact toggle: 28px) |
| Input / select / button (default) | 32px |
| Button `sm` | 28px |
| Icon button | 32px visual, **hit area ≥ 40px** via padding on touch (`pointer: coarse` → 44px) |

## 4. Components

Existing, keep and align to the tokens above: Button, Input, Textarea, Select, Combobox, Dialog, Sheet, Tabs, Card, Badge, Tooltip, Popover, Dropdown, Sidebar, Skeleton, Progress, Breadcrumb.

**Missing for the target use case (add via shadcn CLI, tsx):**

1. `table.tsx` — sticky header, 36px rows, zebra off, hover `bg-muted/50`, numeric cols right-aligned, `<caption>`/`aria-label`, `scope="col"`.
2. `form.tsx` + `checkbox`, `switch`, `radio-group` — visible label above field, helper text under, error text under field (`role="alert"`, `aria-describedby`), never placeholder-as-label.
3. `toggle-group` (density switch), `pagination` (reuse existing Elements/Pagination logic).

Do not rewrite the legacy `assets/theme/tailwind/js/components/Elements/*`; migrate screen by screen when touched, to avoid a big-bang diff.

### Data table
Toolbar (search + filters + density toggle + export) → table → footer (count, pagination). Column headers sortable via real `<button>` with `aria-sort`. Empty state with one action; loading = Skeleton rows (reserve height, no layout shift). Selected row: left 2px primary bar + `bg-accent`. Row actions in a dropdown, visible on focus as well as hover.

### Forms
Single column ≤ 480px field width, 2 columns only in dialogs ≥ md. Group with section titles, not boxes. Validate on blur, error summary on submit with focus moved to first invalid field. Primary action bottom-right, destructive actions separated and confirmed.

### Dashboard
KPI strip (4–6 tiles, value + delta + sparkline optional) → charts (recharts, `--series-*`, direct labels or legend, data table alternative via `aria-label`/hidden table) → table. Max 2 chart types per view.

## 5. Interaction and motion (dial 2)

Hover/focus transitions 120–150ms `ease-out`, colour/opacity only; no animating width/height. Dialog/popover 150ms fade+scale 0.98. Honour `prefers-reduced-motion` (tailwindcss-animate: use `motion-safe:`). **Focus ring**: 2px `--ring`, offset 2px, always visible, never `outline-none` without replacement; ring must hit 3:1 against adjacent colours. Skip GSAP scroll reveal on app pages (it was suggested for marketing pages, not data views).

## 6. Layout

App shell: existing sidebar (member navy / admin neutral via `.theme-admin`), content `max-w-none` for tables, `max-w-3xl` for forms. Breakpoints 375 / 768 / 1024 / 1440; tables scroll horizontally inside their own container with a sticky first column, never the page.

## 7. Pre-delivery checklist

- [ ] All text ≥ 4.5:1 (large ≥ 3:1), UI borders/icons/focus ≥ 3:1, in light **and** dark
- [ ] State not by colour alone; icons from lucide only, no emoji
- [ ] Every interactive element keyboard reachable, visible focus, `cursor-pointer`
- [ ] Icon-only buttons have `aria-label`; tables have header scope; forms have labels and linked errors
- [ ] Numbers `tabular-nums`, right-aligned; no body text < 12px
- [ ] No layout shift on load (skeletons), no horizontal page scroll at 375px
- [ ] `prefers-reduced-motion` respected; transitions 120–200ms
- [ ] Props, API payloads and Twig `data-*` contracts unchanged

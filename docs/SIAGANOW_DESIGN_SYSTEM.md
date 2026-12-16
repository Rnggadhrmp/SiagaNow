# SiagaNow website design system

Redesign Batch 01. Shared public and signed-in Laravel website. Figma frames were unavailable, so the batch uses the brief’s provisional palette and existing scenic assets.

| Token | Value | Application |
|---|---|---|
| Forest / deep forest | #064E3B / #06382D | Navigation, introductions, footer |
| Emerald / action emerald | #059669 / #047857 | Accent / readable foreground and active states |
| Mint / paper | #D1FAE5 / #F8FAF9 | Supporting surfaces / panels |
| Ink / muted | #172B25 / #49645A | Text / secondary metadata |
| Neutral border | #CBDDD4 | Surface separation |
| Warning / danger / unknown | #854D0E / #991B1B / #49645A | Pending or caution / danger or rejection / unavailable |
| Keyboard focus | #F0B429 | High-visibility ring on dark surfaces, forest outer ring on form controls |
| Type | Inter, Segoe UI, system sans-serif | Local font fallback, 15px body and fluid display sizing |
| Spacing | 4, 8, 12, 16, 24, 32 px | Common gaps and padding |
| Radii | 8, 12, 16 px | Controls, cards and panels |
| Shadow | 0 2px 6px rgb(6 56 45 / .06) | Card separation |
| Container widths | 880, 960, 1100, 1350 px | Reading, notification, standard and wide layouts |

The canonical token block is in `public/css/siaganow-design.css`. The auth and landslide CSS files retain layout-specific styles. Legacy aliases support existing Blade pages.

- Reuse `x-page-intro` for the title and optional action or scope marker. Dashboard actions have a mint primary button and an outlined companion.
- Keep form labels visible through validation. Use the existing alert messages and field errors. Preserve the form control type and ID when changing styling.
- Use `.sn-status` for text labels with optional warning, danger or success colors. A model result and an official warning retain separate labels. Unknown, unavailable, empty, loading and error retain their existing text and visibility behavior.
- Use the shared site navigation, its eight-destination preparedness menu and the in-flow site footer. Auth has its existing account footer. Keep keyboard access and reduced-motion support.
- Use the same color roles and spacing scale in later admin and Flutter work, with platform-specific controls and verified contrast.

## Previous reference

# SiagaNow Design System

Status: **Foundation established; Risk Check and Report are the approved pilot pages** (B-04.1.22, 2026-12-04).
Visual reference: the approved Login/Register implementation from B-04.1.20.2.
Scope: public website and authenticated user pages. Admin dashboard is separate.

This is a practical reference for future implementation sessions. Values are CSS custom properties in `public/css/siaganow-design.css`; components are scoped, not global overrides.

---

## 1. Principles

- Deep forest/emerald brand, mint supporting surfaces, neutral paper content.
- Georgia display headings, Segoe UI body text. No new fonts or libraries.
- Compact, calm functional pages; gradients only for emphasis.
- Semantic hazard/status colors are never replaced by brand gradients.
- Preserve scenic artwork, existing navigation, and keyboard focus behavior.
- Reuse existing tokens; do not create a third color vocabulary.

## 2. Color tokens

| Token | Value | Use |
|---|---|---|
| `--sn-forest` | `#01543F` | Primary brand, primary actions |
| `--sn-forest-deep` | `#063E32` | Headings, dark surfaces, focus outer ring |
| `--sn-moss` | `#23634E` | Secondary brand accents |
| `--sn-emerald` | `#0b795d` | Gradient end, success/active accents |
| `--sn-emerald-bright` | `#16a875` | Emphasis accents (sparingly) |
| `--sn-sage` | `#CCEFDE` | Mint chips, icon surfaces |
| `--sn-cream` | `#e7f3eb` | Page background family |
| `--sn-paper` | `#f7fbf8` | Neutral content surface, focus inner ring |
| `--sn-ink` | `#173d33` | Body text |
| `--sn-muted` | `#526f65` | Secondary text |
| `--sn-line` | `#b9d9c8` | Borders/dividers |
| `--sn-ochre` | `#b76e35` | Warning/pending |
| `--sn-danger` | `#dc4c50` | Danger/rejected |
| `--sn-surface` | `rgba(247,251,248,.94)` | Standard cards |
| `--sn-surface-raised` | `rgba(255,255,255,.97)` | Raised cards |
| `--sn-surface-mint` | `rgba(217,240,229,.84)` | Supporting/mint panels |
| `--sn-surface-panel` | `rgba(247,251,248,.94)` | Page panels |

Compatibility aliases (`--forest`, `--ink`, `--muted`, `--dark`, `--mint`) remain for legacy pages. New work should use `--sn-*`.

## 3. Brand gradient

```css
--sn-gradient-brand: linear-gradient(135deg, #063e32 0%, #01543f 46%, #0b795d 100%);
```

**Use for:** page introductions/heroes, important branded summary panels, primary emphasis surfaces.

**Do not use for:** form bodies, inputs, reading content, tables, maps, notification lists, status badges, detailed information cards, or any hazard/severity encoding.

Text on the gradient: `--sn-brand-text` (`#f7fbf8`), supporting `--sn-brand-text-muted` (`#eaf6ef`). Minimum computed contrast at the lightest gradient endpoint is about **5.4:1 for the title** and **4.9:1 for supporting text**; the chip uses a dark translucent pill for ≥7:1.

## 4. Typography

| Token | Value | Use |
|---|---|---|
| `--sn-font-display` | `Georgia, "Times New Roman", serif` | Page titles, editorial headings |
| `--sn-font-body` | `"Segoe UI", Arial, sans-serif` | Body, labels, controls |
| `--sn-text-eyebrow` | `12px` | Uppercase kickers |
| `--sn-text-small` | `13px` | Meta, chips, helper text |
| `--sn-text-body` | `15px` | Body copy |
| `--sn-text-display` | `clamp(28px, 3.2vw, 38px)` | Page-intro title |

Rules: no embossed text shadows; labels permanently visible; body line-height 1.5–1.65; headings line-height 1.1–1.2.

## 5. Spacing

`--sn-space-1..6` = 4 / 8 / 12 / 16 / 24 / 32px. Section rhythm uses `--sn-space-section: clamp(24px, 4vw, 48px)`.

- Page intro → content: 20px.
- Form group gap: 14px; group padding 14–18px.
- Card padding: 16–24px.
- Mobile: reduce decorative space before reducing text size.

## 6. Controls, radii, shadows

| Item | Value |
|---|---|
| Standard control height | `--sn-control-height: 46px` |
| Large control height | `--sn-control-height-lg: 50px` |
| Input/button radius | 10px |
| Card radius | `--sn-radius-card: 12px` |
| Panel radius | `--sn-radius-panel: 16px` |
| Intro radius | `--sn-radius-intro: 18px` |
| Card shadow | `--sn-shadow-card: 0 3px 12px rgba(6,62,50,.09)` |
| Hover shadow | `--sn-shadow-hover: 0 5px 16px rgba(6,62,50,.12)` |
| Intro shadow | `--sn-shadow-intro: 0 18px 45px rgba(4,55,43,.18)` |

Focus indicator (preserved from B-04.1.20): paper inner outline + forest-deep outer ring, 3px each; forced-colors fallback uses `CanvasText`.

## 7. Containers

| Token | Value | Use |
|---|---|---|
| `--sn-container-reading` | `880px` | Article/notification detail |
| `--sn-container-notice` | `960px` | Notification centre |
| `--sn-container-standard` | `1100px` | General informational pages |
| `--sn-container-wide` | `1350px` | Maps, dashboards, complex forms |
| `--sn-gutter` | `clamp(16px, 2.5vw, 32px)` | Responsive gutters |

Intentional differences remain (reading vs wide). Do not force one width on every page.

## 8. Page intro component

`resources/views/components/page-intro.blade.php`

```blade
<x-page-intro
    id="example-page-title"
    eyebrow="Kategori"
    title="Judul Halaman"
    description="Deskripsi singkat."
>
    <x-slot:actions>
        <span class="sn-page-intro-chip">Label</span>
    </x-slot:actions>
</x-page-intro>
```

Props: `eyebrow`, `title` (required), `description`, `id`, `compact`.
Slots: `icon`, `meta`, `actions`.
Behavior: one `h1`, `aria-labelledby`, responsive padding, gradient background, white title, near-white supporting text, compact mobile.

Do not use the gradient intro as an oversized hero on dense functional pages; keep it compact.

## 9. Components and patterns

- **Panels:** neutral paper surfaces with 16px radius and subtle shadow; mint panels for supporting/grouped content.
- **Buttons:** primary forest fill, 46px height, 10px radius; secondary outlined/white with brand text; no heavy shadows.
- **Form fields:** 46–50px height, 10px radius, visible labels, readable placeholders, `:focus-visible` dual ring, `:user-invalid` danger border.
- **Status/warning:** use semantic amber/red/green/neutral with text labels; never gradient-encode severity.
- **Maps:** keep Leaflet panes neutral; container radius 12px; maps are the primary visual on Risk Check/Report/Maps.
- **Toolbars/chips:** mint/paper surfaces; density appropriate to the task.

## 10. Accessibility requirements

- Maintain the B-04.1.20 focus indicator on all interactive controls.
- Text contrast ≥4.5:1 for normal text, ≥3:1 for large text.
- Touch targets ≥44px where practical; never below 24px without spacing exception.
- Labels permanently visible and associated with inputs.
- Errors use text plus `role="alert"`; add `aria-invalid`/`aria-describedby` where server validation applies.
- Do not convey hazard/status by color alone.
- Preserve reduced-motion behavior and keyboard Escape/focus behavior.

## 11. Intentional exceptions

- **Authentication pages:** dedicated minimal deep-green copyright footer; no shared navbar. Do not copy this footer to content pages without a product decision.
- **Notification detail:** narrower 880px reading measure.
- **Maps and complex forms:** wide 1350px container.
- **Homepage/legacy pages:** existing page-specific layouts remain until migrated.

## 12. Pilot implementation (B-04.1.22)

- `/risk-check`: gradient intro; neutral map/address panels; mint supporting panels; neutral result cards; semantic BMKG warning colors retained; 46–50px controls; mobile spacing reduced.
- `/report`: gradient intro with chip; neutral form/location panels; mint form groups; neutral upload area; primary submit action; reduced mobile spacing.
- Both preserve map functionality, form IDs/names, validation, submission logic, uploads, AI hooks, and the B-04.1.20 focus ring.
- No horizontal overflow at 1440/1366/1024/768/390/360/320. Document heights generally reduced on mobile; Report desktop increased ~16px due to the taller intro, with no readability loss.

## 13. Migration roadmap

1. **Batch 2 (next):** Maps, Profile, Report Status, Notifications, Notification Detail. Apply intro/panel/control tokens; keep notification reading width.
2. **Batch 3:** News Listing, News Detail, Flood/Landslide education, Statistics, Guide, and the eight Informasi & Kesiapsiagaan destinations.
3. **Batch 4:** Shared navbar/footer and mobile navigation; compact mobile footer decision; reduce mobile nav height.
4. **Batch 5:** Remove duplicated page-level nav CSS/JS and consolidate remaining legacy `sn-*` selectors.

Do not migrate the whole site automatically; verify each batch at six widths.

## 14. Known backend dependencies (unchanged)

- Risk Check results/scoring remain placeholder (A-01).
- Notification detail is a state-changing GET (A-04).
- Risk Check location actions write weather-warning rows before explicit save (A-05).
- Profile has no edit route (A-06).
- Report Status lacks detail/status differentiation (A-07).
- Report casualty defaults to zero for unknown (A-08).
- B-04.1.14.1 news asset remains missing; authenticated device/screen-reader verification remains outstanding.

## 15. References

- `docs/B-04.1.19_GLOBAL_DESIGN_AUDIT.md`
- `docs/B-04.1.21_AUTHENTICATED_PAGE_AUDIT.md`
- `public/css/siaganow-design.css`
- `resources/views/components/page-intro.blade.php`

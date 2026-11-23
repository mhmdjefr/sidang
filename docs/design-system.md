# Design System

Use these rules for feature-page content and controls. Apply them with page-scoped styles; do not change the shared shell or sidebar unless explicitly requested.

## Typography

- Font family: Arimo.
- Page title / H1: 24px, bold, `#004684`.
- Section title / H2: 18px, bold, `#004684`.
- Body and field values: 14px, regular, `#000000`.
- Descriptions and secondary text: 12px, regular, `#64748B`.

## Colors

- Primary: `#004684`.
- Secondary and table/form borders: `#E8F1FA`.
- Danger: `#DC3545`.
- Description text: `#64748B`.
- Light background: `#F8FAFC`.
- Surfaces: `#FFFFFF`; standard text: `#000000`.

Do not introduce extra accent colors; use the palette and neutral surface/text colors above.
Keep the existing sidebar and shared layout styling unchanged to preserve the established navigation style.

## Layout and components

- Main content fills the available width inside the app shell, following the Komite pages; do not cap it at 1020px or 1440px.
- Tables fill the available content width; headers use `#E8F1FA`, 12px bold uppercase text in primary.
- Table cell vertical padding: 8px.
- Modal width: 828px; primary outer surface with a white body/card.
- Apply an 8px corner radius consistently to containers, cards, tables, modals, inputs, badges, and buttons.
- Truncate overflowing single-line text with an ellipsis.

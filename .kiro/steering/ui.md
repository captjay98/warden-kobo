---
inclusion: fileMatch
fileMatchPattern: ["**/resources/views/**", "**/*.css", "e2e/**", "docs/ui/**"]
---

# UI

- Build every screen to its mock the first time: `docs/ui/mocks/waybill-safe.html` and `docs/ui/mocks/input-run.html`, with `docs/ui/screens.md` for the screen list. Where a mock and screens.md disagree about a value, the mock wins. No plain version first.
- Tokens only. Take token names and values from the `:root` block of the app's mock into `resources/css/theme.css`; views and CSS use `var(--token)`. No literal colours, no literal font stacks outside the theme file. Light theme only.
- Fonts are self-hosted (Latin subset); `font-src 'self'`. No third-party fonts.
- Design at 390px first; check 360px; interactive targets at least 44px; no horizontal scroll. Nothing below 12px type.
- Status is never shown by colour alone: always a text label or icon. Icons come from the shared outline sprite, no emoji.
- Use the package components (`<x-wk::...>`); app skins only through the theme.
- Naira amounts, hashes, codes and accounts use the mono face.

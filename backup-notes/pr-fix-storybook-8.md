Meck theme Storybook 8.6.

- The 17 `.stories.mdx` files become `.stories.js` (the examples) plus `.mdx` (the docs text, attached with `<Meta of>`). Grid docs pages are named "Grid guide" so they don't clash with each card's own Docs page.
- Storybook packages move to 8.6 (React 19 support); `@storybook/addons` is replaced by `@storybook/manager-api`; blocks, preview-api, theming and addon-viewport are listed directly.
- `main.js` picks up docs-only `.mdx` files.
- The theme's `package.json` is rebuilt from `yarn.lock` and kept in git.

Brought up to date with `main` (no conflicts). Only the theme's Storybook files change; nothing the sites run.

**Checked:** every changed story file parses and its imports point to real files. Storybook itself has not been built from this branch; run `yarn install` and `yarn storybook` in the theme to try it.

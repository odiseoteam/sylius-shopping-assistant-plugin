import { cpSync } from 'node:fs'
import { join } from 'node:path'
import { defineConfig } from 'vitepress'
import llmstxt, { copyOrDownloadAsMarkdownButtons } from 'vitepress-plugin-llms'

const site = 'https://docs.shopping-assistant.odiseo.io'
const repository = 'https://github.com/odiseoteam/sylius-shopping-assistant-plugin'
const getPro = 'https://odiseo.io/en/contact-us?utm_source=docs&utm_medium=nav&utm_campaign=sylius-shopping-assistant-plugin'

const pro = (text: string) => `${text} <span class="pro-badge">Pro</span>`

const description = 'A shopping assistant for Sylius 2: it searches the catalog, fills the cart, quotes shipping, answers policies and tracks orders, grounded in the store\'s own data.'

const llmsDetails = `
The free plugin is \`odiseoteam/sylius-shopping-assistant-plugin\` (MIT). Shopping Assistant Pro is \`odiseoteam/sylius-shopping-agent-plugin\`, a paid add-on that requires it: handoff to a person, WhatsApp, editing in the admin, Elasticsearch and Sylius CMS.

- To choose an edition, read "Is it for your store?" and "Free and Pro".
- To install it, follow "Installation" (free) or "Installing Pro" (both plugins at once), not both, and run the check at the end of each step.
- Pages and sections marked Pro need a license.
`.trim()

export default defineConfig({
  title: 'Sylius Shopping Assistant',
  description,
  base: '/',
  cleanUrls: true,
  lastUpdated: true,
  sitemap: { hostname: site },
  srcExclude: ['parts/**'],
  markdown: {
    config: (md) => { md.use(copyOrDownloadAsMarkdownButtons) },
  },
  vite: {
    plugins: [
      // /llms.txt, /llms-full.txt and each page as Markdown.
      llmstxt({
        domain: site,
        ignoreFiles: ['parts/**'],
        injectLLMHint: false,
        customTemplateVariables: { description, details: llmsDetails },
      }),
    ],
  },
  // The Markdown of a section's index is written as /pro.md; the pages link to /pro/index.md.
  buildEnd: ({ outDir }) => {
    for (const section of ['pro', 'teaching', 'extending']) {
      cpSync(join(outDir, `${section}.md`), join(outDir, section, 'index.md'))
    }
  },
  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' }],
  ],

  themeConfig: {
    logo: '/logo.svg',
    search: { provider: 'local' },
    outline: [2, 3],

    nav: [
      { text: 'Getting started', link: '/getting-started/is-it-for-you' },
      { text: 'Features', link: '/features/assistant' },
      { text: 'Teaching it', link: '/teaching/' },
      { text: 'Free and Pro', link: '/pro/' },
      {
        text: 'Reference',
        items: [
          { text: 'Configuration', link: '/configuration/reference' },
          { text: 'Extending', link: '/extending/' },
          { text: 'Console commands', link: '/operations/console' },
          { text: 'Troubleshooting', link: '/operations/troubleshooting' },
          { text: 'Upgrading', link: '/project/upgrading' },
        ],
      },
      { text: 'Get Pro', link: getPro },
    ],

    sidebar: [
      {
        text: 'Getting started',
        items: [
          { text: 'Is it for your store?', link: '/getting-started/is-it-for-you' },
          { text: 'Free and Pro', link: '/pro/' },
          { text: 'Requirements', link: '/getting-started/requirements' },
          { text: 'Installation', link: '/getting-started/installation' },
          { text: pro('Installing Pro'), link: '/getting-started/installation-pro' },
          { text: 'Installing with an AI agent', link: '/getting-started/with-ai' },
          { text: 'Connecting the model', link: '/getting-started/model' },
          { text: 'Your first conversation', link: '/getting-started/first-conversation' },
        ],
      },
      {
        text: 'Features',
        items: [
          { text: 'What the assistant does', link: '/features/assistant' },
          { text: 'Conversations and statistics', link: '/features/conversations' },
          { text: pro('Handing off to a person'), link: '/features/handoff' },
          { text: pro('Selling on WhatsApp'), link: '/features/whatsapp' },
          { text: pro('Elasticsearch and CMS'), link: '/features/search-and-cms' },
          { text: 'Admin API', link: '/features/admin-api' },
        ],
      },
      {
        text: 'Teaching the assistant',
        items: [
          { text: 'Where to improve what', link: '/teaching/' },
          { text: 'Rules', link: '/teaching/rules' },
          { text: 'Knowledge', link: '/teaching/knowledge' },
          { text: 'Selling style', link: '/teaching/selling-style' },
          { text: pro('Editing in the admin'), link: '/teaching/admin' },
          { text: 'Evals', link: '/teaching/evals' },
        ],
      },
      {
        text: 'Operations',
        items: [
          { text: 'Spend caps and limits', link: '/operations/spend' },
          { text: 'Restricted launch', link: '/operations/restricted-launch' },
          { text: 'Privacy', link: '/operations/privacy' },
          { text: 'Logging', link: '/operations/logging' },
          { text: 'Console commands', link: '/operations/console' },
          { text: 'Troubleshooting', link: '/operations/troubleshooting' },
        ],
      },
      {
        text: 'Adapting it',
        items: [
          { text: 'Configuration reference', link: '/configuration/reference' },
          { text: 'Environment variables', link: '/configuration/environment' },
          { text: 'Extending', link: '/extending/' },
          { text: 'Replacing a part', link: '/extending/replacing-parts' },
          { text: 'Knowledge sources', link: '/extending/knowledge-sources' },
          { text: 'The widget', link: '/extending/widget' },
          { text: pro('Handoff paths and notices'), link: '/extending/handoff' },
        ],
      },
      {
        text: 'Project',
        items: [
          { text: 'Upgrading', link: '/project/upgrading' },
        ],
      },
    ],

    socialLinks: [
      { icon: 'github', link: repository },
    ],

    editLink: {
      pattern: `${repository}/edit/master/docs/:path`,
    },

    footer: {
      message: 'Free plugin released under the MIT License. Shopping Assistant Pro under a commercial license.',
      copyright: 'by <a href="https://odiseo.io/en?utm_source=docs&utm_medium=footer&utm_campaign=sylius-shopping-assistant-plugin" target="_blank">Odiseo</a>',
    },
  },
})

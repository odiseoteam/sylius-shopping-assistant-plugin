# Changelog

All notable changes to this project are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.8.0] - 2026-12-30

### Added

- Extension points for a package built on the plugin: `ConfigurationExtenderInterface` (its
  configuration sections, resources, translations and services, through
  `OdiseoSyliusShoppingAssistantExtension::addExtender()`), `WidgetContributorInterface` (its
  Stimulus controllers, translation keys and values in the widget), the widget's `agent-chat:card`
  event for a card it does not know, `GuestConversationsClaimed`, and `AdminMenuListener::SECTION`.
- `Settings\ContactLinks`: the contact links a channel shows (the configured `contact.links` or,
  without them, its contact email and phone), as a service.
- `Product::$imagePath`: the image's path, beside its URL.
- The documentation site: <https://docs.shopping-assistant.odiseo.io>.

### Changed

- Requires `odiseoteam/ai-conversational-agent-bundle` 0.5.4: with an older one, a long prompt is
  counted at the short-prompt price and the spend caps let through more than their amount.
- Product URLs are absolute (`ProductMapper`).
- One migration per platform: `Version20261217120000` (MySQL) and `Version20261217120001`
  (PostgreSQL) create the whole schema and replace the earlier ones. A database that ran the
  earlier ones has the same schema: mark the two new versions as executed and remove the old ones
  from the migrations table.
- `RegisterDefaultAdaptersPass` binds a port only when no alias is set before it.
- The launcher is a white pill, wide like a field to type in, with a speech bubble in a round
  badge and "Ask the assistant", or "Ask {name}" with the name the channel sets; a store renames it
  through the `widget.launcher` translation. On a desktop it no longer folds; on a phone it folds
  to its badge while the reader scrolls down and opens again going back up or once they stop. The
  nudge shows a few seconds into a product or category page instead of when the launcher folds.
  Its colors come from `--sa-launcher-bg`, `--sa-launcher-bg-hover`, `--sa-launcher-ink`,
  `--sa-launcher-border`, `--sa-launcher-badge-bg` and `--sa-launcher-badge-ink`.
- The conversations grid is at `/admin/shopping-assistant/conversations`, beside the statistics
  (was `/admin/conversations`). The route names do not change.
- The plugin installs the core from Packagist like any other dependency: `composer.json` has no
  path repository and `compose.override.dist.yml` no longer mounts a local checkout of it.

### Fixed

- After a cart change the assistant reads the cart's items, shipping, discount and total, instead
  of the total alone. With the total alone it took the shipping for a difference it couldn't
  explain to the customer.
- A restored conversation waits for every Stimulus controller of the widget, so a card another
  package draws is not lost on a page change.
- An eval case whose customer `has_order` in a shipping state errored on a store with no order in
  it, as on Sylius' fixtures: the latest order of a shop user takes that state for the case, and
  the case's transaction undoes it.

## [0.7.0] - 2026-12-14

### Removed

- Support for Sylius 2.0 and 2.1: the plugin requires `sylius/sylius` `^2.2`. Every 2.0 and 2.1
  release has open security advisories.

## [0.6.1] - 2026-11-24

### Changed

- The statistics show the conversations awaiting payment as a line under **Purchased**, linked
  to the grid, instead of a card of their own. The `awaiting_payment` statistics hook is gone;
  the card macro takes a `note`.

## [0.6.0] - 2026-11-23

### Added

- Line attribution: each add to the cart, or raised quantity, records the order line and the
  units the assistant put in (`odiseo_shopping_agent_order_item`, resource `order_item`). The
  assisted revenue adds those units' share of each line, with its discounts and without
  shipping, instead of whole orders. Migrations `Version20261123120000` (MySQL) and
  `Version20261123120001` (PostgreSQL); the table starts empty.
- The **Awaiting payment** stage, a statistics card for it and a grid filter option.
- `stage` and `orderNumbers` in the admin API's conversations.
- The conversation detail lists the orders with the assistant's lines and the units of each.

### Changed

- The stage is read from the attributed lines and the linked cart: a later cart no longer hides
  an earlier order. **Purchased** (`ordered`) now needs the payment through or authorized; a
  placed order not paid yet is **Awaiting payment**. "Placed an order" in the statistics is
  "Purchased".
- `ConversationStage::condition()` takes the conversation's alias and the attributed line's
  class, instead of the order's alias. `ConversationStatisticsProvider` takes the line's class
  instead of the order's. `OrderAttributorInterface` adds `attributeItem()`.
- `AgentConversationRepository::findCreditedFor()` returns the conversation whose line in that
  order was touched last.
- Requires `odiseoteam/ai-conversational-agent-bundle` 0.5.2: with an older one, a cart the
  agent creates during a turn does not stay with the visitor and the next turn starts another.

### Fixed

- The admin API listed no conversation, and showed none, when one was linked to a cart: a cart
  has no token to build the order's IRI. A conversation now shows `orderNumber` instead of
  `order`, `null` while the order is still a cart.

## [0.5.0] - 2026-11-11

### Added

- A read-only admin API for the conversations and their messages, registered only when the store
  runs Sylius' API. The messages come as the transcript the admin shows; the session id, the
  runtime state and the messages' payload are never serialized.

### Changed

- Requires `odiseoteam/ai-conversational-agent-bundle` 0.5: a skill declares the tools it needs.
- The sales card in the statistics shows the average order under the number of orders, in place
  of its own card.

## [0.4.2] - 2026-11-06

### Added

- The widget announces what the person does in `agent:activity`, so a store can measure the chat:
  opening it, sending a message, the products shown and a click on one. It never carries what they
  wrote. `agent:cart-updated` adds `added`, what went in the cart from the button or the assistant.

## [0.4.1] - 2026-11-03

### Added

- The admin transcript lists the products each card and cart change named: thumbnail, name
  linked to the product, the variant and quantity, and the pick's reason. A product no longer in
  the catalog shows its code. A plan shows its steps with their products, and an order card its
  number, linked when the order is the conversation customer's, with the summary and next step.
- The admin deletes conversations, one at a time or in bulk, with their messages.

## [0.4.0] - 2026-10-29

### Added

- Product cards show the average of the accepted reviews and how many there are, and the model
  gets them as `rating` and `review_count` in search results and details.
- A bubble over the folded launcher offers help (`widget.nudge.text`), once per visit: opening
  the chat or its X hides it until the next one.
- `odiseo_shopping_assistant.shop.widget.foot` hook under the composer, empty, for the store's notes.
- `--sa-launcher-right` and `--sa-launcher-bottom` to move the launcher, e.g. over a fixed bar.
- Restricted access for a launch (`access.*`): the token in the query string opens the assistant
  for that session. A new token closes the sessions the old one opened, and only a response to a
  session with access is `private, no-store`.
- Monthly spend cap (`budgets.monthly_usd`).
- While the day or month cap is reached the widget is not rendered, so the store can show its own
  chat with `odiseo_shopping_assistant_enabled()`.
- Once a cap is reached the composer gives way to a card: the cap's message (`error.limit.*`) as
  its title, `error.closed.text` and the store's contact, `contact.links`, buttons by name, the
  first one the main button, with an optional `detail` line and an icon taken from the link.
  Without links, the channel's email and phone number. A reload shows the composer again and the
  next message asks the server again.
- Errors that pass are a line in the turn: a retry, a wait with no retry (too many messages) or a
  dropped connection, apart in red.
- A retry answers the same question in place: the failed reply goes, no second bubble, and the
  request says `retry: true` so the server does not store the question twice. Only the last reply
  keeps its retry.
- `widget.link_hosts`: links in a reply to those hosts are clickable, bare URLs too, and `mailto:`
  and `tel:` only to the contact links.
- `widget.new_chat_button` to leave out the header button that starts a new conversation.
- The models each conversation used, in the conversation grid and detail.
- A round button above the composer that scrolls back to the latest message, shown while the
  reader is above it.
- `shop/launcher_icon.html.twig`: the launcher's icon, a chat bubble by default, for a store to
  override with its mark.
- The conversation opens with the shop's logo (`@SyliusShop/shared/logo.html.twig`). It stays when
  the welcome goes and when a new conversation starts.
- `--sa-on-primary` (text on a primary fill), `--sa-bubble`, `--sa-foot`, `--sa-line-strong` and
  `--sa-height`.

### Changed

- On mobile a carousel of products stacks as rows, with a thumbnail beside the name and price. In
  the wide window its grid has three columns.
- The launcher folds to its icon on desktop too, not only on mobile.
- A long answer stops scrolling once its start reaches the top of the thread, so it is read from
  its start; the jump button takes the reader to its end.
- Requires `odiseoteam/ai-conversational-agent-bundle` 0.4.
- One schema baseline per platform: `Version20261021120000` (MySQL) and `Version20261021120001`
  (PostgreSQL) create the whole schema.
- The widget is a window of 480 px in the corner instead of a 630 px rail at full height, so the
  shop stays in sight. Widened it is 880 px, the shop is not dimmed, and products show as a grid.
  On mobile it fills the screen, without the handle.
- The header shows every button, smaller and flat, and no title: the assistant's name now labels
  the dialog for screen readers.
- The launcher is white with the store's icon. `--sa-primary` follows the shop's `--bs-primary`
  and falls back to Sylius' green; `--sa-primary-deep`, `--sa-primary-soft` and the focus ring are
  derived from it.
- The starter chips and each turn's suggestions sit below the latest answer, stacked on the
  customer's side, and scroll with the conversation. A restored conversation shows its last turn's
  suggestions and no starter chips.
- The customer's messages are grey, so the primary color is left to actions.
- A product carousel has no frame around it and runs to the window's edges.
- The composer sits in its own band, with a round send button in the primary color.
- A product's attributes reach the model in their `position` order, as on the product page, so the
  store picks the ones a search result carries. `search_products` says a result is a summary, and
  to check `get_product_details` (attributes and description) before saying a product lacks a spec.
- The `educational` selling style is a list: it shows up to three of the guide's criteria as
  bullets with a format example, asks one per turn with a way out in the chips, and shows products
  once it has them all or the customer asks.

### Fixed

- A product with options and a single enabled variant is treated as a simple product: no options
  to choose, its only variant's values in `option_values`, "Add" on the card, and the cart and
  orders under the product's code. Before, `add_to_cart` held it to ask an option with one value.
- The schema migrations do nothing on the other platform instead of skipping, so
  `doctrine:migrations:migrate --all-or-nothing` commits.

### Removed

- The wide panel's veil and the mobile sheet's handle; the
  `odiseo_shopping_assistant.shop.widget.title` translation.

## [0.3.0] - 2026-10-21

### Added

- `Settings\ChannelPreferencesInterface`: whether the assistant runs on the current channel, the
  widget's texts and the selling style. `ConfiguredChannelPreferences`, the default, takes every
  channel as the configuration says; a package that stores per-channel settings replaces it.
- A "New conversation" button in the widget's header, shown once the thread has a message: it
  drops the thread and the session and brings back the welcome and the starter chips. The cart
  stays, and the old conversation is kept on the server. Disabled while a turn runs.
- `selling_style`: how the assistant sells, with or without guides. `educational`, the default,
  asks two or three of the guide's criteria before showing products in a category listed under
  Guides, shows what goes with something when it suggests it, and takes an amount needed from a
  guide or the product's details, never from memory; `off` leaves it out, `custom` takes the
  store's own paragraph, and `presets` rewrites any preset's paragraph (for example, to
  translate it).
- The store's guides are listed in the prompt through the core's guide index, with a line that
  says to read them with `search_knowledge`.
- `knowledge_dir` (default `config/shopping_assistant/knowledge`), forwarded to the core: Markdown
  policies and guides for `search_knowledge`, with `kind`, `when` and `enabled` in the front matter.
  A search returns whole sections and finds other forms of a word (accents, plurals, "return" for
  "returns"). The test application's knowledge replaces its two policy files.
- `presentation.chip_notes`: each card's tool description ends with a note on what the card
  already shows and which chips fit beside it (the core's `PresentationComponent::$chipNote`), so
  the chips stop repeating the card (the cart card's checkout button). The notes describe the
  plugin's cards; a store that changes a card replaces its note.
- `rules` is forwarded to the core: the store's behaviour rules, in the cached prompt. The test
  application has two.

### Changed

- Who the assistant talks with and what it does are no longer the store's: `identity.audience`
  is the plugin's ("a customer inside the store's app or website while they shop"; a store that
  sets it gets a configuration error), and the catalog, cart, orders and knowledge capabilities
  name their areas (`ScopedCapabilityInterface`), so the prompt says "Stay within shopping,
  planning, orders, and store terms". Remove `identity.audience` and `identity.scope` from the
  configuration.
- The tables take the plugin's prefix: `odiseo_agent_*` becomes `odiseo_shopping_agent_*`, and
  the spend entry gets a scope.
- The policy search moves to the core's knowledge base: `PolicyCapability` is
  `KnowledgeCapability` over the core's `KnowledgeBase`. The grounding lexicon (`policy_terms`,
  `policy_cues`) is unchanged.
- `search_policies` is `search_knowledge`, the name the rest of the code uses: it reads guides
  as well as policies. Its result lists `results`, each with an `id` (were `policies` and
  `policy_id`), and the widget's activity label is "Checking the store's information…". Rename
  the tool in eval cases (`calls_tool`, `first_tool`).
- Follows the core's interface renames (`CapabilityInterface`, `ContextProviderInterface`,
  `TurnHookInterface`, `ConsoleEnvironmentInterface`, `GraderInterface`…); the shop's
  `ConversationInitializer` implements `ConversationInitializerInterface` without an alias.
- The recipe sets the turn and the memory on Claude Haiku 5.5 (`claude-haiku-5-5`, the turn at
  `low` effort) instead of Sonnet 5 and Haiku 4.5, matching the core's new defaults; the test
  application's judge moves to Claude Sonnet 5.5.
- The `present_*` cards take the turn's chips in their own `suggestions` field, so a turn with a
  card ends in the card's round; `present_products`, `present_comparison` and `checkout` require it.
- The logging covers the core's `conversational_agent` channel and how to keep both channels out
  of the main log.

### Fixed

- The core's `ExecutorWording` is configured with named arguments. The positional list had
  shifted when the core added a text before `statusReader`, so the note for held chips read
  "the customer" and the status line was described as seen by "the visitor".

### Removed

- `policies_dir`, `Policy\PolicyReaderInterface`, `MarkdownPolicyReader`, `LexicalPolicyRanker`,
  `PolicyDocument` and `Model\Policy`: move the files to `knowledge_dir` and implement the core's
  `KnowledgeSourceInterface` for another source.

## [0.2.0] - 2026-10-03

### Added

- The recipe wires the memory extraction's platform and model to
  `SHOPPING_ASSISTANT_MEMORY_PLATFORM` and `SHOPPING_ASSISTANT_MEMORY_MODEL` (Anthropic and
  Haiku 4.5), so a store with only an OpenAI key moves it without editing the config.
- OpenAI as a platform for any role, through the bundle's adapter, and the test application
  configures it (`SHOPPING_ASSISTANT_TURN_PLATFORM=openai`).
- Evals: `agent:eval` runs the cases in `evals_dir` (`config/shopping_assistant/evals` by default)
  with the shop's preconditions (`customer`, `eval_products`, `out_of_stock`, `seen_products`,
  `cart`) and the cart keys (`cart_contains`, `cart_not_contains`, `cart_item_count`). The test
  application ships the first ten cases over Sylius' fixture catalog.
- Admin: conversations grid (filters by stage, channel, customer and date) and a read-only
  detail with the transcript, memory facts, customer and cart or order.
- Admin: statistics page per channel and period (conversations, carts, orders, revenue, average
  order value, spend).
- Conversations are persisted through Doctrine ORM as Sylius resources, with the channel, the
  customer and the order they led to; MySQL and PostgreSQL migrations.
- A guest's conversations and memory move to the customer on sign-in, including the implicit
  sign-in after registration, and follow the customer's cart.
- An order is attributed to the assistant when the cart the conversation touched is completed.
- Widget: full-height rail, wide mode and a cart button.
- `CHANGELOG.md` and `.gitattributes`, so dist archives leave the development files out.
- Sylius 2.3 in the CI matrix. The Behat configuration imports Sylius' suites as PHP (2.3) or
  YAML (earlier); the test application's frontend builds with Node 22.
- PHPUnit has one suite per directory (`unit`, `integration`, `functional`); `all` and
  `non-unit` are gone, so a plain run executes each test once.
- `CONTRIBUTING.md`; the README is an overview.

### Changed

- `models.turn` is `{platform, model, thinking_effort}`, as the bundle now takes it, and `prices`
  and `capabilities` are forwarded too. The recipe adds `SHOPPING_ASSISTANT_TURN_PLATFORM`
  (`anthropic`). Haiku 4.5 no longer needs the effort `off`.
- The test application's scripted provider is the platform `scripted`; `TEST_APP_MODEL_PROVIDER`
  names the platform of every role and `SHOPPING_ASSISTANT_TURN_PLATFORM`, when set, moves the
  turn.
- Comments, docblocks and the README are in English; one translation catalogue, `messages`.
- The fence around store data defaults to `storefront_data`, with a notice that names the
  catalog, cart, orders and pages; a store sets `fence` only to change it.
- The recipe wires the turn model, its thinking effort and the budgets to
  `SHOPPING_ASSISTANT_TURN_MODEL`, `SHOPPING_ASSISTANT_TURN_THINKING_EFFORT`,
  `SHOPPING_ASSISTANT_SESSION_BUDGET_USD` and `SHOPPING_ASSISTANT_DAILY_BUDGET_USD`, and no longer
  adds `ANTHROPIC_API_KEY`: the recipe of `symfony/ai-anthropic-platform` does.
- The widget's storage keys are `shopping_assistant.*`: open chats start a new conversation.
- Logs go to the `shopping_assistant` channel; the plugin no longer adds a handler for it. Route
  the channel in the application's Monolog configuration.
- The widget's twig hook is declared in `config/app/twig_hooks/shop/base.yaml`.
- The stage filter's template is declared in the grid configuration, so it renders with
  `sylius/grid-bundle` 1.13.
- Follows `odiseoteam/ai-conversational-agent-bundle`'s `PresentationRefusedException` rename.
- `NotOffered`, `SignInRequired` and `Unavailable` are now `NotOfferedException`,
  `SignInRequiredException` and `UnavailableException`.
- Shop and admin are apart: the widget, showcase and activity indicator templates are under
  `templates/shop/`, the shop controllers under `Controller\Shop`, and the routes are
  `config/routes/shop.yaml` and `config/routes/showcase.yaml` (were `config/routes.yaml` and
  `config/routes_dev.yaml`).
- Everything but the configuration root uses the `odiseo_shopping_assistant` prefix (was
  `odiseo_sylius_shopping_assistant`): service ids and parameters, resources and their
  permissions, routes, grids, twig hooks and components, and translation keys. The configuration
  stays under `odiseo_sylius_shopping_assistant`. Rename the permissions in existing
  administration roles.
- The rate limiter of the card's "Add" button is `odiseo_shopping_assistant_cart_action` (was
  `agent_cart_action`); the core's are now `odiseo_agent_*`.
- Classes moved: `ShoppingAssistantConfig` to `Config`, `ConsoleShopSession` to `Console`,
  `ProductCard` to `Capability\Presentation`, and `Capability\Provenance` is now
  `Session\ShopProvenance`. The plugin's `Model\Scalar` is gone; it uses the bundle's.
- Each card of `PresentationCapability` is its own class under `Capability\Presentation`
  (`ProductsComponent`, `ComparisonComponent`, `PlanComponent`, `GuideComponent`); the tools the
  model sees do not change.
- The memory extraction prompt is `prompts/memory_extraction.md` (was under `src/`).
- Requires `gedmo/doctrine-extensions` 3.22.2 or later, which parses its own `@template`; the
  workaround that disabled Symfony's docblock type extractor is gone.
- The memory extraction prompt follows the reference's template: it keeps standing facts only,
  leaving out the occasion, budget or style of one purchase and a death or a loss.
- An empty search tells the model to retry more broadly before saying the item is not carried,
  and a constraint the records don't settle (a colour not listed) is shown as unknown on the
  closest items instead of hiding them.

### Fixed

- The test application sets `cache_retention: none` on the Anthropic platform, so only the
  assistant's own cache breakpoints reach the request.
- The Doctrine search matches the names of a product's categories, so "dress" in Dresses finds
  dresses whose own text never says "dress".

## [0.1.0] - 2026-09-18

First release: catalog, cart, orders, policies and fulfillment capabilities over Sylius, product
cards with provenance, the chat widget with streaming and progressive cards, the "Add" button,
the showcase, and the Doctrine catalog and Markdown policy readers.

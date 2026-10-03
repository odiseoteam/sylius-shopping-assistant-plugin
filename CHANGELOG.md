# Changelog

All notable changes to this project are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

<!-- version unreleased -->
## [Unreleased]

### Added

- Extension points for a package built on the plugin: `ConfigurationExtenderInterface` (its
  configuration sections, resources, translations and services, through
  `OdiseoSyliusShoppingAssistantExtension::addExtender()`), `WidgetContributorInterface` (its
  Stimulus controllers, translation keys and values in the widget), the widget's `agent-chat:card`
  event for a card it does not know, `GuestConversationsClaimed`, and `AdminMenuListener::SECTION`.

### Changed

- One migration per platform: `Version20261217120000` (MySQL) and `Version20261217120001`
  (PostgreSQL) create the whole schema and replace the earlier ones. A database that ran the
  earlier ones has the same schema: mark the two new versions as executed and remove the old ones
  from the migrations table.
- `RegisterDefaultAdaptersPass` binds a port only when no alias is set before it.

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

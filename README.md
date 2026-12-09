## Installation
Install package using composer
```sh
composer require tweakwise/magento2-tweakwise
```
This will install tweakwise/magento2-tweakwise and tweakwise/magento2-tweakwise-export

Enable module(s) and run installers
```sh
php bin/magento module:enable Tweakwise_Magento2TweakwiseExport Tweakwise_Magento2Tweakwise
php bin/magento setup:upgrade
php bin/magento setup:static-content:deploy
```

## Configuration
When the extension is installed it is disabled by default. There are three different parts which can be enabled separately. Configuration can be found at Stores -> Configuration -> Catalog -> Tweakwise.

### Rundown of all possible settings
Below is a rundown of all configuration options

#### General:
1) Authentication key: This is used to communicate with tweakwise and determines your navigator instance, it should be the same as the key found in the navigator under `Connectivity > End points`.
2) Send analytics events to Tweakwise: Enables sending pageview/search/itemclick/addtocart/addtowishlist/purchase events to Tweakwise via the client-side Event Tag (a scout.js snippet loaded in the browser). No requests to Tweakwise's analytics API are made from this server.
3) Cookie name: Name of the cookie that holds the Tweakwise profile id. When analytics is enabled the cookie is managed automatically and this field can be left empty.
4) Internal traffic IP addresses: Comma-separated list of IP addresses that should be tagged as internal traffic. When a visitor's IP matches one of the configured addresses, all Tweakwise API requests triggered by that visit will include a `TWN-Source: Internal-Traffic` header. This allows you to filter out internal traffic (e.g. employees, testers) from Tweakwise Analytics reports. See [Tweakwise docs](https://docs.tweakwise.com/reference/identify-requests-as-internal-traffic) for details.
5) Grouped products: Enable this after the grouped export has been enabled and imported in tweakwise. This wil enable filtering based on variant data and enabled the product image to be controlled by tweakwise so that the correct color is shown based on selected filters. This requires the image url in tweakwise to be configured correctly. If this is not enabled and you've exported grouped products the catalog may be empty.
6) Language: The language used by the store, passed to Tweakwise to determine word conjugations and spelling corrections in search results.
7) API request timeout: Maximum duration of one gateway request in seconds (`tweakwise/general/timeout`, default 5). Previously this configuration path was ignored; existing explicitly saved values now take effect.
8) API connection timeout: Maximum time to establish a connection in seconds (`tweakwise/general/connect_timeout`, default 1), also bounded by the request timeout. Both timeout values must be positive integers.

#### API outage fallback
On a connection failure the primary gateway is skipped for five minutes, and the
request is retried on the fallback gateway at most once. Each asynchronous request
tracks the gateway it actually contacted, so concurrent requests cannot restart
the primary retry loop.

If the fallback connection also fails, a shared 30-second cooldown prevents new
page requests from contacting that gateway until the cooldown expires. The next
request then probes it again; the primary becomes eligible after its own
five-minute cooldown. These timers use Magento custom variables and are shared
across PHP workers. The first failing page still waits for the configured
deadlines (up to two request timeouts); a connection deadline alone does not
bound a server that connects but never responds.

For the rest of a failed page request, new API requests are skipped. Navigation
and search use Magento's original collection provider, optional search banners
and suggestions are omitted, and recommendation blocks use their existing native
fallback. Rendering an analytics request ID never initiates a navigation API
request. Magento's native search engine and indexers must be configured and
healthy for native search fallback to return products.

#### Layered Navigation (All settings depend on Enabled having value yes):
1) Enabled: Use tweakwise results in navigation, if disabled the standard magento navigation is used. Don't disable the anchor tag on main categories, this causes al products to be shown. The anchor tag can be disabled on sub-categories.
2) Hide facets with only one option: Given a result set from tweakwise in which a filter has only one option show that filter or not?
3) Use default magento filter renderer: Use Magento standard filter templates or use templates bundled by the module.
   If you want to make full use of the features provided by this module then this should be set to No (i.e. make use of tweakwise template files).
4) Ajax filtering: When enabled, filter results are fetched via AJAX instead of a full page navigation. Requires 'Use default magento filter renderer' to be set to No.
   The AJAX response determines URL values for parameters represented by the filter form, including unchecked or disabled filters. Unrelated query parameters, such as tracking tags, are retained when filters are removed.
5) Filter form: This depends on 'Use default magento filter renderer' having value No. Render all filters in a form with filter buttons so that the user can select a set of filters and then navigate to the result instead of immediately navigating to the results when a filter is clicked.
6) Filter url query parameters: Tweakwise filter urls will have all query parameters of the page in it so also the "cid" and utm_source parameters if present.
   You can determine in which way you want to filter these out (if any).
7) Filter url query arguments: This depends on 'Filter url query parameters' having any value not equal to 'Dont Filter'. This field specifies which parameters should be removed from the tweakwise filter urls.
8) Filter url query regex: Only visible when 'Filter url query parameters' is set to 'Regex'. Arguments matching this regex pattern will be filtered from the Tweakwise filter urls.
9) Url strategy: Has two options Query parameters and Seo path slug. If query parameters is selected then the tweakwise filter urls (and thus your navigation urls) will be constructed as
    `www.example.com/example-category?color=red`.
    
    If Seo path slugs is selected the url is constructed as `www.example.com/example-category/color/red`.
10) Category View: Determines the default category view layout used on category pages when Tweakwise layered navigation is active.
11) Use category URL from Tweakwise: When enabled, category facet links use the URL provided by Tweakwise in the navigation response instead of URLs generated by Magento. This reduces server-side computation and makes category URLs more predictable. Only applies on category pages, not on search results. Falls back to the standard Magento-generated URL when Tweakwise does not provide a link for an item.

#### Seo (All settings depend on Enabled having value yes)
1) Enabled: use Seo options yes or no.
2) Filter whitelist: A list of filters which should be indexable (all filters not selected here are not indexable). If a filter is marked as not indexable then its href attribute will be set to "#" its original url will be set in a data-seo-href attribute which will be used by javascript to navigate.
    Note that the category filter is always marked as indexable. This used to be a multiselect field containing magento attributes however tweakwise facilitates derived properties, these properties are not related to magento attributes and as such these filters would be not indexable.
    The field has changed to a comma separated text field so that these derived properties can be properly whitelisted.
    Attribute codes are matched case-insensitively, for both store configuration and category overrides.
3) Filter Values Whitelist: Allows whitelisting specific filter values (instead of entire filters). Specify filter code and value pairs comma separated, for example: `size=xs,size=s,size=m`. Only the specified values are indexable; all other values of that filter remain non-indexable.
    Both attribute codes and values are matched case-insensitively, for both store configuration and category overrides. For example, `Gepeld_ongepeld=Gepeld` also matches `gepeld_ongepeld=gepeld`.
4) Max allowed facets: This combines with the Filter whitelist setting. Filters are indexable if and only if they are in the whitelist and the selected filter count does not go above max_allowed_facets.
    The reason this is an AND check is because otherwise indexation will still happen on the non whitelisted filters and it is unclear which url is present (an arbitrary amount of filters could be selected).
    Suppose max allowed facet is 1 and only "size" is in the whitelist. Then filter "color" with value "red" is not indexable (since "color" is not in the whitelist).
    If we now allow the size filter to still be indexable then url example.com/category/color/red/size/M would be indexable whereas example.com/category/color/red is not which is incorrect.
    This would lead to infinite crawling on filter urls which is undesirable
4) Enable Paginated Canonical URLs: When enabled, the canonical tag in the page `<head>` is updated on AJAX pagination to include the current page parameter (e.g. `?p=2`) for page 2 and up. On filter-only navigation (page 1) the canonical is reset to the original, unfiltered category canonical, so filter combinations do not self-reference — this preserves the same protection against duplicate content and infinite crawling that `filter_whitelist` and `max_allowed_facets` provide for non-AJAX navigation. Only updates an existing canonical tag — if the page has no canonical tag (i.e. `catalog/seo/category_canonical_tag` is disabled), nothing is added.
    
#### Autocomplete (All settings depend on Enabled having value yes)
1) Enabled: Use tweakwise autocomplete results or not.
2) Use Suggestions Autocomplete: Use new suggestion api (Yes) or use the standard autocomplete api (No) 
3) Show products *: Show product suggestions in autocomplete results.
4) Show suggestions *: Show search suggestions in autocomplete results.
5) Show parent category **: Show the parent category name alongside suggestion results.
6) Stay in category: Use the current category when getting autocomplete results.
7) Maximum number of results *: At most this many autocomplete results will be show.
* Hidden when Use Suggestions Autocomplete is enabled. These settings are not used in the new suggestions api. The new suggestions api is configured in tweakwise itself.
** Only visible when Use Suggestions Autocomplete is enabled.

#### Search (All settings depend on Enabled having value yes)
1) Enabled: Use tweakwise search of default magento search results
2) Tweakwise search template: The tweakwise template to use for search results (this determines which filters are visible)
3) Searchbanners enabled: Show searchbanners in the search results. The searchbanners need to be configured in tweakwise.

#### Merchandising Builder

##### Personal Merchandising
1) Enabled: Enable personal merchandising. When enabled, the product list on category pages is personalised based on the visitor's Tweakwise profile cookie. Requires Varnish to be enabled and properly configured.
2) Product Card TTL: Cache lifetime (in seconds) for personalised product card tiles stored in Redis. Only relevant when personal merchandising is enabled.

##### Visuals
1) Enabled: Show visual merchandising banners (tiles) on the product listing page. This setting is only shown when personal merchandising is disabled; enabling personal merchandising automatically activates visuals as well.

Note that Varnish must be enabled for personal merchandising to work correctly. Varnish is recommended by Magento anyway. The big advantage of Varnish Cache is of course the gain in speed. In addition, it ensures a lower load on the server and thus increases peak resistance.
Using this feature means that all category pages have personalized content. As such, it is no longer possible cache navigation responses where this profile cookie name has been used.
The product list is loaded via the merchandising builder only if the following conditions are met:

1) Personal merchandising setting is enabled
2) Cookie name setting has a value
3) The user has the specified cookie with a non empty value.

When the product list is loaded in such a manner the result will not be cacheable. This has consequences for server load keep this in mind.
    
#### AI Shopping Assistant
The Tweakwise AI Shopping Assistant is shown on category and search pages (Luma) when Tweakwise enables it for the page.
There is no Magento setting: enabling or disabling the assistant is done in Tweakwise.

The assistant is rendered as the first item of the layered navigation, above the selected filters and the filter list, like the
[Tweakwise demoshop](https://demo.tweakwise.com/). Clicking the entry card replaces the filter list with the assistant panel;
"Back to filters" shows the filters for the assistant result again.

The assistant uses the width of the sidebar it is rendered in (Luma: 25% of the page on desktop, full width in the mobile
filter drawer). To give the conversation more room, widen the sidebar in your theme instead of the assistant itself, e.g.
`.page-layout-2columns-left .sidebar-main { width: 30%; }` together with `.page-layout-2columns-left .column.main { width: 70%; }`.

Prerequisites in Tweakwise:
- The AI assistant is enabled on the filter template that is used for the category/search page.
- The Storefront AI context is configured for the instance.

The assistant is only shown when the Tweakwise navigation response of the page reports the assistant as enabled (or
reports a quota reason, in which case the composer is disabled with a quota message). It is not shown when Tweakwise does not handle the page (navigation/search disabled, non-anchor or CMS-only category, failed Tweakwise
request). Because availability is read from the navigation response, it is cached together with the layered navigation.

Behaviour:
- Messages are sent to the `tweakwise/ajax/assistant` controller (POST, form key protected, never cached), which proxies them
  to `POST /ai/assistant/{instanceKey}` (or `/ai/assistant/grouped/{instanceKey}` when grouped products are enabled) with a
  30 second timeout. An assistant failure does not disable regular Tweakwise navigation for the page.
- The selected facets of the assistant are applied as regular filters using the facet URL keys. Facets that cannot be
  matched are ignored. Price ranges are converted to the slider format. A selected category facet navigates to the matching
  Magento category (ignored when the category does not exist or is not part of the store).
- Like the Tweakwise demoshop, the selection of the navigation returned by the assistant is applied as well (for example
  "purple" selects the colour filter Purple), and its search term is used when the response has no `searchTerm`. The
  explicit `selectedFacets` of the response take precedence.
- Search pages: the result is loaded as `catalogsearch/result?q={searchTerm}` with the filters, through the existing AJAX
  navigation when AJAX filtering is enabled.
- Category pages: the result is loaded on the category URL with the filters, through the existing AJAX navigation when
  AJAX filtering is enabled. When the assistant selects another category, the shopper navigates to that category. When
  the assistant returns a search term, it is added as `?q={searchTerm}` and the products are searched within the category
  (Tweakwise `navigation-search` with the category id), like the Tweakwise demoshop. The shopper stays on the category
  page and is not sent to the store wide search results page, so this also works when Tweakwise search is disabled.
  Filter links and the browser URL keep the search term, also with the "SEO path slug" URL strategy and without AJAX
  filtering. A `q` parameter on category pages is always applied as a search within the category. Category pages with a
  search term get `NOINDEX` robots, so search terms do not create indexable copies of the category page.
- Search banners: when the assistant searches within a category, the Tweakwise search banners for that term are shown
  on the category page (container top, list top and products top), like the Tweakwise demoshop. Normal category pages
  never show search banners. With Tweakwise search enabled this follows "Searchbanners enabled"; without Tweakwise
  search the banners configured in Tweakwise are always shown for assistant searches.
- When an assistant result has no products and thereby no filters, the layered navigation block is still rendered with
  only the assistant, so the shopper can continue the conversation or reset it.
- The conversation (messages, history, open state and the URL from before the conversation) is stored in `sessionStorage`
  only. "Reset" clears it and returns to the results from before the conversation; it is also cleared on logout. The
  conversation belongs to the page it was started on: it continues on a page loaded as assistant result, but on any
  other category or search page (including a new search) the assistant starts a new conversation.
- Only the latest 40 messages are sent to Tweakwise. Shopper messages are limited to 1000 characters; assistant answers
  are not limited.
- Message content and history are never logged; only the status code, duration and an error reference are logged.
- Profile key: sent only when personal merchandising is active and the profile cookie is set.

#### Recommendations
1) Related products enabled: Replace magento native related products with tweakwise crosssell & upsell recommendations. Terminology is confusing since this is relevant for magento related products and not for magento crosssell products
2) Default related products template: Which tweakwise recommendation template to use for related products. Only relevant when crosssell is enabled
    This can also be configured on a product and on a category. The template used is determined as follows: first check product for a configured template if not then check the product category for a template. If the category does not have a template configured then use the default. 
3) Default related group code: Only visible when Default crosssell template has value '- Group Code -'. Use this to specify the group of recommendations
4) Upsell Enabled: Replace magento native upsell results with tweakwise crosssell & upsell recommendations.
5) Default upsell template: Which template recommendation template to use for upsell products. Only relevant when upsell is enabled.
    This can also be configured on a product and on a category. The template used is determined as follows: first check product for a configured template if not then check the product category for a template. If the category does not have a template configured then use the default.
6) Default upsell group code:  Only visible when Default upsell template has value '- Group Code -'. Use this to specify the group of recommendations
7) Featured products enabled: If yes then tweakwise can show featured products on category pages.
8) Default Featured product template: The default template to use when rendering featured products.
    The template can also be set per category and falls back to this setting if not found on the category. The templates that can be selected correspond with the templates under 'recomendations->featured products' in tweakwise.
9) Show Cross-sell items in the shoppingcart. Enables tweakwise cross-sell items in the shoppingcart. Magento shoppingcart crossell items should also be enabled under 'Stores->configuration->sales->checkout->Show Cross-sell items in the Shopping Cart'
10) Default crosssell template. Which tweakwise recommendation template to use for shoppingcart crossell items when crosssell type is set to 'Crosssell'. Only relevant when shoppingcart crosssell is enabled
11) Default crosssell template (featured). Which tweakwise recommendation template to use for shoppingcart crossell items when crosssell type is set to 'Featured'. Only relevant when shoppingcart crosssell is enabled
12) Default crosssell group code: Only visible when Default shoppincart crosssell template has value '- Group Code -'. Use this to specify the group of recommendations

##### Batched recommendation requests
By default all recommendation requests of a product page (related and upsell) are sent to Tweakwise concurrently: the first block that needs a recommendation queues the requests for the other enabled recommendation types of the product in `Model\Client\RequestPool`, which sends every queued request in one Guzzle batch and waits for the slowest one instead of executing them one after another. Identical requests (e.g. two blocks rendering the same related-products template) share a single HTTP call. Disable the prefetching of the other recommendation types with "Batch recommendation requests" (`tweakwise/recommendations/batch_requests`); deduplication is always active.
13) Crossell type: show crossell or featured products in shoppingcart
14) Only show products from current category for featured products: Show product from current category in featured products.
15) Limit group code recommendations: If group code is used for one/more recommendations, limit the total number of products returned. If empty or 0, all products are returned.  

## Command
There is an command for regenerting filter urls. This is only relevant when using SEO path slug urls. Only run this command to regenerate the urls if you have problems.
Running this command may change the filter urls and thus may have SEO implications. The command can be run manually using:
```sh
php bin/magento tweakwise:regenerate-filter-urls
```

## JavaScript regression tests
The navigation form tests use Jest with Node.js 24 or newer. Run from this module's directory:
```sh
npm ci
npm test
```

## Support
For in depth support regarding configuration and all options tweakwise has to offer use the following links.
1) Tweakwise support: https://www.tweakwise.com/support/
2) Tweakwise api documentation: http://developers.tweakwise.com/
3) General questions: https://www.tweakwise.com/contact/
4) Security vulnerabilities: Send an email to support@tweakwise.com, with the message that it's an security issue for the magento plugin 

For feature requests we refer to the links above.
For technical issues github is used. If you find a technical issue please create an issue on github and notify tweakwise via the links above. If you also happen to have the solution to that issue feel free to create a merge request.

### Compatibility
We strive to remain compatible with all Magento 2.X versions and the latest 2.X-1 version where X is the highest Magento official 'sub' release.
Currently X=4 hence we should be compatible with all 2.4 versions and the latest 2.3.x version.
We do not actively drop support for versions below this range and will implement `minor` changes if that means we can remain compatible with versions below this range.
That being said if we can do a massive simplification of code at the cost of dropping support for version 2.3.Y we will do so.
We also refer to the magento software lifecycle: https://magento.com/sites/default/files/magento-software-lifecycle-policy.pdf.
Note that 2.3 is End Of Life.

## Contributors
If you want to create a pull request as a contributor, use the guidelines of semantic-release. semantic-release automates the whole package release workflow including: determining the next version number, generating the release notes, and publishing the package.
By adhering to the commit message format, a release is automatically created with the commit messages as release notes. Follow the guidelines as described in: https://github.com/semantic-release/semantic-release?tab=readme-ov-file#commit-message-format.

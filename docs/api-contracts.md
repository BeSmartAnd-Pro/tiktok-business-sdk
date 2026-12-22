# API contracts for 0.1.0

Reviewed on 2026-12-22 against TikTok's documentation and the
[official SDK at f809c396520df2d7b201a9ccc5378d822b728ed3](https://github.com/tiktok/tiktok-business-api-sdk/tree/f809c396520df2d7b201a9ccc5378d822b728ed3).
This records documentation verification, not successful execution against a TikTok account.

All implemented paths below are relative to `https://business-api.tiktok.com/open_api/v1.3/`.
JSON envelopes use `code`, `message`, `request_id`, `data`; success requires `code: 0`.
GET parameters are query parameters; arrays and filter objects are JSON-encoded once.
Authentication uses the `Access-Token` header except during code exchange.

| Method | Path | SDK method | Supported input |
| --- | --- | --- | --- |
| POST | `oauth2/access_token/` | `Authentication::exchangeCode` | app_id, secret, auth_code |
| GET | `oauth2/advertiser/get/` | `advertisers->accessible` | app_id and secret in query; token in header |
| GET | `advertiser/info/` | `advertisers->info` | advertiser_ids, fields |
| GET | `campaign/get/` | `campaigns->list` | advertiser_id, page, page_size, fields, campaign_ids filter |
| POST | `campaign/create/` | `campaigns->create` | name, objective, budget mode/budget, initial status, app promotion type |
| POST | `campaign/update/` | `campaigns->update` | campaign_id, name/budget |
| POST | `campaign/status/update/` | `campaigns->updateStatus` | campaign_ids, operation_status |
| GET | `adgroup/get/` | `adGroups->list` | list parameters, campaign_ids/adgroup_ids filters |
| POST | `adgroup/create/` | `adGroups->create` | basic website auction configuration exposed by AdGroupCreate |
| POST | `adgroup/update/` | `adGroups->update` | adgroup_id, name/budget |
| POST | `adgroup/status/update/` | `adGroups->updateStatus` | adgroup_ids, operation_status |
| GET | `ad/get/` | `ads->list` | list parameters, campaign_ids/adgroup_ids/ad_ids filters |
| POST | `ad/create/` | `ads->create` | advertiser_id, adgroup_id, creatives |
| POST | `ad/update/` | `ads->update` | advertiser_id, adgroup_id, creative ad_id/name/text, patch_update |
| POST | `ad/status/update/` | `ads->updateStatus` | ad_ids, operation_status |
| GET | `report/integrated/get/` | `reporting->synchronous` | BASIC/AUCTION, advertiser_id, data_level, dates, dimensions, metrics, page/page_size |

List methods return typed items and `page_info` (`page`, `page_size`, `total_number`,
`total_page`). IDs are strings. Field projection can omit names and statuses, so those
properties are nullable. Unknown status and objective strings are preserved.
Mutation `data` remains an immutable JSON object because returned fields depend on
operation and campaign configuration. Its typed accessors reject missing or malformed fields.

## Primary references

The official Python client confirms the versioned paths, HTTP methods, header placement
and request models. Its generated response model is generic; it is not sufficient
by itself to establish the detailed response shape of every campaign configuration.

- [Authentication API](https://github.com/tiktok/tiktok-business-api-sdk/blob/f809c396520df2d7b201a9ccc5378d822b728ed3/python_sdk/docs/AuthenticationApi.md)
- [Account management API](https://github.com/tiktok/tiktok-business-api-sdk/blob/f809c396520df2d7b201a9ccc5378d822b728ed3/python_sdk/docs/AccountManagementApi.md)
- [Campaign API and linked request models](https://github.com/tiktok/tiktok-business-api-sdk/blob/f809c396520df2d7b201a9ccc5378d822b728ed3/python_sdk/docs/CampaignCreationApi.md)
- [Ad group API and linked request models](https://github.com/tiktok/tiktok-business-api-sdk/blob/f809c396520df2d7b201a9ccc5378d822b728ed3/python_sdk/docs/AdgroupApi.md)
- [Ad API and linked creative models](https://github.com/tiktok/tiktok-business-api-sdk/blob/f809c396520df2d7b201a9ccc5378d822b728ed3/python_sdk/docs/AdApi.md)
- [Synchronous reporting schema](https://github.com/tiktok/tiktok-business-api-sdk/blob/f809c396520df2d7b201a9ccc5378d822b728ed3/yml_files/report_integrated_get.yml)
- [v1.3 migration rules](https://business-api.tiktok.com/portal/docs/migrate-to-v1.3/v1.3) confirm trailing slashes and query-only GET parameters.
- [Campaign creation reference](https://business-api.tiktok.com/portal/docs?id=1739318962329602) documents the campaign response.
- [Reporting guidance](https://business-api.tiktok.com/portal/docs/best-practices-to-reduce-timeouts-in-synchronous-reports/v1.3) recommends narrowing queries rather than retrying report timeouts.

The portal's rendered reference pages are not consistently available to text retrieval.
Where a page could not be read, request details were checked in the official SDK instead.
No claim is made that every conditional field, permission or account-specific limit has
been independently verified. DTO coverage is intentionally narrower than each endpoint.

## Authorization and token lifetime

The [authorization guide](https://business-api.tiktok.com/portal/docs?id=1738373141733378)
directs developers to the advertiser authorization URL in My Apps. The SDK takes that
URL as input and sets state while preserving its existing settings. It does not invent
OAuth scopes or ask for permissions not configured for the developer app.

The [v1.3 token example](https://business-api.tiktok.com/portal/docs/authenticate-mcp-server-requests-with-an-api-access-token-in-a-custom-agent/v1.3)
shows `access_token`, `advertiser_ids` and numeric `scope` values.
The [v2.0 token comparison](https://business-api.tiktok.com/portal/docs/obtain-an-advertiser-access-token/v2.0)
identifies refresh-token and expiry fields as additions in v2.0. The official SDK's
creator-token lifetime summary must not be applied to v1.3 advertiser tokens.
This release does not implement refresh or revoke operations. Revocation or permission
changes can invalidate an otherwise long-lived token; the application must handle this.

Account access depends on both app approval and user authorization. Creating/updating
campaigns, ad groups and ads requires the app's corresponding campaign management
permissions; reading reports requires reporting access. Exact scope IDs are returned
as numeric values and are not hard-coded into a guessed permission enum. Validate the
app's selected permissions and account roles in My Apps before production use.

## Errors and compatibility

The [return-code reference](https://business-api.tiktok.com/portal/docs/return-codes/v2.0)
distinguishes throttling codes 40100/40132/40133 from authentication failures such as
40101/40102/40104/40105/40110. Unknown nonzero codes remain generic API errors.
HTTP status and API code are retained separately; raw error messages are not retained
because upstream messages can echo credentials or submitted data.

[The v2.0 reporting comparison](https://business-api.tiktok.com/portal/docs/run-a-synchronous-report/v2.0)
contains schema and method changes. Merely changing the transport version is not a
supported v2.0 migration. New resources can share the transport while defining their
own DTOs and HTTP contracts.

[The Legacy Manual migration notice](https://business-api.tiktok.com/portal/docs/upgraded-smart-plus-campaigns-faqs/v1.3)
limits creation for some objectives from 2027-01-01. This release has no Smart+ fallback.

## Fixtures

The [Manual messaging ad example](https://business-api.tiktok.com/portal/docs/create-a-lead-generation-ad-with-optimization-location-as-instant-messaging-apps/v1.3)
confirms the `ad_ids` creation result and the standard creative request structure.


Fixtures are small, synthetic projections of the documented JSON structures, with
invented test IDs, labels and token strings. They are not recorded production responses.
Campaign fields follow the creation reference; token fields follow the portal's v1.3
example; list/page and report dimension/metric structure follow the linked references.
Mutation fixtures exercise only documented identity fields; additional fields are
retained without imposing an unverified universal mutation schema.
Error cases and future values are deliberately constructed to test failure handling.
Request fixtures reflect the explicitly supported subset of the official request models.

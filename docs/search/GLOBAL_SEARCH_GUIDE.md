# Global Search Guide

## Purpose

Global search lets authenticated mobile (and API) users find records that already exist inside the Riamel Poultry Farm Management System. It never queries Google, external websites, third-party search engines, or any datastore outside the Laravel/MySQL (or SQLite test) database.

## Searchable modules

| Type | Label | Search fields |
|------|-------|---------------|
| `poultry_house` | Poultry Houses | name, description |
| `poultry_batch` | Poultry Batches | batch_code, breed, supplier, remarks, house name |
| `inventory_item` | Inventory | name, description, unit |
| `feed_record` | Feed Records | remarks, batch code, item name |
| `medicine_record` | Medicine Records | dosage, purpose, remarks, batch code, item name |
| `mortality_record` | Mortality Records | cause, description, batch code |
| `farm_observation` | Environmental Monitoring | observation, conditions, remarks, batch code |
| `mortality_analysis` | AI Advisory | summary, recommendations, risk, batch code |
| `visitor` | Visitors | visitor name, purpose, vehicle (not QR) |
| `user` | Users | name, email, phone |
| `approval_request` | Approval Requests | subject/requester name, remarks, status |
| `notification` | Notifications | title, message (own only) |
| `report_shortcut` | Reports | matching report labels (not stored records) |

## Role matrix

| Result Type | Manager | Secretary | Flockman |
|-------------|---------|-----------|----------|
| Poultry houses | All (non-archived) | All (non-archived) | Assigned houses only |
| Poultry batches | All | All | Assigned batches only |
| Inventory | Full catalog | Full catalog | Feed/medicine selectable items only |
| Feed / medicine / mortality / observations | All | All | Assigned batches only |
| AI advisory | Yes | Yes | No |
| Visitors | Yes | Yes | No |
| Users | Yes | Yes | No |
| Approval requests | All | Own requests | No |
| Notifications | Own | Own | Own |
| Report shortcuts | Yes | Yes | No |

Authorization is enforced in `GlobalSearchService` using the same role rules and `User::accessibleBatchIds()` / house assignments as the existing API controllers.

## API endpoint

```
GET /api/search
```

Middleware: `auth:sanctum`, `active`

### Query parameters

| Param | Rules |
|-------|--------|
| `q` | required, trim, min 2, max 100 |
| `type` | optional, one of the stable type identifiers |
| `limit` | optional, 1–20, default 5 per type |

Invalid input returns **422**.

### Example

```
GET /api/search?q=starter
GET /api/search?q=PB-000021&type=poultry_batch
GET /api/search?q=house&limit=5
```

### Response shape

```json
{
  "query": "starter",
  "total": 1,
  "message": null,
  "groups": [
    {
      "type": "inventory_item",
      "label": "Inventory",
      "count": 1,
      "results": [
        {
          "type": "inventory_item",
          "id": 12,
          "title": "Starter Feed",
          "subtitle": "Feeds • 35 bags available",
          "status": "in_stock",
          "status_label": "In stock",
          "icon": "inventory",
          "destination": { "name": "inventory_items", "id": 12 },
          "metadata": { "category": "feed", "unit": "bag" }
        }
      ]
    }
  ]
}
```

Empty results return `groups: []` and message `No matching system records found.`

## Mobile behavior

- Shared search bar on the dashboard for all roles
- Opens **Search Riamel** screen with debounce (~400 ms)
- Category chips: All, Batches, Houses, Inventory, Records, Alerts
- Results navigate to existing screens (lists or visitor detail)
- Recent searches: up to 8 phrases in `SharedPreferences`, cleared on logout/session end

## Offline limitation

When offline, the app searches only:

- cached assigned/pulled batches
- cached feed item names
- cached medicine item names

Banner copy: **Offline — searching cached records only**.  
Farm-wide search requires connectivity. Recent searches are retained.

## Security constraints

Never searched or returned: passwords, remember tokens, Sanctum tokens, QR codes, storage paths, approval confidential payloads beyond display name/email already visible in approvals UI, raw Eloquent models.

Uses parameterized Eloquent `LIKE` queries (no raw SQL built from the user query for filters).

## Tests

Backend: `tests/Feature/GlobalSearchTest.php`

Mobile:

- `test/global_search_provider_test.dart`
- `test/global_search_navigation_test.dart`
- `test/global_search_bar_test.dart`

## Screenshots to capture

1. Dashboard with search bar (manager, secretary, flockman)
2. Search screen with grouped results
3. Empty state
4. Offline cached-search banner
5. Recent searches list

# Phase 08 Query Evidence

Disposable compatibility cell: WordPress 7.1.3, PHP 8.3.35, MariaDB 11.4.5.
The full benchmark cell, including fixture seeding and five traversals, completed in 45 seconds with no PHP warnings, fatals, or plugin errors.

## Fixture

Seeded 6,100 production-shaped shows; 5,783 eligible joined rows remained after deleted-row exclusion.

Distribution:

```json
{
  "past": 3660,
  "ongoing": 1220,
  "future": 1220,
  "cancelled": 252,
  "soldout": 190,
  "deleted": 322,
  "multi_day": 2440,
  "tied_order_rows": 210
}
```

Page size: 100 rows. The multi-page scenario traversed 5,783 rows over 58 pages (57 boundaries), with a measured maximum of 100 rows per page and 0 duplicate rows.

Resource measurement: PHP memory limit 128M, peak 44,564,480 bytes; elapsed benchmark time 16.872 seconds.

## Unlimited

### SQL

```sql
SELECT * FROM compat_legacy_gigpress_artists AS a, compat_legacy_gigpress_venues AS v, compat_legacy_gigpress_shows AS s LEFT JOIN compat_legacy_gigpress_tours AS t ON s.show_tour_id = t.tour_id WHERE s.show_status != 'deleted' AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC, s.show_id ASC LIMIT 100
```

### EXPLAIN

```json
[
  {
    "query": "unlimited_page",
    "rows": [
      {
        "id": "1",
        "select_type": "SIMPLE",
        "table": "s",
        "type": "ALL",
        "possible_keys": null,
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "6012",
        "Extra": "Using where; Using temporary; Using filesort"
      },
      {
        "id": "1",
        "select_type": "SIMPLE",
        "table": "a",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (flat, BNL join)"
      },
      {
        "id": "1",
        "select_type": "SIMPLE",
        "table": "v",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (incremental, BNL join)"
      },
      {
        "id": "1",
        "select_type": "SIMPLE",
        "table": "t",
        "type": "eq_ref",
        "possible_keys": "PRIMARY",
        "key": "PRIMARY",
        "key_len": "4",
        "ref": "wordpress.s.show_tour_id",
        "rows": "1",
        "Extra": "Using where"
      }
    ]
  }
]
```

### Timings

Five raw timings (ms): 16.359, 16.430, 16.506, 16.715, 16.805. Median: 16.506 ms.

## Positive cap

### SQL

```sql
SELECT * FROM compat_legacy_gigpress_artists AS a, compat_legacy_gigpress_venues AS v, compat_legacy_gigpress_shows AS s LEFT JOIN compat_legacy_gigpress_tours AS t ON s.show_tour_id = t.tour_id LEFT JOIN (SELECT past_s.show_id AS selected_past_show_id FROM compat_legacy_gigpress_shows AS past_s INNER JOIN compat_legacy_gigpress_artists AS past_a ON past_s.show_artist_id = past_a.artist_id INNER JOIN compat_legacy_gigpress_venues AS past_v ON past_s.show_venue_id = past_v.venue_id WHERE past_s.show_status != 'deleted' AND past_s.show_expire < '2026-10-14' ORDER BY past_s.show_expire DESC, past_s.show_date DESC, past_s.show_time DESC, past_s.show_id DESC LIMIT 300) AS capped_past ON capped_past.selected_past_show_id = s.show_id WHERE s.show_status != 'deleted' AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id AND (s.show_expire >= '2026-10-14' OR capped_past.selected_past_show_id IS NOT NULL) ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC, s.show_id ASC LIMIT 100
```

### EXPLAIN

```json
[
  {
    "query": "capped_past_rank",
    "rows": [
      {
        "id": "1",
        "select_type": "SIMPLE",
        "table": "past_s",
        "type": "ALL",
        "possible_keys": null,
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "6012",
        "Extra": "Using where; Using temporary; Using filesort"
      },
      {
        "id": "1",
        "select_type": "SIMPLE",
        "table": "past_a",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (flat, BNL join)"
      },
      {
        "id": "1",
        "select_type": "SIMPLE",
        "table": "past_v",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (incremental, BNL join)"
      }
    ]
  },
  {
    "query": "capped_union_page",
    "rows": [
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "s",
        "type": "ALL",
        "possible_keys": null,
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "6012",
        "Extra": "Using where; Using temporary; Using filesort"
      },
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "a",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (flat, BNL join)"
      },
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "v",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (incremental, BNL join)"
      },
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "t",
        "type": "eq_ref",
        "possible_keys": "PRIMARY",
        "key": "PRIMARY",
        "key_len": "4",
        "ref": "wordpress.s.show_tour_id",
        "rows": "1",
        "Extra": "Using where"
      },
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "<derived2>",
        "type": "ref",
        "possible_keys": "key0",
        "key": "key0",
        "key_len": "5",
        "ref": "wordpress.s.show_id",
        "rows": "10",
        "Extra": "Using where"
      },
      {
        "id": "2",
        "select_type": "DERIVED",
        "table": "past_s",
        "type": "ALL",
        "possible_keys": null,
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "6012",
        "Extra": "Using where; Using temporary; Using filesort"
      },
      {
        "id": "2",
        "select_type": "DERIVED",
        "table": "past_a",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (flat, BNL join)"
      },
      {
        "id": "2",
        "select_type": "DERIVED",
        "table": "past_v",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (incremental, BNL join)"
      }
    ]
  }
]
```

### Timings

Five raw timings (ms): 13.642, 14.091, 14.196, 14.213, 14.364. Median: 14.196 ms.
Separate ranked-past and capped-union EXPLAIN rows are included above.

## Multi-page

### SQL

```sql
SELECT * FROM compat_legacy_gigpress_artists AS a, compat_legacy_gigpress_venues AS v, compat_legacy_gigpress_shows AS s LEFT JOIN compat_legacy_gigpress_tours AS t ON s.show_tour_id = t.tour_id LEFT JOIN (SELECT past_s.show_id AS selected_past_show_id FROM compat_legacy_gigpress_shows AS past_s INNER JOIN compat_legacy_gigpress_artists AS past_a ON past_s.show_artist_id = past_a.artist_id INNER JOIN compat_legacy_gigpress_venues AS past_v ON past_s.show_venue_id = past_v.venue_id WHERE past_s.show_status != 'deleted' AND past_s.show_expire < '2026-10-14' ORDER BY past_s.show_expire DESC, past_s.show_date DESC, past_s.show_time DESC, past_s.show_id DESC LIMIT 10000) AS capped_past ON capped_past.selected_past_show_id = s.show_id WHERE s.show_status != 'deleted' AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id AND (s.show_expire >= '2026-10-14' OR capped_past.selected_past_show_id IS NOT NULL) AND (s.show_date, s.show_expire, s.show_time, s.show_id) > ('2026-04-22', '2026-04-22', '19:00:00', 3636) ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC, s.show_id ASC LIMIT 100
```

### EXPLAIN

```json
[
  {
    "query": "capped_continuation_page",
    "rows": [
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "s",
        "type": "ALL",
        "possible_keys": null,
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "6012",
        "Extra": "Using where; Using temporary; Using filesort"
      },
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "a",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (flat, BNL join)"
      },
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "v",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (incremental, BNL join)"
      },
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "t",
        "type": "eq_ref",
        "possible_keys": "PRIMARY",
        "key": "PRIMARY",
        "key_len": "4",
        "ref": "wordpress.s.show_tour_id",
        "rows": "1",
        "Extra": "Using where"
      },
      {
        "id": "1",
        "select_type": "PRIMARY",
        "table": "<derived2>",
        "type": "ref",
        "possible_keys": "key0",
        "key": "key0",
        "key_len": "5",
        "ref": "wordpress.s.show_id",
        "rows": "10",
        "Extra": "Using where"
      },
      {
        "id": "2",
        "select_type": "DERIVED",
        "table": "past_s",
        "type": "ALL",
        "possible_keys": null,
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "6012",
        "Extra": "Using where; Using temporary; Using filesort"
      },
      {
        "id": "2",
        "select_type": "DERIVED",
        "table": "past_a",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (flat, BNL join)"
      },
      {
        "id": "2",
        "select_type": "DERIVED",
        "table": "past_v",
        "type": "ALL",
        "possible_keys": "PRIMARY",
        "key": null,
        "key_len": null,
        "ref": null,
        "rows": "2",
        "Extra": "Using where; Using join buffer (incremental, BNL join)"
      }
    ]
  }
]
```

### Timings

Five raw timings (ms): 750.139, 758.580, 758.955, 759.862, 761.995. Median: 758.955 ms.
Continuation SQL uses the full (show_date, show_expire, show_time, show_id) keyset cursor; there is no OFFSET.

## Index decision

Verdict: **acceptable**. Index decision: **no-index**.
The measured 5,783-row traversal completed in a median of 758.955 ms across five samples, stayed within the PHP memory limit, used no more than 100 rows per fetch, and crossed 57 page boundaries. The compatibility cell completed successfully within its existing runtime limit. No schema index or migration is justified by this evidence.

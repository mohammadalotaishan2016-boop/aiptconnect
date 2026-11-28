-- Query to find all clients that don't have trademark tickets
-- This query uses LEFT JOIN to find clients that have no corresponding records in trade_mark_tickets table

SELECT 
    c.id,
    c.client_name,
    c.country_id,
    c.type_clients_id,
    c.added_by,
    c.associate_id,
    c.img_path,
    c.following,
    c.created_at,
    c.updated_at
FROM clients c
LEFT JOIN trade_mark_tickets tmt ON c.id = tmt.client_id
WHERE tmt.client_id IS NULL
  AND c.deleted_at IS NULL  -- Exclude soft deleted clients
ORDER BY c.client_name;

-- Alternative query using NOT EXISTS (may be more efficient for large datasets)
-- Uncomment the query below if you prefer this approach:

/*
SELECT 
    c.id,
    c.client_name,
    c.country_id,
    c.type_clients_id,
    c.added_by,
    c.associate_id,
    c.img_path,
    c.following,
    c.created_at,
    c.updated_at
FROM clients c
WHERE NOT EXISTS (
    SELECT 1 
    FROM trade_mark_tickets tmt 
    WHERE tmt.client_id = c.id
      AND tmt.deleted_at IS NULL
)
  AND c.deleted_at IS NULL
ORDER BY c.client_name;
*/

-- Query to get count of clients without trademark tickets
SELECT COUNT(*) as clients_without_trademark_tickets
FROM clients c
LEFT JOIN trade_mark_tickets tmt ON c.id = tmt.client_id
WHERE tmt.client_id IS NULL
  AND c.deleted_at IS NULL;


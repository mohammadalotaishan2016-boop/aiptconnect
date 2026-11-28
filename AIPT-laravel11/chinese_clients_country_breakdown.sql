-- Country Breakdown Query for Chinese Clients Trademark Analysis
-- This query provides detailed breakdown by filing country

WITH chinese_clients AS (
    SELECT DISTINCT c.id as client_id, c.client_name, c.code as client_code
    FROM clients c
    WHERE c.country_id = 85  -- China country ID
    AND c.deleted_at IS NULL
),

chinese_trademarks AS (
    SELECT 
        ct.client_id,
        ct.id as trademark_id,
        ct.trademark_name,
        ct.country_id as filing_country_id,
        co.country_name as filing_country_name,
        co.code as filing_country_code,
        CASE 
            WHEN ct.country_id IN (215, 169, 99, 200, 34, 134) THEN 'GCC'
            ELSE 'Non-GCC'
        END as region_type
    FROM trade_mark_tickets ct
    INNER JOIN chinese_clients cc ON ct.client_id = cc.client_id
    INNER JOIN countries co ON ct.country_id = co.id
    WHERE ct.deleted_at IS NULL
)

-- Detailed breakdown by filing country for Chinese clients
SELECT 
    'DETAILED BY FILING COUNTRY' as report_type,
    ct.filing_country_name,
    ct.filing_country_code,
    ct.region_type,
    COUNT(DISTINCT ct.client_id) as chinese_clients_count,
    COUNT(ct.trademark_id) as trademark_count,
    ROUND(COUNT(ct.trademark_id) * 100.0 / SUM(COUNT(ct.trademark_id)) OVER(), 2) as percentage_of_total_trademarks
FROM chinese_trademarks ct
GROUP BY ct.filing_country_name, ct.filing_country_code, ct.region_type
ORDER BY trademark_count DESC;


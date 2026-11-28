-- Summary Statistics Query for Chinese Clients Trademark Analysis
-- This query provides the summary statistics you requested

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
),

trademark_counts AS (
    SELECT 
        client_id,
        COUNT(*) as total_trademarks,
        SUM(CASE WHEN region_type = 'GCC' THEN 1 ELSE 0 END) as gcc_trademarks,
        SUM(CASE WHEN region_type = 'Non-GCC' THEN 1 ELSE 0 END) as non_gcc_trademarks
    FROM chinese_trademarks
    GROUP BY client_id
),

client_summary AS (
    SELECT 
        cc.client_id,
        cc.client_name,
        cc.client_code,
        COALESCE(tc.total_trademarks, 0) as total_trademarks,
        COALESCE(tc.gcc_trademarks, 0) as gcc_trademarks,
        COALESCE(tc.non_gcc_trademarks, 0) as non_gcc_trademarks,
        CASE 
            WHEN COALESCE(tc.total_trademarks, 0) > 0 THEN 
                ROUND((COALESCE(tc.gcc_trademarks, 0) * 100.0 / tc.total_trademarks), 2)
            ELSE 0 
        END as gcc_percentage,
        CASE 
            WHEN COALESCE(tc.total_trademarks, 0) > 0 THEN 
                ROUND((COALESCE(tc.non_gcc_trademarks, 0) * 100.0 / tc.total_trademarks), 2)
            ELSE 0 
        END as non_gcc_percentage
    FROM chinese_clients cc
    LEFT JOIN trademark_counts tc ON cc.client_id = tc.client_id
)

-- Summary statistics
SELECT 
    'SUMMARY STATISTICS' as report_type,
    COUNT(*) as total_chinese_clients,
    SUM(CASE WHEN gcc_trademarks > 0 THEN 1 ELSE 0 END) as clients_with_gcc_trademarks,
    SUM(CASE WHEN non_gcc_trademarks > 0 THEN 1 ELSE 0 END) as clients_with_non_gcc_trademarks,
    SUM(CASE WHEN gcc_trademarks > 0 AND non_gcc_trademarks > 0 THEN 1 ELSE 0 END) as clients_with_both,
    SUM(total_trademarks) as total_trademarks_all_clients,
    SUM(gcc_trademarks) as total_gcc_trademarks,
    SUM(non_gcc_trademarks) as total_non_gcc_trademarks,
    ROUND(AVG(gcc_percentage), 2) as avg_gcc_percentage,
    ROUND(AVG(non_gcc_percentage), 2) as avg_non_gcc_percentage
FROM client_summary;


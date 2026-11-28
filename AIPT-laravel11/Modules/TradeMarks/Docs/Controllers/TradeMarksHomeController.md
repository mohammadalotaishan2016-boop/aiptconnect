# TradeMarks Home Controller

`TradeMarksHomeController` chooses the manager or employee dashboard based on
the authenticated user's existing role rules. `TrademarkHomeDashboardService`
loads the dashboard metrics, activity, attendance totals, deadline notifications,
and employee performance data.

## Tests

- `Tests/Unit/TrademarkHomeDashboardServiceTest.php` verifies the performance
  score calculation and cap without database setup.
- The dashboard data queries use the shared TradeMarks and HR tables.

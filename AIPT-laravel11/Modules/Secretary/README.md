# Secretary Module

A comprehensive ticket management system for the AIPT application, designed to handle user requests and support tickets efficiently.

## Features

### Core Functionality
- **Ticket Management**: Create, read, update, and delete tickets
- **Priority System**: Low, Medium, High, and Urgent priority levels
- **Status Tracking**: Open, In Progress, Pending, Resolved, Closed, Cancelled
- **Category Management**: General, Technical, Billing, Support, Complaint, Suggestion
- **Assignment System**: Assign tickets to specific users
- **Department Integration**: Link tickets to departments

### Advanced Features
- **Related Items**: Link tickets to Trademarks, Litigation cases, and Patents
- **File Attachments**: Upload and manage file attachments
- **Comments System**: Add comments and internal notes
- **Activity Tracking**: Complete audit trail of all changes
- **Due Date Management**: Set and track due dates with overdue alerts
- **Cost Estimation**: Track estimated and actual hours/costs
- **Dashboard Analytics**: Comprehensive statistics and charts
- **Search & Filtering**: Advanced search and filter capabilities

### User Interface
- **Modern Design**: Clean, responsive interface with AdminLTE
- **DataTables Integration**: Sortable, searchable tables with pagination
- **Real-time Updates**: Auto-refresh and live notifications
- **Mobile Responsive**: Works on all device sizes
- **Print Support**: Print-friendly ticket views

## Database Tables

### sec_tickets
Main tickets table with all ticket information including:
- Basic ticket details (title, description, priority, status, category)
- User relationships (creator, assignee, department)
- Related items (trademark, litigation, patent references)
- Timestamps and deadlines
- Cost tracking (estimated/actual hours and costs)
- File attachments (JSON storage)

### sec_ticket_comments
Comments and updates for tickets:
- Comment text and metadata
- Internal/external visibility settings
- File attachments for comments
- User attribution

### sec_ticket_activities
Complete audit trail of all ticket changes:
- Action descriptions
- Old and new values
- User attribution
- Timestamps

## Installation

1. **Run Migrations**:
   ```bash
   php artisan migrate
   ```

2. **Register Module** (if using nwidart/laravel-modules):
   ```bash
   php artisan module:enable Secretary
   ```

3. **Clear Cache**:
   ```bash
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   ```

## Usage

### Accessing the Module
- Navigate to the main sidebar
- Click on "Secretary Module"
- Access dashboard, tickets, or create new tickets

### Creating Tickets
1. Click "Create New Ticket"
2. Fill in required fields (title, description, priority, category)
3. Optionally assign to a user and set due date
4. Link to related items if applicable
5. Upload attachments if needed
6. Submit the ticket

### Managing Tickets
- View all tickets with filtering and search
- Click on any ticket to view details
- Add comments and updates
- Change status and priority
- Assign to different users
- Track activity and changes

### Dashboard
- View comprehensive statistics
- Monitor overdue tickets
- Track recent activities
- Analyze trends with charts

## API Endpoints

### Tickets
- `GET /secretary/tickets` - List all tickets
- `POST /secretary/tickets` - Create new ticket
- `GET /secretary/tickets/{id}` - Show ticket details
- `PUT /secretary/tickets/{id}` - Update ticket
- `DELETE /secretary/tickets/{id}` - Delete ticket
- `POST /secretary/tickets/{id}/assign` - Assign ticket
- `POST /secretary/tickets/{id}/status` - Update status

### Comments
- `POST /secretary/tickets/{id}/comments` - Add comment
- `PUT /secretary/comments/{id}` - Update comment
- `DELETE /secretary/comments/{id}` - Delete comment

## Configuration

The module uses the following configuration options:

```php
// config/secretary.php
return [
    'name' => 'Secretary',
    'description' => 'Secretary module for managing tickets from users',
    'version' => '1.0.0',
    'enabled' => true,
];
```

## Security

- All routes are protected by authentication middleware
- CSRF protection on all forms
- File upload validation and size limits
- User permission checks for sensitive operations

## Performance

- Database indexes on frequently queried fields
- Eager loading of relationships
- DataTables server-side processing
- Caching of dashboard statistics
- Optimized queries with proper joins

## Customization

### Adding New Categories
1. Update the category enum in migrations
2. Add validation rules in form requests
3. Update the UI dropdowns
4. Add any specific business logic

### Adding New Priorities
1. Update the priority enum in migrations
2. Add color coding in models
3. Update UI components
4. Adjust business rules as needed

### Custom Fields
1. Add columns to the sec_tickets table
2. Update the model fillable array
3. Add form fields in create/edit views
4. Update validation rules

## Troubleshooting

### Common Issues

1. **Module not loading**: Check if the service provider is registered
2. **Routes not working**: Clear route cache and check route registration
3. **Database errors**: Ensure migrations are run and database is accessible
4. **File upload issues**: Check storage permissions and file size limits

### Debug Mode
Enable debug mode in `.env` to see detailed error messages:
```
APP_DEBUG=true
```

## Support

For issues and questions:
1. Check the logs in `storage/logs/`
2. Verify database connectivity
3. Check file permissions
4. Review the error messages in the browser console

## License

This module is part of the AIPT application and follows the same licensing terms.















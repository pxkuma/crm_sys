# CRM Project Structure

## Organized Folder Structure

The project has been reorganized into a clean, maintainable structure:

```
/home/satyam/crm/code/
├── index.php                    # Root redirect to login page
├── api/                         # All backend API endpoints
│   ├── add_customer.php
│   ├── change_credentials.php
│   ├── delete_customer.php
│   ├── edit_customer.php
│   ├── empty_trash.php
│   ├── followup_manager.php
│   ├── get_customers.php
│   ├── get_customers_by_status.php
│   ├── get_export_stats.php
│   ├── get_pending_followups.php
│   ├── get_pipeline_counts.php
│   ├── get_pipeline_data.php
│   ├── get_reminders.php
│   ├── get_sales_data.php
│   ├── get_trash_leads.php
│   ├── get_trash_stats.php
│   ├── move_to_trash.php
│   ├── permanent_delete_lead.php
│   ├── restore_lead.php
│   ├── save_followup.php
│   ├── smtp_email.php
│   ├── test_excel_fix.php
│   ├── update_customer_field.php
│   └── verify_otp.php
├── pages/                       # All user-facing pages
│   ├── index.php               # Dashboard
│   ├── login.php               # Login page
│   ├── logout.php              # Logout handler
│   ├── forgot_password.php     # Password recovery
│   ├── reset_password.php      # Password reset
│   ├── sales_dashboard.php     # Sales analytics
│   ├── pipeline.php            # Sales pipeline
│   ├── pipeline_detail.php     # Pipeline details
│   ├── followup_board.php      # Follow-up management
│   ├── trash_leads.php         # Trash management
│   ├── export_data.php         # Data export page
│   ├── PAGE_TEMPLATE_CLEAN.php # Template for new pages
│   └── index-backup-old.php    # Backup file
├── config/                      # Configuration files
│   ├── config.php              # Main configuration
│   ├── config-new.php          # Alternative config
│   └── credentials.php         # User credentials
├── components/                  # Reusable UI components
│   ├── header.php              # Page header
│   ├── navigation.php          # Navigation menu
│   ├── footer.php              # Page footer
│   ├── blue_navigation.php     # Alternative navigation
│   ├── customer_stats.php      # Stats component
│   └── table.php               # Table component
├── css/                        # Stylesheets
│   ├── common.css              # Global styles
│   ├── index.css               # Dashboard styles
│   └── sales_dashboard.css     # Sales dashboard styles
├── js/                         # JavaScript files
│   ├── index.js                # Dashboard scripts
│   ├── index-followup.js       # Follow-up scripts
│   ├── index-modals.js         # Modal scripts
│   └── sales_dashboard.js      # Sales dashboard scripts
└── docs/                       # Documentation
    ├── CODE_STRUCTURE_GUIDE.md
    ├── QUICK_REFERENCE.md
    └── REFACTORING_SUMMARY.md
```

## Path Updates

All paths have been updated to use absolute paths from the web root:

### Page Links
- **Login**: `/pages/login.php`
- **Dashboard**: `/pages/index.php`
- **Sales Dashboard**: `/pages/sales_dashboard.php`
- **Pipeline**: `/pages/pipeline.php`
- **Follow-up Board**: `/pages/followup_board.php`
- **Trash Leads**: `/pages/trash_leads.php`
- **Export Data**: `/pages/export_data.php`

### API Endpoints
All API calls now use `/api/` prefix:
- `/api/get_customers.php`
- `/api/add_customer.php`
- `/api/edit_customer.php`
- `/api/update_customer_field.php`
- `/api/get_trash_stats.php`
- And all other API endpoints...

### Assets
- **CSS**: `/css/common.css`, `/css/index.css`, etc.
- **JS**: `/js/index.js`, `/js/sales_dashboard.js`, etc.

### Component Includes
All PHP files now use `__DIR__` for relative includes:
```php
require_once __DIR__ . '/../config/config.php';
include __DIR__ . '/../components/header.php';
include __DIR__ . '/../components/navigation.php';
include __DIR__ . '/../components/footer.php';
```

## Benefits of This Structure

1. **Clear Separation**: Pages, APIs, configs, and assets are clearly separated
2. **Easy Maintenance**: Find files quickly based on their purpose
3. **Scalability**: Easy to add new pages or APIs
4. **Clean URLs**: Logical URL structure for better navigation
5. **Consistent Paths**: All paths use absolute URLs from web root

## Next Steps

1. Test all pages to ensure they load correctly
2. Verify all API endpoints are working
3. Check authentication and redirects
4. Test form submissions and data operations
5. Verify CSS and JS are loading properly

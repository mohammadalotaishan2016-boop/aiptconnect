#!/bin/bash

# TradeMarks Module - Old Controller Cleanup Script
# This script removes old duplicate controllers from app/Http/Controllers

echo "================================================="
echo "  TradeMarks Module - Controller Cleanup"
echo "================================================="
echo ""

# Set the project directory
PROJECT_DIR="/opt/lampp/htdocs/AIPT"
cd "$PROJECT_DIR" || exit 1

# Define old controllers to remove
OLD_CONTROLLERS=(
    "app/Http/Controllers/TrademarksDashboardController.php"
    "app/Http/Controllers/ApplicantController.php"
    "app/Http/Controllers/AssociatesController.php"
    "app/Http/Controllers/ClientsController.php"
    "app/Http/Controllers/RequirmentsController.php"
    "app/Http/Controllers/NiceClassificationController.php"
    "app/Http/Controllers/ProductsRecogniserController.php"
    "app/Http/Controllers/MethodesController.php"
    "app/Http/Controllers/AuditLogController.php"
)

# Create backup directory
BACKUP_DIR="backup/old_controllers_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

echo "📦 Backing up old controllers to: $BACKUP_DIR"
echo ""

# Backup and list old controllers
for controller in "${OLD_CONTROLLERS[@]}"; do
    if [ -f "$controller" ]; then
        # Check namespace to confirm it's the old version
        namespace=$(grep -m 1 "^namespace" "$controller" | grep "App\\\\Http\\\\Controllers")
        if [ -n "$namespace" ]; then
            echo "✓ Backing up: $(basename "$controller")"
            cp "$controller" "$BACKUP_DIR/"
        fi
    fi
done

echo ""
echo "================================================="
read -p "Do you want to DELETE the old controllers? (yes/no): " confirm

if [ "$confirm" != "yes" ]; then
    echo ""
    echo "❌ Cleanup cancelled. No files were deleted."
    echo "   Backups are in: $BACKUP_DIR"
    exit 0
fi

echo ""
echo "🗑️  Deleting old controllers..."
echo ""

# Delete old controllers
deleted_count=0
for controller in "${OLD_CONTROLLERS[@]}"; do
    if [ -f "$controller" ]; then
        namespace=$(grep -m 1 "^namespace" "$controller" | grep "App\\\\Http\\\\Controllers")
        if [ -n "$namespace" ]; then
            echo "   Deleting: $(basename "$controller")"
            rm -f "$controller"
            ((deleted_count++))
        fi
    fi
done

echo ""
echo "✅ Deleted $deleted_count old controller(s)"
echo ""

# Clear Laravel caches
echo "🔄 Clearing Laravel caches..."
php artisan route:clear 2>/dev/null
php artisan view:clear 2>/dev/null
php artisan config:clear 2>/dev/null
php artisan cache:clear 2>/dev/null
php artisan optimize:clear 2>/dev/null

echo ""
echo "🔄 Regenerating autoloader..."
composer dump-autoload 2>/dev/null

echo ""
echo "================================================="
echo "✅ CLEANUP COMPLETE!"
echo "================================================="
echo ""
echo "Summary:"
echo "  • Deleted: $deleted_count controllers"
echo "  • Backup: $BACKUP_DIR"
echo "  • Module: Modules/TradeMarks/Http/Controllers"
echo ""
echo "Next steps:"
echo "  1. Test module routes: php artisan route:list | grep trademarks"
echo "  2. Visit: http://127.0.0.1:8000/trademarks/dashboard"
echo "  3. Check logs for any errors"
echo ""
echo "📁 Backup location: $BACKUP_DIR"
echo ""







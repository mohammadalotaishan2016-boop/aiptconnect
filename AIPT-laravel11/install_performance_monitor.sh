#!/bin/bash

# Performance Monitor - Quick Installation Script
# For AIPT System

echo "================================"
echo "Performance Monitor Installation"
echo "================================"
echo ""

# Colors for output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${YELLOW}Step 1: Installing Dependencies...${NC}"
composer require jenssegers/agent
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Dependencies installed${NC}"
else
    echo -e "${RED}✗ Failed to install dependencies${NC}"
    exit 1
fi

echo ""
echo -e "${YELLOW}Step 2: Running Migrations...${NC}"
php artisan migrate --path=Modules/PerformanceMonitor/Database/Migrations
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Migrations completed${NC}"
else
    echo -e "${RED}✗ Migration failed${NC}"
    exit 1
fi

echo ""
echo -e "${YELLOW}Step 3: Seeding Permissions...${NC}"
php artisan db:seed --class=Modules\\PerformanceMonitor\\Database\\Seeders\\PerformanceMonitorDatabaseSeeder
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Permissions seeded${NC}"
else
    echo -e "${RED}✗ Seeding failed${NC}"
    exit 1
fi

echo ""
echo -e "${YELLOW}Step 4: Clearing Caches...${NC}"
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
echo -e "${GREEN}✓ Caches cleared${NC}"

echo ""
echo -e "${YELLOW}Step 5: Verifying Installation...${NC}"
php artisan module:list | grep PerformanceMonitor
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Module is active${NC}"
else
    echo -e "${RED}✗ Module verification failed${NC}"
fi

echo ""
echo "================================"
echo -e "${GREEN}✓ Installation Complete!${NC}"
echo "================================"
echo ""
echo "Next Steps:"
echo "1. Access the dashboard at: http://127.0.0.1:8000/performancemonitor"
echo "2. Set up scheduled tasks (see INSTALLATION_GUIDE.md)"
echo "3. Add module to your main navigation"
echo ""
echo "Documentation:"
echo "- Installation Guide: Modules/PerformanceMonitor/INSTALLATION_GUIDE.md"
echo "- README: Modules/PerformanceMonitor/README.md"
echo "- Complete Docs: PERFORMANCE_MONITOR_SYSTEM.md"
echo ""
echo "Happy Performance Tracking! 📊✨"






